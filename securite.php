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

// ===================================================================
// STYLES ET SCRIPTS PARTAGÉS (anciens fichiers theme.css, theme.js, style_transport.css)
// Appeler css_theme(); js_theme(); css_transport(); dans le <head> des pages.
// ===================================================================

// Ancien theme.css — couleurs de tout le site (ajouter une couleur : copier un bloc [data-theme="..."] ici)
function css_theme(): void { ?>
<style>
/* =========================================================
   theme.css — Couleurs communes à TOUT le site + sélecteur de couleur
   Chargé en premier sur chaque page (avant style_site / style_transport / style_chauffeur).
   Pour ajouter une couleur : copier un bloc [data-theme="..."] ci-dessous
   et ajouter la même entrée dans la liste THEMES de theme.js.
   ========================================================= */

/* ----- 1. Les palettes (5 couleurs de base par thème) ----- */
:root, [data-theme="bleu"] {
    --primaire: #2563eb; --primaire-fonce: #1d4ed8; --accent: #0d9488;
    --nuit: #0b1b3f; --nuit-2: #15306a;
}
[data-theme="lagon"] {
    --primaire: #0891b2; --primaire-fonce: #0e7490; --accent: #10b981;
    --nuit: #062a35; --nuit-2: #0b4556;
}
[data-theme="emeraude"] {
    --primaire: #059669; --primaire-fonce: #047857; --accent: #0891b2;
    --nuit: #052922; --nuit-2: #0a4a3c;
}
[data-theme="indigo"] {
    --primaire: #4f46e5; --primaire-fonce: #4338ca; --accent: #0ea5e9;
    --nuit: #13123a; --nuit-2: #27236e;
}
[data-theme="violet"] {
    --primaire: #7c3aed; --primaire-fonce: #6d28d9; --accent: #db2777;
    --nuit: #1b0f3a; --nuit-2: #36196f;
}
[data-theme="framboise"] {
    --primaire: #e11d48; --primaire-fonce: #be123c; --accent: #f97316;
    --nuit: #2b0a16; --nuit-2: #561029;
}
[data-theme="soleil"] {
    --primaire: #ea580c; --primaire-fonce: #c2410c; --accent: #d97706;
    --nuit: #2a1407; --nuit-2: #4f240b;
}
[data-theme="graphite"] {
    --primaire: #334155; --primaire-fonce: #1e293b; --accent: #0d9488;
    --nuit: #0f172a; --nuit-2: #1e293b;
}

/* ----- 2. Couleurs calculées à partir de la palette (ne pas modifier) ----- */
:root {
    --primaire-clair:   color-mix(in srgb, var(--primaire) 8%, #fff);
    --primaire-clair-2: color-mix(in srgb, var(--primaire) 16%, #fff);
    --primaire-bord:    color-mix(in srgb, var(--primaire) 30%, #fff);
    --primaire-vif:     color-mix(in srgb, var(--primaire) 55%, #fff);
    --primaire-sombre:  color-mix(in srgb, var(--primaire) 70%, #000);
    --accent-clair:     color-mix(in srgb, var(--accent) 10%, #fff);
    --accent-vif:       color-mix(in srgb, var(--accent) 55%, #fff);
    --nuit-texte:       color-mix(in srgb, var(--nuit) 22%, #fff);
    --nuit-texte-2:     color-mix(in srgb, var(--nuit) 45%, #fff);
    --anneau:           color-mix(in srgb, var(--primaire) 22%, transparent);
    --degrade:          linear-gradient(135deg, var(--primaire), var(--accent));
    --degrade-nuit:     linear-gradient(160deg, var(--nuit) 0%, var(--nuit-2) 100%);

    /* Couleurs neutres et d'état : identiques pour tous les thèmes */
    --texte: #0f172a; --texte-2: #475569; --texte-3: #94a3b8;
    --bord: #e2e8f0; --fond: #f4f6fa; --blanc: #fff; --gris-fond: #f1f5f9;
    --vert: #059669;   --vert-fond: #ecfdf5;
    --orange: #d97706; --orange-fond: #fffbeb;
    --rouge: #dc2626;  --rouge-fond: #fef2f2;

    --police: 'Inter', 'Segoe UI Variable Text', 'Segoe UI', system-ui, -apple-system, Roboto, Arial, sans-serif;
    --ombre: 0 1px 2px rgba(15,23,42,.04), 0 4px 16px rgba(15,23,42,.06);
    --ombre-forte: 0 2px 4px rgba(15,23,42,.05), 0 16px 40px rgba(15,23,42,.12);
    --transition-theme: background-color .35s, border-color .35s, color .35s;
}
::selection { background: var(--primaire-clair-2); color: var(--primaire-sombre); }
html { accent-color: var(--primaire); }

/* =========================================================
   3. Sélecteur de couleur
   ========================================================= */
.theme-pastilles { display: flex; flex-wrap: wrap; gap: 8px; margin: 0; padding: 0; list-style: none; }
.theme-pastille {
    position: relative; width: 26px; height: 26px; padding: 0; border-radius: 50%; cursor: pointer;
    border: 2px solid #fff; background: var(--c); box-shadow: 0 0 0 1px rgba(15,23,42,.15);
    transition: transform .15s, box-shadow .15s;
}
.theme-pastille:hover { transform: scale(1.12); }
.theme-pastille:focus-visible { outline: 3px solid var(--anneau); outline-offset: 2px; }
.theme-pastille[aria-pressed="true"] { box-shadow: 0 0 0 2px var(--c); }
.theme-pastille[aria-pressed="true"]::after {
    content: ''; position: absolute; inset: 0; margin: auto; width: 10px; height: 6px;
    border-left: 2px solid #fff; border-bottom: 2px solid #fff; transform: translateY(-1px) rotate(-45deg);
}

/* a) Version flottante, en bas à gauche (site public, connexion, espaces chauffeur et parent) */
.theme-flottant { position: fixed; left: 16px; bottom: 16px; z-index: 45; font-family: var(--police); }
.theme-bouton {
    display: flex; align-items: center; gap: 8px; height: 44px; padding: 0 14px 0 6px; border-radius: 999px; cursor: pointer;
    border: 1px solid var(--bord); background: #fff; color: var(--texte); font: 600 13px var(--police);
    box-shadow: var(--ombre-forte); transition: transform .15s, box-shadow .15s;
}
.theme-bouton:hover { transform: translateY(-1px); }
.theme-bouton:focus-visible { outline: 3px solid var(--anneau); outline-offset: 2px; }
.theme-bouton .theme-rond { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; background: var(--degrade); }
.theme-bouton svg { width: 18px; height: 18px; }
.theme-panneau {
    position: absolute; left: 0; bottom: 54px; width: 232px; padding: 14px; border-radius: 16px;
    background: #fff; border: 1px solid var(--bord); box-shadow: var(--ombre-forte);
    opacity: 0; visibility: hidden; transform: translateY(6px); transition: opacity .15s, transform .15s, visibility .15s;
}
.theme-flottant.ouvert .theme-panneau { opacity: 1; visibility: visible; transform: none; }
.theme-panneau b { display: block; font-size: 13px; color: var(--texte); margin-bottom: 2px; }
.theme-panneau small { display: block; font-size: 12px; color: var(--texte-3); margin-bottom: 12px; }
.theme-panneau .theme-pastilles { gap: 10px; }
.theme-panneau .theme-pastille { width: 30px; height: 30px; }
.theme-nom { margin-top: 10px; font-size: 12px; font-weight: 600; color: var(--texte-2); }

/* b) Version intégrée au menu latéral (administration et finances) */
.theme-menu { margin: 16px 4px 12px; padding: 12px; border-radius: 12px; background: rgba(255,255,255,.05); border: 1px solid rgba(255,255,255,.08); }
.theme-menu .theme-titre { display: block; font-size: 11px; font-weight: 600; letter-spacing: 1.2px; text-transform: uppercase; color: var(--nuit-texte-2); margin-bottom: 10px; }
.theme-menu .theme-pastilles { gap: 7px; }
.theme-menu .theme-pastille { width: 22px; height: 22px; border-color: var(--nuit); box-shadow: 0 0 0 1px rgba(255,255,255,.18); }
.theme-menu .theme-pastille[aria-pressed="true"] { box-shadow: 0 0 0 2px #fff; }
.theme-menu .theme-pastille[aria-pressed="true"]::after { width: 8px; height: 5px; }

@media (max-width: 560px) {
    .theme-bouton .theme-libelle { display: none; }
    .theme-bouton { padding: 0 6px; }
}
@media print { .theme-flottant, .theme-menu { display: none !important; } }
.theme-menu .theme-pastilles { display: grid; grid-template-columns: repeat(8, minmax(0, 1fr)); gap: 6px; }
.theme-menu .theme-pastille { width: 100%; height: auto; aspect-ratio: 1; max-width: 24px; }
@media (max-width: 800px) { .theme-menu .theme-pastilles { display: flex; } .theme-menu .theme-pastille { width: 26px; max-width: none; } }
</style>
<?php }


// Ancien theme.js — pastilles de couleur (liste THEMES)
function js_theme(): void { ?>
<script>
/* =========================================================
   theme.js — Choix de la couleur du site
   • chargé dans le <head> de chaque page, juste après theme.css ;
   • applique tout de suite la couleur mémorisée (pas de « flash » de l'ancienne couleur) ;
   • affiche les pastilles de couleur en bas à gauche de la page
     (ou dans le menu latéral si la page contient <div data-zone-theme></div>) ;
   • le choix est gardé dans le navigateur (localStorage) et vaut pour toutes les pages.
   ========================================================= */
(function () {
    'use strict';

    // [code, nom affiché, couleur de la pastille] — mêmes codes que dans theme.css
    var THEMES = [
        ['bleu',      'Bleu océan', '#2563eb'],
        ['lagon',     'Lagon',      '#0891b2'],
        ['emeraude',  'Émeraude',   '#059669'],
        ['indigo',    'Indigo',     '#4f46e5'],
        ['violet',    'Violet',     '#7c3aed'],
        ['framboise', 'Framboise',  '#e11d48'],
        ['soleil',    'Soleil',     '#ea580c'],
        ['graphite',  'Graphite',   '#334155']
    ];
    var CLE = 'transport_theme';
    var PAR_DEFAUT = 'bleu';
    var racine = document.documentElement;

    function lire() { try { return localStorage.getItem(CLE); } catch (e) { return null; } }
    function ecrire(v) { try { localStorage.setItem(CLE, v); } catch (e) { /* navigation privée : tant pis */ } }
    function trouver(code) { for (var i = 0; i < THEMES.length; i++) { if (THEMES[i][0] === code) { return THEMES[i]; } } return null; }

    var actuel = trouver(lire()) ? lire() : PAR_DEFAUT;
    racine.setAttribute('data-theme', actuel);

    // Lit une couleur du thème actuel, ex. Theme.couleur('--primaire') → "#2563eb"
    function couleur(nom) { return getComputedStyle(racine).getPropertyValue(nom).trim(); }
    // Même couleur avec de la transparence, ex. Theme.rgba('--primaire', .2) (utile pour les graphiques)
    function rgba(nom, alpha) {
        var h = couleur(nom).replace('#', '');
        if (h.length === 3) { h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2]; }
        var n = parseInt(h, 16);
        if (isNaN(n)) { return 'rgba(0,0,0,' + alpha + ')'; }
        return 'rgba(' + (n >> 16 & 255) + ',' + (n >> 8 & 255) + ',' + (n & 255) + ',' + alpha + ')';
    }

    function majMetaCouleur() {
        var m = document.querySelector('meta[name="theme-color"]');
        if (m) { m.setAttribute('content', couleur('--nuit') || '#0b1b3f'); }
    }

    function appliquer(code, memoriser) {
        if (!trouver(code)) { return; }
        actuel = code;
        racine.setAttribute('data-theme', code);
        if (memoriser) { ecrire(code); }
        var t = trouver(code);
        document.querySelectorAll('.theme-pastille').forEach(function (b) {
            b.setAttribute('aria-pressed', b.dataset.theme === code ? 'true' : 'false');
        });
        document.querySelectorAll('.theme-nom').forEach(function (s) { s.textContent = 'Couleur : ' + t[1]; });
        majMetaCouleur();
        // Les pages avec des graphiques écoutent cet événement pour se recolorer
        document.dispatchEvent(new CustomEvent('changement-theme', { detail: { theme: code } }));
    }

    window.Theme = { couleur: couleur, rgba: rgba, appliquer: appliquer, liste: THEMES, actuel: function () { return actuel; } };

    function pastilles() {
        var ul = document.createElement('ul');
        ul.className = 'theme-pastilles';
        THEMES.forEach(function (t) {
            var li = document.createElement('li');
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'theme-pastille';
            b.dataset.theme = t[0];
            b.title = t[1];
            b.setAttribute('aria-label', 'Couleur ' + t[1]);
            b.setAttribute('aria-pressed', t[0] === actuel ? 'true' : 'false');
            b.style.setProperty('--c', t[2]);
            b.addEventListener('click', function () { appliquer(t[0], true); });
            li.appendChild(b);
            ul.appendChild(li);
        });
        return ul;
    }

    var ICONE = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        + '<path d="M12 3a9 9 0 1 0 0 18c1.1 0 1.8-.8 1.8-1.7 0-.5-.2-.9-.5-1.2-.3-.3-.5-.7-.5-1.2 0-.9.8-1.7 1.7-1.7H16a5 5 0 0 0 5-5c0-4-4-7.2-9-7.2Z"/>'
        + '<circle cx="7.5" cy="11" r="1.2"/><circle cx="10" cy="7" r="1.2"/><circle cx="14.5" cy="7" r="1.2"/><circle cx="17" cy="11" r="1.2"/></svg>';

    function construire() {
        majMetaCouleur();
        if (document.querySelector('.theme-pastilles')) { return; }   // déjà affiché

        // 1) Dans le menu latéral si la page a prévu une zone
        var zone = document.querySelector('[data-zone-theme]');
        if (zone) {
            zone.classList.add('theme-menu');
            var titre = document.createElement('span');
            titre.className = 'theme-titre';
            titre.textContent = 'Couleur du site';
            zone.appendChild(titre);
            zone.appendChild(pastilles());
            return;
        }

        // 2) Sinon : bouton flottant en bas à gauche
        var boite = document.createElement('div');
        boite.className = 'theme-flottant';
        var panneau = document.createElement('div');
        panneau.className = 'theme-panneau';
        panneau.id = 'theme-panneau';
        panneau.innerHTML = '<b>Couleur du site</b><small>Le choix est gardé pour toutes les pages.</small>';
        panneau.appendChild(pastilles());
        var nom = document.createElement('div');
        nom.className = 'theme-nom';
        nom.textContent = 'Couleur : ' + trouver(actuel)[1];
        panneau.appendChild(nom);

        var bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.className = 'theme-bouton';
        bouton.setAttribute('aria-expanded', 'false');
        bouton.setAttribute('aria-controls', 'theme-panneau');
        bouton.innerHTML = '<span class="theme-rond">' + ICONE + '</span><span class="theme-libelle">Couleurs</span>';
        bouton.addEventListener('click', function (e) {
            e.stopPropagation();
            var ouvert = boite.classList.toggle('ouvert');
            bouton.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
        });
        document.addEventListener('click', function (e) {
            if (!boite.contains(e.target)) { boite.classList.remove('ouvert'); bouton.setAttribute('aria-expanded', 'false'); }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { boite.classList.remove('ouvert'); bouton.setAttribute('aria-expanded', 'false'); }
        });

        boite.appendChild(panneau);
        boite.appendChild(bouton);
        document.body.appendChild(boite);
        document.body.classList.add('avec-theme-flottant');
    }


    // Photo d'élève introuvable : on affiche ses initiales à la place de l'image cassée
    document.addEventListener('error', function (e) {
        var img = e.target;
        if (!img || img.tagName !== 'IMG' || !img.matches('img.avatar, img.av')) { return; }
        var nom = (img.getAttribute('alt') || '').replace(/^Photo de\s*/i, '').trim().split(/\s+/);
        var div = document.createElement('div');
        div.className = img.className.replace(/\bphoto\b/, '');
        div.textContent = ((nom[0] || '?').charAt(0) + (nom[1] || '').charAt(0)).toUpperCase();
        div.style.background = 'var(--primaire)';
        img.replaceWith(div);
    }, true);

    // Choix fait dans un autre onglet : on suit
    window.addEventListener('storage', function (e) { if (e.key === CLE && e.newValue) { appliquer(e.newValue, false); } });

    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', construire); } else { construire(); }
})();
</script>
<?php }


// Ancien style_transport.css — administration et espace financier
function css_transport(): void { ?>
<style>
/* =========================================================
   style_transport.css — Transport scolaire · Espace administration
   ========================================================= */
:root { --rayon: 14px; }   /* les couleurs viennent de theme.css */
* { box-sizing: border-box; }
body { margin: 0; display: flex; min-height: 100vh; font-family: var(--police); background: var(--fond); color: var(--texte); font-size: 14px; }
a { color: inherit; }
svg.ico { width: 18px; height: 18px; flex: none; }

/* ===== Menu latéral ===== */
.menu {
    width: 260px; flex-shrink: 0; padding: 22px 14px 16px; display: flex; flex-direction: column;
    color: #fff; position: sticky; top: 0; height: 100vh; overflow-y: auto; scrollbar-width: thin;
    background: radial-gradient(420px 260px at 0% 0%, color-mix(in srgb, var(--primaire) 28%, transparent), transparent 70%), var(--degrade-nuit);
    transition: var(--transition-theme);
}
.marque { display: flex; align-items: center; gap: 12px; margin-bottom: 26px; padding: 0 8px; }
.marque .pastille { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; background: var(--degrade); box-shadow: 0 6px 16px color-mix(in srgb, var(--primaire) 40%, transparent); }
.marque .pastille svg { width: 22px; height: 22px; }
.marque b { display: block; font-size: 16px; letter-spacing: -.1px; }
.marque small { color: var(--nuit-texte-2); font-size: 11px; letter-spacing: 1.2px; text-transform: uppercase; }
.titre-nav { font-size: 11px; letter-spacing: 1.5px; color: var(--nuit-texte-2); margin: 0 12px 8px; text-transform: uppercase; font-weight: 600; }
.menu a.lien { position: relative; display: flex; align-items: center; gap: 12px; padding: 10px 12px; margin-bottom: 2px; border-radius: 10px; color: var(--nuit-texte); text-decoration: none; font-size: 14px; transition: background .15s, color .15s; }
.menu a.lien svg { opacity: .85; }
.menu a.lien:hover { background: rgba(255,255,255,.07); color: #fff; }
.menu a.lien.actif { background: rgba(255,255,255,.12); color: #fff; font-weight: 600; }
.menu a.lien.actif::before { content: ''; position: absolute; left: -14px; top: 8px; bottom: 8px; width: 4px; border-radius: 0 4px 4px 0; background: var(--accent-vif); }
.menu a.lien.actif svg { opacity: 1; color: var(--accent-vif); }
.menu [data-zone-theme] { margin-top: auto; }
.menu [data-zone-theme] + .profil { margin-top: 0; }
.profil { margin-top: auto; display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 12px; background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.06); }
.profil .av { width: 36px; height: 36px; border-radius: 50%; background: var(--degrade); color: #fff; font-weight: 700; font-size: 13px; display: flex; align-items: center; justify-content: center; flex: none; }
.profil .nom { font-weight: 600; font-size: 13px; }
.profil .role { font-size: 11px; color: var(--nuit-texte-2); }
.profil a { margin-left: auto; color: var(--nuit-texte); display: flex; padding: 7px; border-radius: 8px; }
.profil a:hover { background: rgba(239,68,68,.18); color: #fecaca; }

/* ===== Contenu ===== */
.principal { flex: 1; padding: 28px 32px 40px; min-width: 0; }
.entete-page { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 24px; }
.fil { font-size: 13px; color: var(--texte-3); margin-bottom: 6px; }
.fil a { text-decoration: none; color: var(--texte-2); }
.fil a:hover { color: var(--primaire); }
.entete-page h1 { margin: 0; font-size: 26px; font-weight: 750; letter-spacing: -.5px; }
.entete-page p { margin: 4px 0 0; color: var(--texte-2); }

/* Boutons */
.btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 10px 16px; border-radius: 8px; border: 1px solid transparent; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; transition: background .15s, box-shadow .15s, border-color .15s; white-space: nowrap; }
.btn-primaire { background: var(--primaire); color: #fff; box-shadow: 0 1px 2px rgba(15,23,42,.1), 0 4px 12px color-mix(in srgb, var(--primaire) 28%, transparent); }
.btn-primaire:hover { background: var(--primaire-fonce); }
.btn:active { transform: translateY(1px); }
.btn-secondaire { background: var(--blanc); color: var(--texte); border-color: var(--bord); }
.btn-secondaire:hover { background: var(--gris-fond); }
.btn-danger { background: var(--rouge); color: #fff; }
.btn-danger:hover { background: #b91c1c; }
.btn:focus-visible, .ib:focus-visible, input:focus-visible, select:focus-visible { outline: 3px solid var(--anneau); outline-offset: 1px; }

/* Cartes de statistiques */
.kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 24px; }
.kpi { background: var(--blanc); border: 1px solid var(--bord); border-radius: var(--rayon); padding: 18px; display: flex; align-items: center; gap: 14px; box-shadow: var(--ombre); }
.kpi .pic { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex: none; }
.kpi .pic svg { width: 22px; height: 22px; }
.kpi strong { display: block; font-size: 24px; line-height: 1.1; font-variant-numeric: tabular-nums; }
.kpi span { color: var(--texte-2); font-size: 13px; }
.pic.bleu   { background: var(--primaire-clair); color: var(--primaire); }
.pic.vert   { background: var(--vert-fond); color: var(--vert); }
.pic.gris   { background: var(--gris-fond); color: var(--texte-2); }
.pic.orange { background: var(--orange-fond); color: var(--orange); }

/* Carte principale */
.carte { background: var(--blanc); border: 1px solid var(--bord); border-radius: var(--rayon); box-shadow: var(--ombre); min-width: 0; }

/* Barre de filtres */
.filtres { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 16px; border-bottom: 1px solid var(--bord); }
.recherche { position: relative; flex: 1 1 240px; }
.recherche svg { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: var(--texte-3); width: 17px; height: 17px; }
.recherche input { width: 100%; padding-left: 36px !important; }
.filtres input, .filtres select, .champ input, .champ select {
    padding: 9px 12px; border: 1px solid var(--bord); border-radius: 8px; font: inherit; background: var(--blanc); color: var(--texte); min-width: 0;
    transition: border-color .15s, box-shadow .15s;
}
.filtres select { min-width: 160px; cursor: pointer; }
.filtres input:focus, .filtres select:focus, .champ input:focus, .champ select:focus { border-color: var(--primaire); box-shadow: 0 0 0 3px var(--anneau); outline: none; }
.filtres select.choisi { border-color: var(--primaire); background: var(--primaire-clair); color: var(--primaire); font-weight: 600; }
.filtres .lien-reset { color: var(--texte-2); text-decoration: none; font-weight: 600; padding: 9px 6px; }
.filtres .lien-reset:hover { color: var(--rouge); }

/* Tableau */
.tableau { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
th { padding: 11px 16px; text-align: left; font-size: 11.5px; font-weight: 650; text-transform: uppercase; letter-spacing: .7px; color: var(--texte-3); background: #f8fafc; border-bottom: 1px solid var(--bord); white-space: nowrap; }
td { padding: 13px 16px; border-bottom: 1px solid #eef2f7; vertical-align: middle; }
tr:last-child td { border-bottom: 0; }
tbody tr:hover td { background: var(--primaire-clair); }
tr.inactif td { color: var(--texte-3); }
.eleve { display: flex; align-items: center; gap: 12px; }
.avatar { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 13px; flex: none; color: #fff; }
.eleve b { display: block; font-weight: 600; color: var(--texte); }
tr.inactif .eleve b { color: var(--texte-2); }
.sous { display: block; font-size: 12px; color: var(--texte-3); margin-top: 1px; }
.puce-classe { display: inline-block; padding: 3px 10px; border-radius: 6px; background: var(--gris-fond); color: var(--texte-2); font-weight: 600; font-size: 12px; }
.badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap; }
.badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
.badge.actif   { background: var(--vert-fond); color: var(--vert); }
.badge.inactif { background: var(--gris-fond); color: var(--texte-2); }
.badge.aucun   { background: var(--orange-fond); color: var(--orange); }
.badge.rouge   { background: var(--rouge-fond); color: var(--rouge); }
td .badge + .sous, td .badge { margin-top: 2px; }
.actions { display: flex; gap: 4px; justify-content: flex-end; }
.actions form { margin: 0; }
.ib { width: 34px; height: 34px; border: 1px solid transparent; border-radius: 8px; cursor: pointer; background: transparent; color: var(--texte-2); display: inline-flex; align-items: center; justify-content: center; text-decoration: none; transition: background .15s, color .15s; }
.ib:hover { background: var(--gris-fond); color: var(--texte); }
.ib.bleu:hover  { background: var(--primaire-clair); color: var(--primaire); }
.ib.vert:hover  { background: var(--vert-fond); color: var(--vert); }
.ib.orange:hover{ background: var(--orange-fond); color: var(--orange); }
.ib.rouge:hover { background: var(--rouge-fond); color: var(--rouge); }

/* État vide */
.vide { text-align: center; padding: 48px 16px; color: var(--texte-2); }
.vide svg { width: 44px; height: 44px; color: var(--texte-3); }
.vide b { display: block; color: var(--texte); font-size: 15px; margin: 10px 0 4px; }

/* Pagination */
.pagination { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; justify-content: space-between; padding: 14px 16px; border-top: 1px solid var(--bord); color: var(--texte-2); }
.pagination .pages { display: flex; gap: 4px; }
.pagination a { min-width: 32px; height: 32px; padding: 0 8px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; border: 1px solid var(--bord); text-decoration: none; color: var(--texte-2); font-weight: 600; }
.pagination a:hover { background: var(--gris-fond); }
.pagination a.cur { background: var(--primaire); border-color: var(--primaire); color: #fff; }

/* Messages */
.alerte { display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-weight: 600; border: 1px solid; transition: opacity .4s; }
.alerte.ok  { background: var(--vert-fond); color: #065f46; border-color: #a7f3d0; }
.alerte.err { background: var(--rouge-fond); color: #991b1b; border-color: #fecaca; }
.alerte.avert { background: var(--orange-fond); color: #92400e; border-color: #fde68a; flex-wrap: wrap; }
.alerte .fermer { margin-left: auto; background: none; border: 0; color: inherit; cursor: pointer; font-size: 18px; line-height: 1; opacity: .6; }

/* Fiche parent (page d'affectation) */
.fiche-parent { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 20px; margin-bottom: 20px; }
.fiche-parent b { font-size: 16px; }
.fiche-parent .sous { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; font-size: 13px; margin-top: 4px; }
.fiche-parent .sous svg { width: 15px; height: 15px; }
.avatar.grand { width: 48px; height: 48px; font-size: 16px; }
.note-form { margin: 0; padding: 10px 16px; font-size: 13px; color: var(--texte-2); background: #f8fafc; border-bottom: 1px solid var(--bord); }
.btn:disabled { opacity: .5; cursor: not-allowed; }

/* Véhicules, itinéraires, trajets */
.badge.bleu { background: var(--primaire-clair); color: var(--primaire); }
.plaque { display: inline-block; font-family: ui-monospace, Consolas, monospace; font-weight: 700; letter-spacing: .5px; background: #fff7d6; border: 1px solid #e6c84f; color: #3b3100; padding: 2px 8px; border-radius: 5px; font-size: 13px; }
.avatar svg { width: 18px; height: 18px; }
.ds-bar { height: 8px; border-radius: 4px; background: var(--gris-fond); overflow: hidden; margin-top: 5px; }
.ds-bar > i { display: block; height: 100%; border-radius: 4px; transition: width .4s; }
.num-ordre { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 50%; background: var(--primaire); color: #fff; font-weight: 700; font-size: 13px; }
.lien-carte { display: inline-flex; align-items: center; gap: 5px; color: var(--primaire); text-decoration: none; font-weight: 600; font-size: 13px; }
.lien-carte svg { width: 15px; height: 15px; }
.lien-carte:hover { text-decoration: underline; }
.ib:disabled { opacity: .3; cursor: not-allowed; background: transparent; }
.nav-jour { display: flex; align-items: center; gap: 6px; }
.nav-jour .ib { border: 1px solid var(--bord); }
.titre-jour { margin-left: auto; font-weight: 700; color: var(--texte); }
.heure { font-variant-numeric: tabular-nums; white-space: nowrap; }
tr.a-probleme td { background: #fffafa; }
tr.a-probleme td:first-child { box-shadow: inset 3px 0 0 var(--rouge); }
.jours { display: flex; flex-wrap: wrap; gap: 6px; }
.jour { display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border: 1px solid var(--bord); border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 13px; }
.jour:has(input:checked) { background: var(--primaire-clair); border-color: var(--primaire); color: var(--primaire); }
.champ textarea { padding: 9px 12px; border: 1px solid var(--bord); border-radius: 8px; font: inherit; resize: vertical; }
.champ textarea:focus { border-color: var(--primaire); box-shadow: 0 0 0 3px var(--anneau); outline: none; }
.champ select:disabled { background: var(--gris-fond); color: var(--texte-2); }
@media (max-width: 800px) { .titre-jour { margin-left: 0; width: 100%; } }

/* Photos des élèves */
img.avatar.photo { object-fit: cover; background: var(--gris-fond); }
.zone-photo { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
.apercu-photo { width: 96px; height: 96px; border-radius: 50%; background: var(--gris-fond); border: 2px dashed var(--bord); display: flex; align-items: center; justify-content: center; overflow: hidden; flex: none; font-size: 26px; font-weight: 700; color: var(--texte-3); }
.apercu-photo img { width: 100%; height: 100%; object-fit: cover; }
.case-simple { display: flex; align-items: center; gap: 8px; font-weight: 500 !important; color: var(--texte-2) !important; margin-top: 6px; cursor: pointer; }

/* ===== Formulaire ===== */
.formulaire { max-width: 880px; }
.section-form { padding: 22px 24px; border-bottom: 1px solid var(--bord); display: grid; grid-template-columns: 220px 1fr; gap: 24px; }
.section-form:last-of-type { border-bottom: 0; }
.section-form h3 { margin: 0; font-size: 15px; }
.section-form .aide { margin: 4px 0 0; color: var(--texte-3); font-size: 13px; line-height: 1.45; }
.grille-form { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.champ { display: flex; flex-direction: column; gap: 6px; }
.champ.large { grid-column: 1 / -1; }
.champ label { font-size: 13px; font-weight: 600; color: var(--texte); }
.champ label .req { color: var(--rouge); }
.interrupteur { display: flex; align-items: center; gap: 12px; cursor: pointer; }
.interrupteur input { position: absolute; opacity: 0; width: 0; height: 0; }
.interrupteur .piste { width: 42px; height: 24px; border-radius: 999px; background: #cbd5e1; position: relative; transition: background .2s; flex: none; }
.interrupteur .piste::after { content: ''; position: absolute; top: 3px; left: 3px; width: 18px; height: 18px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.2); transition: transform .2s; }
.interrupteur input:checked + .piste { background: var(--vert); }
.interrupteur input:checked + .piste::after { transform: translateX(18px); }
.interrupteur input:focus-visible + .piste { outline: 3px solid var(--anneau); }
.pied-form { display: flex; justify-content: flex-end; gap: 10px; padding: 16px 24px; background: #f8fafc; border-top: 1px solid var(--bord); border-radius: 0 0 var(--rayon) var(--rayon); }

/* ===== Fenêtre de confirmation ===== */
.modal-fond { position: fixed; inset: 0; background: rgba(15,23,42,.5); display: none; align-items: center; justify-content: center; z-index: 50; padding: 16px; }
.modal-fond.ouvert { display: flex; }
.modal { background: #fff; border-radius: 14px; padding: 24px; width: 100%; max-width: 420px; box-shadow: 0 20px 50px rgba(15,23,42,.25); }
.modal .pic { width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: var(--rouge-fond); color: var(--rouge); margin-bottom: 14px; }
.modal h2 { margin: 0 0 6px; font-size: 18px; }
.modal p { margin: 0; color: var(--texte-2); line-height: 1.5; }
.modal .pic.orange { background: var(--orange-fond); color: var(--orange); }
.modal .champ select { padding: 9px 12px; border: 1px solid var(--bord); border-radius: 8px; font: inherit; }
.avert-modal { margin-top: 10px !important; padding: 10px 12px; border-radius: 8px; background: var(--orange-fond); color: #92400e !important; font-weight: 600; font-size: 13px; }
.modal .boutons { display: flex; justify-content: flex-end; gap: 10px; margin-top: 22px; }

/* ===== Écrans moyens et petits ===== */
@media (max-width: 1100px) { .kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .section-form { grid-template-columns: 1fr; gap: 14px; } }
@media (max-width: 800px) {
    body { flex-direction: column; }
    .menu [data-zone-theme] { width: 100%; margin: 8px 0 0; }
    .menu a.lien.actif::before { display: none; }
    .menu { width: 100%; height: auto; position: static; flex-direction: row; flex-wrap: wrap; align-items: center; gap: 4px; padding: 14px; }
    .marque { width: 100%; margin-bottom: 8px; }
    .titre-nav { display: none; }
    .menu a.lien { padding: 8px 10px; font-size: 13px; }
    .profil { width: 100%; margin-top: 10px; }
    .principal { padding: 20px 16px 30px; }
    .col-masquable { display: none; }
}
@media (max-width: 560px) { .grille-form { grid-template-columns: 1fr; } .kpis { grid-template-columns: 1fr 1fr; gap: 10px; } .filtres select { flex: 1 1 100%; } }

/* ===== Préinscriptions et messages du site ===== */
.pastille-nb { margin-left: auto; min-width: 22px; height: 22px; padding: 0 7px; border-radius: 999px; background: #f97316; color: #fff; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
.boite-identifiants { background: var(--primaire-clair); border: 1px solid var(--primaire-bord); color: var(--primaire-sombre); border-radius: 12px; padding: 16px 18px; margin-bottom: 20px; }
.boite-identifiants h3 { margin: 0 0 8px; font-size: 15px; }
.boite-identifiants .ligne-id { display: flex; flex-wrap: wrap; gap: 6px 22px; margin: 4px 0; }
.boite-identifiants code { background: #fff; border: 1px solid var(--primaire-bord); border-radius: 6px; padding: 2px 8px; font-size: 14px; user-select: all; }
.boite-identifiants small { display: block; margin-top: 8px; color: var(--primaire-sombre); }
.resume-dossier { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; padding: 22px 24px; border-bottom: 1px solid var(--bord); }
.resume-dossier h3 { margin: 0 0 8px; font-size: 14px; color: var(--texte-2); text-transform: uppercase; letter-spacing: .6px; }
.resume-dossier dl { margin: 0; display: grid; grid-template-columns: 120px 1fr; gap: 4px 12px; }
.resume-dossier dt { color: var(--texte-3); }
.resume-dossier dd { margin: 0; font-weight: 600; overflow-wrap: anywhere; }
.message-contact { padding: 16px 20px; border-bottom: 1px solid var(--bord); display: grid; gap: 8px; }
.message-contact:last-child { border-bottom: 0; }
.message-contact.non-lu { background: var(--primaire-clair); box-shadow: inset 3px 0 0 var(--primaire); }
.message-contact .entete-msg { display: flex; flex-wrap: wrap; gap: 6px 14px; align-items: center; }
.message-contact .corps-msg { white-space: pre-wrap; overflow-wrap: anywhere; line-height: 1.55; margin: 0; }
.message-contact .actions { justify-content: flex-start; flex-wrap: wrap; }
@media (max-width: 700px) { .resume-dossier { grid-template-columns: 1fr; } }

/* =========================================================
   Tableau de bord de l'administration (admin_dash.php)
   ========================================================= */
.banniere {
    position: relative; overflow: hidden; border-radius: 20px; padding: 30px 34px; color: #fff; margin-bottom: 24px;
    background: radial-gradient(500px 240px at 100% 0%, color-mix(in srgb, var(--accent) 45%, transparent), transparent 70%), linear-gradient(120deg, var(--nuit-2) 0%, var(--primaire) 100%);
    box-shadow: 0 16px 40px color-mix(in srgb, var(--nuit) 28%, transparent);
}
.banniere::after { content: ''; position: absolute; width: 280px; height: 280px; right: -70px; bottom: -150px; border-radius: 50%; border: 40px solid rgba(255,255,255,.06); }
.banniere h1 { margin: 0 0 6px; font-size: 28px; letter-spacing: -.5px; position: relative; }
.banniere p { margin: 0; color: rgba(255,255,255,.82); font-size: 15px; position: relative; }
.banniere .ligne { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 18px; position: relative; }
.banniere .puce { display: inline-flex; align-items: center; gap: 8px; padding: 6px 14px; border-radius: 999px; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.16); font-size: 13px; font-weight: 600; }
.banniere .puce svg { width: 15px; height: 15px; }
.direct { width: 8px; height: 8px; border-radius: 50%; background: #34d399; animation: direct 1.6s infinite; }
.direct.erreur { background: #f87171; animation: none; }
@keyframes direct { 0% { box-shadow: 0 0 0 0 rgba(52,211,153,.7); } 70% { box-shadow: 0 0 0 8px rgba(52,211,153,0); } 100% { box-shadow: 0 0 0 0 rgba(52,211,153,0); } }
.kpis.kpis-7 { grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); }
.kpi { transition: transform .2s, box-shadow .2s; text-decoration: none; color: inherit; }
a.kpi:hover { transform: translateY(-2px); box-shadow: var(--ombre-forte); }
.pic.accent { background: var(--accent-clair); color: var(--accent); }
.pic.rouge  { background: var(--rouge-fond); color: var(--rouge); }
.graphes { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px; }
.bloc { padding: 20px; margin-bottom: 16px; }
.graphes .bloc { margin-bottom: 0; }
.bloc-tete { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; margin-bottom: 12px; }
.bloc-tete h3 { margin: 0; font-size: 15px; font-weight: 650; }
.bloc-tete p { margin: 2px 0 0; font-size: 12.5px; color: var(--texte-3); }
.lien-tout { font-size: 13px; color: var(--primaire); text-decoration: none; font-weight: 600; white-space: nowrap; }
.lien-tout:hover { text-decoration: underline; }
.cv { position: relative; height: 220px; }
.centre-donut { position: absolute; left: 50%; top: 42%; transform: translate(-50%, -50%); text-align: center; pointer-events: none; }
.centre-donut strong { display: block; font-size: 28px; line-height: 1; color: var(--texte); }
.centre-donut span { font-size: 12px; color: var(--texte-3); }
.bloc .tableau { margin: 0 -20px -20px; border-top: 1px solid var(--bord); }
.bloc .vide-ligne { color: var(--texte-3); padding: 14px 0 2px; margin: 0; }
.badge.prevu    { background: var(--primaire-clair); color: var(--primaire); }
.badge.en_cours { background: var(--vert-fond); color: var(--vert); }
.badge.termine  { background: var(--gris-fond); color: var(--texte-2); }
.badge.annule   { background: var(--rouge-fond); color: var(--rouge); }
.msg-nouveau td { font-weight: 600; background: var(--primaire-clair); }
.incident td:nth-child(3) { font-weight: 600; color: #b45309; }
.anim { opacity: 0; transform: translateY(12px); animation: monte .55s ease forwards; }
@keyframes monte { to { opacity: 1; transform: none; } }
@media (max-width: 1250px) { .graphes { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 800px)  { .graphes { grid-template-columns: 1fr; } .banniere { padding: 24px 20px; } .banniere h1 { font-size: 23px; } }
@media (prefers-reduced-motion: reduce) { .anim { animation: none; opacity: 1; transform: none; } }
.kpis.kpis-7 { grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 12px; }
.kpis-7 .kpi { flex-direction: column; align-items: flex-start; gap: 12px; padding: 16px; }
.kpis-7 .kpi .pic { width: 40px; height: 40px; }
.kpis-7 .kpi span { font-size: 12.5px; }
@media (max-width: 1250px) { .kpis.kpis-7 { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
@media (max-width: 700px)  { .kpis.kpis-7 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

/* =====================================================================
   REFONTE v2 — Structure de l'administration et des finances
   Menu flottant arrondi · barre supérieure (titre, date, alertes, profil)
   · menu en tiroir sur téléphone
   ===================================================================== */
body.admin { background: var(--fond); }
body.admin .menu {
    position: sticky; top: 14px; height: calc(100vh - 28px); margin: 14px 0 14px 14px; width: 248px;
    border-radius: 24px; padding: 20px 12px 14px; box-shadow: 0 20px 40px color-mix(in srgb, var(--nuit) 25%, transparent);
}
body.admin .menu a.lien.actif::before { left: -12px; }
body.admin .menu a.lien .badge { padding: 2px 8px; }
body.admin .menu a.lien .badge::before { display: none; }
.zone-principale { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.topbar {
    position: sticky; top: 0; z-index: 20; display: flex; align-items: center; gap: 14px;
    margin: 14px 18px 0 22px; padding: 10px 12px 10px 20px; border-radius: 18px;
    background: color-mix(in srgb, #fff 82%, transparent); backdrop-filter: blur(12px);
    border: 1px solid var(--bord); box-shadow: 0 6px 20px rgba(15,23,42,.05);
}
.tb-titre { flex: 1; min-width: 0; }
.tb-titre small { display: block; font-size: 11px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: var(--primaire); }
.tb-titre b { display: block; font-size: 16px; letter-spacing: -.2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.tb-date { display: inline-flex; align-items: center; gap: 7px; padding: 8px 12px; border-radius: 12px; background: var(--gris-fond); color: var(--texte-2); font-weight: 600; font-size: 13px; white-space: nowrap; }
.tb-date svg { width: 16px; height: 16px; }
.tb-icone { position: relative; width: 40px; height: 40px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; color: var(--texte-2); background: var(--gris-fond); text-decoration: none; transition: background .15s, color .15s; }
.tb-icone:hover { background: var(--primaire-clair); color: var(--primaire); }
.tb-pastille { position: absolute; top: -5px; right: -5px; min-width: 19px; height: 19px; padding: 0 5px; border-radius: 999px; background: var(--rouge); color: #fff; font-size: 11px; font-weight: 700; display: flex; align-items: center; justify-content: center; border: 2px solid #fff; }
.tb-profil { display: flex; align-items: center; gap: 10px; padding: 4px 4px 4px 4px; border-left: 1px solid var(--bord); padding-left: 14px; }
.tb-profil .av { width: 38px; height: 38px; border-radius: 12px; background: var(--degrade); color: #fff; font-weight: 700; font-size: 13px; display: flex; align-items: center; justify-content: center; }
.tb-qui b { display: block; font-size: 13.5px; }
.tb-qui small { color: var(--texte-3); font-size: 12px; }
.tb-sortie { width: 38px; height: 38px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; color: var(--texte-2); }
.tb-sortie:hover { background: var(--rouge-fond); color: var(--rouge); }
.burger-admin { display: none; width: 40px; height: 40px; border: 0; border-radius: 12px; background: var(--gris-fond); color: var(--texte); cursor: pointer; align-items: center; justify-content: center; }
.burger-admin svg { width: 22px; height: 22px; }
.voile-menu { display: none; }
body.admin .principal { padding: 26px 18px 48px 22px; }

/* En-tête de page : un bandeau clair et aéré */
.entete-page { padding: 22px 24px; border-radius: 20px; background: #fff; border: 1px solid var(--bord); box-shadow: var(--ombre); position: relative; overflow: hidden; }
.entete-page::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 5px; background: var(--degrade); }
.entete-page .fil { margin-bottom: 4px; }

/* Cartes et tableaux plus doux */
.carte, .kpi { border-radius: 18px; }
.kpi { border: 1px solid var(--bord); }
.kpi .pic { border-radius: 14px; }
.kpi strong { font-size: 26px; letter-spacing: -.5px; }
.filtres { padding: 16px 18px; background: #fcfdff; border-radius: 18px 18px 0 0; }
.filtres input, .filtres select { border-radius: 10px; background: #fff; }
th { background: var(--gris-fond); }
tbody tr { transition: background .12s; }
tbody tr:hover td { background: var(--primaire-clair); }
.btn { border-radius: 12px; }
.ib { border-radius: 10px; }
.section-form { padding: 24px 26px; }
.pied-form { border-radius: 0 0 18px 18px; }
.modal { border-radius: 20px; }

@media (max-width: 1100px) { .tb-date { display: none; } }
@media (max-width: 800px) {
    body.admin { flex-direction: row; }
    body.admin .menu {
        position: fixed; z-index: 60; left: 0; top: 0; bottom: 0; height: 100vh; margin: 0; width: 280px; border-radius: 0 24px 24px 0;
        flex-direction: column; flex-wrap: nowrap; align-items: stretch; padding: 20px 12px; transform: translateX(-105%); transition: transform .25s ease;
    }
    body.admin .menu .titre-nav { display: block; }
    body.admin .menu a.lien { font-size: 14px; padding: 11px 12px; }
    body.admin .menu .marque { width: auto; }
    body.admin .menu [data-zone-theme] { margin-top: auto; }
    body.admin.menu-ouvert .menu { transform: none; }
    .voile-menu { display: block; position: fixed; inset: 0; z-index: 55; background: color-mix(in srgb, var(--nuit) 50%, transparent); opacity: 0; pointer-events: none; transition: opacity .25s; }
    body.admin.menu-ouvert .voile-menu { opacity: 1; pointer-events: auto; }
    .burger-admin { display: inline-flex; }
    .topbar { margin: 10px 10px 0; padding: 8px 10px; gap: 10px; }
    .tb-qui { display: none; }
    .tb-profil { padding-left: 10px; gap: 6px; }
    body.admin .principal { padding: 18px 10px 40px; }
    .entete-page { padding: 18px; }
}
</style>
<?php }
