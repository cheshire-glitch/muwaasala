<?php
// securite.php — Protection commune à TOUTES les pages (chargé à la place de session_start()).
//   • erreurs PHP jamais affichées au visiteur (elles vont dans le journal du serveur)
//   • cookie de session sécurisé, propre à CE site (évite le mélange avec un autre site sur localhost)
//   • déconnexion automatique après inactivité, session liée au navigateur
//   • en-têtes de sécurité (clickjacking, sniffing, CSP, HTTPS…)
if (defined('SECURITE_CHARGEE')) { return; }
define('SECURITE_CHARGEE', true);

const SESSION_INACTIVITE = 3600;      // 1 h sans aucune action → déconnexion
const SESSION_DUREE_MAX  = 43200;     // 12 h maximum, même en activité continue

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
header_remove('X-Powered-By');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

// ===== En-têtes de sécurité =====
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(self), camera=(), microphone=(), payment=()');
header('Cross-Origin-Opener-Policy: same-origin');
// Les scripts et styles « inline » des pages existantes restent autorisés ; Leaflet (cartes) vient de unpkg.com
header("Content-Security-Policy: default-src 'self'; "
     . "script-src 'self' 'unsafe-inline' https://unpkg.com; "
     . "style-src 'self' 'unsafe-inline' https://unpkg.com; "
     . "img-src 'self' data: blob: https://tile.openstreetmap.org https://*.tile.openstreetmap.org https://unpkg.com; "
     . "font-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'");
if ($https) { header('Strict-Transport-Security: max-age=31536000; includeSubDomains'); }

// ===== Session =====
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_name('TRANSPORTSID');   // nom propre à ce site (Moustakbal & co. utilisent PHPSESSID sur le même localhost)
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();

    $maintenant = time();
    $empreinte  = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    $expiree = (isset($_SESSION['_derniere']) && $maintenant - $_SESSION['_derniere'] > SESSION_INACTIVITE)
            || (isset($_SESSION['_debut']) && $maintenant - $_SESSION['_debut'] > SESSION_DUREE_MAX)
            || (isset($_SESSION['_ua']) && !hash_equals($_SESSION['_ua'], $empreinte));
    if ($expiree) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['_debut']   = $_SESSION['_debut'] ?? $maintenant;
    $_SESSION['_derniere'] = $maintenant;
    $_SESSION['_ua']      = $_SESSION['_ua'] ?? $empreinte;

    // Une page réservée à un utilisateur connecté ne doit pas rester en cache (bouton « retour » après déconnexion)
    if (!empty($_SESSION['id'])) { header('Cache-Control: no-store'); }
    // Bouton « retour » du navigateur après déconnexion : la page est rechargée, le serveur voit qu'il n'y a plus de session
    // et renvoie vers la page de connexion (au lieu d'afficher l'ancien espace gardé en mémoire).
    if (!empty($_SESSION['id'])) {
        ob_start(function ($html) {
            if (stripos($html, '</body>') === false) { return $html; }   // pas une page HTML (JSON, etc.)
            $js = "<script>addEventListener('pageshow',function(e){var n=performance.getEntriesByType&&performance.getEntriesByType('navigation')[0];"
                . "if(e.persisted||(n&&n.type==='back_forward')){location.reload();}});</script>";
            return preg_replace('~</body>~i', $js . '</body>', $html, 1);
        });
    }
}

// ===== Protection contre les essais de mot de passe en série (utilisée par login.php) =====
const CONNEXION_MAX_IP    = 20;   // essais ratés par adresse IP
const CONNEXION_MAX_EMAIL = 5;    // essais ratés par e-mail
const CONNEXION_FENETRE   = 900;  // sur 15 minutes

function ip_client(): string { return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }

function connexion_bloquee(PDO $pdo, string $email): bool {
    try {
        $depuis = date('Y-m-d H:i:s', time() - CONNEXION_FENETRE);
        $st = $pdo->prepare('SELECT COUNT(*) FROM tentatives_connexion WHERE ip = ? AND date_essai > ?');
        $st->execute([ip_client(), $depuis]);
        if ((int) $st->fetchColumn() >= CONNEXION_MAX_IP) { return true; }
        $st = $pdo->prepare('SELECT COUNT(*) FROM tentatives_connexion WHERE email = ? AND date_essai > ?');
        $st->execute([mb_strtolower($email), $depuis]);
        return (int) $st->fetchColumn() >= CONNEXION_MAX_EMAIL;
    } catch (Throwable $e) { return false; }   // table absente (13_securite.sql pas encore exécuté) : on s'appuie sur la limite de session
}
function connexion_rate(PDO $pdo, string $email): void {
    try {
        $pdo->prepare('INSERT INTO tentatives_connexion (ip, email, date_essai) VALUES (?, ?, NOW())')->execute([ip_client(), mb_substr(mb_strtolower($email), 0, 150)]);
        if (random_int(1, 50) === 1) { $pdo->exec('DELETE FROM tentatives_connexion WHERE date_essai < NOW() - INTERVAL 1 DAY'); }
    } catch (Throwable $e) {}
}
function connexion_reussie(PDO $pdo, string $email): void {
    try { $pdo->prepare('DELETE FROM tentatives_connexion WHERE email = ?')->execute([mb_strtolower($email)]); } catch (Throwable $e) {}
}

// ===== Compte toujours valable ? =====
// Vérifié à chaque page : un compte désactivé, supprimé ou dont le rôle a changé est déconnecté immédiatement
// (sans cela, il garderait l'accès jusqu'à la fin de sa session).
function exiger_compte_actif(PDO $pdo, string $role): void {
    $ok = false;
    try {
        $st = $pdo->prepare('SELECT actif, role FROM utilisateurs WHERE id = ?');
        $st->execute([(int) ($_SESSION['id'] ?? 0)]);
        $u = $st->fetch(PDO::FETCH_ASSOC);
        $ok = $u && (int) $u['actif'] === 1 && $u['role'] === $role;
    } catch (Throwable $e) { $ok = false; }
    if ($ok) { return; }
    $_SESSION = [];
    session_regenerate_id(true);
    if (isset($_GET['json']) || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== '' || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) { http_response_code(401); exit; }
    header('Location: login.php');
    exit;
}
