<?php
// site_commun.php — Code partagé par les pages PUBLIQUES du site
// (accueil.php, presentation.php, preinscription.php, contact.php) : réglages, sécurité, haut et bas de page.
require_once __DIR__ . '/securite.php';   // session sécurisée + en-têtes

// ===== À PERSONNALISER : coordonnées affichées sur le site =====
const SITE = [
    'nom'        => 'Transport scolaire',
    'nom_court'  => 'Scolaire',
    'slogan'     => 'Gestion et suivi des bus',
    'adresse'    => 'Djibouti-ville, République de Djibouti',
    'telephone'  => '+253 77 00 00 00',
    'email'      => 'contact@transport.dj',
    'horaires'   => 'Dimanche – jeudi · 7h00 – 16h00',
    'tarif'      => '5 000 DJF / mois / élève',   // même montant que les factures de test
    'connexion'  => 'login.php',                  // ta page de connexion (même dossier que ce site)
];

// Connexion à la base : le site reste affichable même si elle est indisponible ($pdo vaut alors null)
$pdo = null;
try {
    require_once 'config.php';   // crée $pdo
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $pdo = null;
}

function h($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }

// Jeton anti-falsification (CSRF)
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$csrf = $_SESSION['csrf'];
function verifier_csrf(): bool { return hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? ''); }

// Limite anti-spam : au plus $max envois par heure et un délai minimum entre deux envois (par session)
function trop_d_envois(string $cle, int $max = 5, int $delai = 20): bool {
    $t = array_values(array_filter($_SESSION['envois'][$cle] ?? [], fn($x) => $x > time() - 3600));
    $_SESSION['envois'][$cle] = $t;
    return count($t) >= $max || ($t && end($t) > time() - $delai);
}
function noter_envoi(string $cle): void { $_SESSION['envois'][$cle][] = time(); }

// Limite anti-spam PAR ADRESSE IP (un robot qui jette ses cookies n'y échappe pas) : au plus $max demandes par heure
function trop_d_envois_ip(?PDO $pdo, string $table, string $colDate, int $max = 8): bool {
    if (!$pdo || !in_array($table, ['preinscriptions', 'messages_contact'], true) || !in_array($colDate, ['date_creation', 'date_envoi'], true)) { return false; }
    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE ip = ? AND $colDate > NOW() - INTERVAL 1 HOUR");
        $st->execute([ip_client()]);
        return (int) $st->fetchColumn() >= $max;
    } catch (Throwable $e) { return false; }
}

// Une requête qui ne doit jamais faire planter la page (retourne $defaut en cas d'erreur)
function requete_sure(?PDO $pdo, string $sql, array $params = [], array $defaut = []): array {
    if (!$pdo) { return $defaut; }
    try { $st = $pdo->prepare($sql); $st->execute($params); return $st->fetchAll(); }
    catch (Throwable $e) { return $defaut; }
}

// Icônes (dessins vectoriels, aucun fichier externe)
function ico(string $nom): string {
    $d = [
        'bus'      => '<rect x="4" y="3" width="16" height="15" rx="3"/><path d="M4 11h16M8 18v2M16 18v2"/><circle cx="8" cy="14.5" r="1"/><circle cx="16" cy="14.5" r="1"/>',
        'pin'      => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'chat'     => '<path d="M4 5h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1h-9l-5 4v-4H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z"/><path d="M8 10h8M8 13h5"/>',
        'billet'   => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/>',
        'coche'    => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'bouclier' => '<path d="M12 3 4 6v6c0 4.5 3.2 8 8 9 4.8-1 8-4.5 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/>',
        'eleves'   => '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/>',
        'parents'  => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.4-5.5 6.5-5.5s5.7 2 6.5 5.5"/><circle cx="17" cy="9" r="2.5"/><path d="M17 14.5c2.4 0 4 1.6 4.5 4.5"/>',
        'volant'   => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.5"/><path d="M12 3v6.5M4.5 15l5.3-1.7M19.5 15l-5.3-1.7"/>',
        'tableau'  => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'courriel' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'tel'      => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
        'horloge'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'camera'   => '<path d="M4 8h3l2-3h6l2 3h3v11H4V8Z"/><circle cx="12" cy="13" r="3.5"/>',
        'cadenas'  => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'fleche'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'attention'=> '<path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4M12 17h.01"/>',
        'liste'    => '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>',
        'livre'    => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2V5Z"/><path d="M4 19a2 2 0 0 1 2-2h13M9 7h6"/>',
        'idee'     => '<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3Z"/>',
        'etoile'   => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z"/>',
        'doc'      => '<path d="M6 3h8l4 4v14H6V3Z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
    ][$nom] ?? '';
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

// Début de page : <head>, barre de navigation
function site_haut(string $titre, string $actif, string $description = ''): void {
    $liens = [
        'presentation'   => ['presentation.php',  'Présentation'],
        'services'       => ['services.php',      'Nos services'],
        'itineraires'    => ['itineraires.php',   'Itinéraires'],
        'preinscription' => ['preinscription.php', 'Préinscription en ligne'],
        'contact'        => ['contact.php',       'Contact'],
    ];
    $tableaux = ['admin' => 'admin_dash.php', 'chauffeur' => 'chauffeur_dash.php', 'parent' => 'parent_dash.php', 'financier' => 'financier_dash.php'];
    $connecte = !empty($_SESSION['id']) && isset($tableaux[$_SESSION['role'] ?? '']);
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php css_theme(); ?>
    <?php js_theme(); ?>
    <meta name="theme-color" content="#0b1b3f">
    <?php if ($description): ?><meta name="description" content="<?= h($description) ?>"><?php endif; ?>
    <title><?= h($titre) ?> · <?= h(SITE['nom']) ?></title>
    <style>
/* Ancien style_site.css — site public */
/* =========================================================
   style_site.css — Transport scolaire · Site public
   (accueil, présentation, préinscription, contact)
   Mêmes couleurs que la connexion et l'espace administration.
   ========================================================= */
:root { --rayon: 16px; --ombre: 0 1px 2px rgba(15,23,42,.04), 0 8px 24px rgba(15,23,42,.07); }   /* les couleurs viennent de theme.css */
* { box-sizing: border-box; }
html { scroll-behavior: smooth; }
body { margin: 0; font-family: var(--police); color: var(--texte); background: var(--fond); line-height: 1.6; font-size: 16px; }
img { max-width: 100%; }
a { color: var(--primaire); }
h1, h2, h3, h4 { line-height: 1.2; margin: 0 0 12px; letter-spacing: -.2px; }
p { margin: 0 0 12px; }
svg.ico { width: 20px; height: 20px; flex: none; }
.conteneur { width: 100%; max-width: 1140px; margin: 0 auto; padding: 0 24px; }
.saut { position: absolute; left: -999px; top: 8px; background: #fff; padding: 8px 14px; border-radius: 8px; z-index: 100; }
.saut:focus { left: 8px; }
:focus-visible { outline: 3px solid color-mix(in srgb, var(--primaire) 45%, transparent); outline-offset: 2px; }

/* ===== Barre de navigation ===== */
.barre { position: sticky; top: 0; z-index: 50; background: color-mix(in srgb, var(--nuit) 96%, transparent); backdrop-filter: blur(8px); border-bottom: 1px solid rgba(255,255,255,.08); }
.barre-int { display: flex; align-items: center; justify-content: space-between; gap: 16px; min-height: 68px; }
.logo { display: flex; align-items: center; gap: 12px; text-decoration: none; color: #fff; }
.logo b { display: block; font-size: 17px; line-height: 1.2; }
.logo small { display: block; color: var(--nuit-texte-2); font-size: 11px; letter-spacing: 1.2px; text-transform: uppercase; }
.logo-pastille { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #fff; background: linear-gradient(135deg, var(--accent), var(--primaire)); box-shadow: 0 6px 16px color-mix(in srgb, var(--primaire) 30%, transparent); }
.logo-pastille svg { width: 24px; height: 24px; }
.nav { display: flex; align-items: center; gap: 4px; }
.nav a { color: var(--nuit-texte); text-decoration: none; padding: 9px 14px; border-radius: 10px; font-weight: 600; font-size: 15px; transition: background .15s, color .15s; }
.nav a:hover { background: rgba(255,255,255,.08); color: #fff; }
.nav a.actif { color: #fff; background: rgba(255,255,255,.12); box-shadow: inset 0 -2px 0 var(--accent-vif); }
.nav .nav-cta { margin-left: 10px; color: var(--nuit); }
.nav .nav-cta:hover { background: #fff; color: var(--nuit); }
.burger { display: none; width: 44px; height: 44px; border: 1px solid rgba(255,255,255,.2); background: transparent; border-radius: 10px; cursor: pointer; padding: 0; flex-direction: column; align-items: center; justify-content: center; gap: 5px; }
.burger span { display: block; width: 20px; height: 2px; background: #fff; border-radius: 2px; }

/* ===== Boutons ===== */
.btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 13px 22px; border-radius: 12px; border: 1px solid transparent; font: inherit; font-weight: 700; font-size: 15px; cursor: pointer; text-decoration: none; transition: transform .15s, box-shadow .15s, background .15s; }
.btn:hover { transform: translateY(-1px); }
.btn-primaire { color: #fff; background: linear-gradient(90deg, var(--primaire), var(--accent)); box-shadow: 0 8px 20px color-mix(in srgb, var(--primaire) 28%, transparent); }
.btn-primaire:hover { box-shadow: 0 10px 26px color-mix(in srgb, var(--primaire) 36%, transparent); }
.btn-clair { background: #fff; color: var(--nuit); box-shadow: 0 4px 12px rgba(0,0,0,.12); padding: 10px 18px; }
.btn-contour { color: #fff; border-color: rgba(255,255,255,.4); background: rgba(255,255,255,.06); }
.btn-contour:hover { background: rgba(255,255,255,.14); }
.btn-gros { padding: 15px 26px; font-size: 16px; }
.btn-plein { width: 100%; }
.btn svg { width: 18px; height: 18px; }

/* ===== Bandeau d'accueil (hero) ===== */
.hero { position: relative; color: #fff; background: var(--nuit); overflow: hidden; }
.hero::before { content: ''; position: absolute; inset: 0; background: linear-gradient(100deg, color-mix(in srgb, var(--nuit) 96%, transparent) 0%, color-mix(in srgb, var(--nuit) 82%, transparent) 45%, color-mix(in srgb, var(--nuit) 35%, transparent) 100%); }
.hero-int { position: relative; padding: 96px 24px 104px; }
.hero-texte { max-width: 620px; }
.etiquette { display: inline-flex; align-items: center; gap: 8px; padding: 6px 14px; border-radius: 999px; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.22); font-size: 13px; font-weight: 700; margin-bottom: 20px; }
.etiquette .point { width: 8px; height: 8px; border-radius: 50%; background: var(--accent-vif); box-shadow: 0 0 0 0 color-mix(in srgb, var(--accent) 70%, transparent); animation: pulse 2s infinite; }
@keyframes pulse { 70% { box-shadow: 0 0 0 9px color-mix(in srgb, var(--accent) 0%, transparent); } 100% { box-shadow: 0 0 0 0 color-mix(in srgb, var(--accent) 0%, transparent); } }
.hero h1 { font-size: clamp(32px, 5vw, 52px); letter-spacing: -1px; margin-bottom: 18px; }
.hero h1 em { font-style: normal; background: linear-gradient(90deg, var(--accent-vif), var(--primaire-vif)); -webkit-background-clip: text; background-clip: text; color: transparent; }
.hero p.chapo { font-size: 18px; color: var(--nuit-texte); max-width: 540px; margin-bottom: 28px; }
.hero-actions { display: flex; flex-wrap: wrap; gap: 12px; }
.hero-court .hero-int { padding: 64px 24px 68px; }
.hero-court h1 { font-size: clamp(30px, 4.5vw, 42px); }
.fil { font-size: 13px; color: var(--nuit-texte-2); margin-bottom: 14px; }
.fil a { color: var(--nuit-texte); text-decoration: none; }
.fil a:hover { color: #fff; }

/* ===== Chiffres ===== */
.chiffres { position: relative; margin-top: -44px; z-index: 5; }
.chiffres-grille { display: grid; grid-template-columns: repeat(4, 1fr); background: var(--blanc); border-radius: var(--rayon); box-shadow: var(--ombre); border: 1px solid var(--bord); overflow: hidden; }
.chiffre { padding: 24px 20px; text-align: center; border-right: 1px solid var(--bord); }
.chiffre:last-child { border-right: 0; }
.chiffre strong { display: block; font-size: 34px; line-height: 1.1; color: var(--primaire); font-variant-numeric: tabular-nums; }
.chiffre span { color: var(--texte-2); font-size: 14px; font-weight: 600; }

/* ===== Sections ===== */
.section { padding: 80px 0; }
.section-blanche { background: var(--blanc); }
.section-nuit { background: linear-gradient(180deg, var(--nuit) 0%, var(--nuit-2) 100%); color: #fff; }
.section-tete { max-width: 640px; margin: 0 auto 48px; text-align: center; }
.sur-titre { display: inline-block; color: var(--accent); font-weight: 800; font-size: 13px; letter-spacing: 1.6px; text-transform: uppercase; margin-bottom: 10px; }
.section-nuit .sur-titre { color: var(--accent-vif); }
.section-tete h2 { font-size: clamp(26px, 3.5vw, 36px); }
.section-tete p { color: var(--texte-2); font-size: 17px; }
.section-nuit .section-tete p { color: var(--nuit-texte); }

/* Cartes de fonctionnalités */
.cartes { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
.carte { background: var(--blanc); border: 1px solid var(--bord); border-radius: var(--rayon); padding: 26px; box-shadow: var(--ombre); transition: transform .2s, box-shadow .2s; }
.carte:hover { transform: translateY(-3px); box-shadow: 0 2px 4px rgba(15,23,42,.05), 0 14px 32px rgba(15,23,42,.1); }
.carte h3 { font-size: 19px; }
.carte p { color: var(--texte-2); margin: 0; }
.pic { width: 50px; height: 50px; border-radius: 14px; display: flex; align-items: center; justify-content: center; margin-bottom: 16px; }
.pic svg { width: 26px; height: 26px; }
.pic.bleu { background: var(--primaire-clair); color: var(--primaire); }
.pic.turquoise { background: var(--accent-clair); color: var(--accent); }
.pic.orange { background: #fffbeb; color: #d97706; }
.pic.violet { background: #f5f3ff; color: #7c3aed; }
.pic.rose { background: #fdf2f8; color: #db2777; }
.pic.vert { background: var(--vert-fond); color: var(--vert); }

/* Étapes */
.etapes { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; counter-reset: etape; }
.etape { position: relative; padding: 28px 26px 26px; border-radius: var(--rayon); background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.12); counter-increment: etape; }
.etape::before { content: counter(etape); display: flex; width: 40px; height: 40px; border-radius: 50%; align-items: center; justify-content: center; font-weight: 800; color: var(--nuit); background: linear-gradient(135deg, var(--accent-vif), var(--primaire-vif)); margin-bottom: 16px; }
.etape h3 { font-size: 19px; }
.etape p { color: var(--nuit-texte); margin: 0; }

/* Trois espaces */
.espaces { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
.espace { background: var(--blanc); border: 1px solid var(--bord); border-radius: var(--rayon); overflow: hidden; box-shadow: var(--ombre); display: flex; flex-direction: column; }
.espace-tete { padding: 22px 26px; color: #fff; display: flex; align-items: center; gap: 14px; }
.espace-tete svg { width: 30px; height: 30px; }
.espace-tete h3 { margin: 0; font-size: 20px; }
.espace-tete.parent { background: linear-gradient(135deg, var(--primaire), var(--accent)); }
.espace-tete.chauffeur { background: linear-gradient(135deg, #7c3aed, var(--primaire)); }
.espace-tete.admin { background: linear-gradient(135deg, var(--nuit), var(--primaire)); }
.espace ul { list-style: none; margin: 0; padding: 22px 26px 26px; }
.espace li { position: relative; padding-left: 28px; margin-bottom: 10px; color: var(--texte-2); }
.espace li::before { content: ''; position: absolute; left: 0; top: 6px; width: 16px; height: 16px; border-radius: 50%; background: var(--vert-fond) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath d='m4.5 8.5 2.2 2.2 4.8-5' fill='none' stroke='%23059669' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") center / 100% no-repeat; }

/* Blocs alternés (présentation) */
.duo { display: grid; grid-template-columns: 1fr 1fr; gap: 56px; align-items: center; }
.duo + .duo { margin-top: 72px; }
.duo.inverse .duo-visuel { order: -1; }
.duo h3 { font-size: clamp(22px, 3vw, 30px); }
.duo p { color: var(--texte-2); font-size: 17px; }
.coches { list-style: none; padding: 0; margin: 18px 0 0; }
.coches li { position: relative; padding-left: 30px; margin-bottom: 10px; }
.coches li::before { content: ''; position: absolute; left: 0; top: 4px; width: 18px; height: 18px; border-radius: 50%; background: var(--accent) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath d='m4.5 8.5 2.2 2.2 4.8-5' fill='none' stroke='white' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") center / 100% no-repeat; }

/* Maquettes (illustrations CSS de l'application) */
.maquette { background: var(--blanc); border: 1px solid var(--bord); border-radius: 20px; box-shadow: 0 20px 50px rgba(15,23,42,.14); padding: 22px; }
.maq-titre { display: flex; align-items: center; justify-content: space-between; font-weight: 700; margin-bottom: 16px; gap: 8px; }
.pastille { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: var(--vert-fond); color: var(--vert); white-space: nowrap; }
.pastille.bleu { background: var(--primaire-clair); color: var(--primaire); }
.pastille.orange { background: #fffbeb; color: #b45309; }
.ligne-arrets { list-style: none; margin: 0; padding: 0; position: relative; }
.ligne-arrets li { position: relative; padding: 0 0 18px 34px; font-weight: 600; }
.ligne-arrets li small { display: block; font-weight: 400; color: var(--texte-3); }
.ligne-arrets li::before { content: ''; position: absolute; left: 6px; top: 6px; bottom: -6px; width: 2px; background: var(--bord); }
.ligne-arrets li:last-child { padding-bottom: 0; }
.ligne-arrets li:last-child::before { display: none; }
.ligne-arrets li::after { content: ''; position: absolute; left: 0; top: 4px; width: 14px; height: 14px; border-radius: 50%; background: #fff; border: 3px solid var(--bord); }
.ligne-arrets li.fait::before { background: var(--accent); }
.ligne-arrets li.fait::after { background: var(--accent); border-color: var(--accent); }
.ligne-arrets li.ici::after { border-color: var(--primaire); background: var(--primaire); box-shadow: 0 0 0 6px color-mix(in srgb, var(--primaire) 18%, transparent); }
.bulle { max-width: 82%; padding: 10px 14px; border-radius: 16px; margin-bottom: 10px; font-size: 15px; }
.bulle.recu { background: var(--gris, #f1f5f9); border-bottom-left-radius: 4px; }
.bulle.envoye { background: var(--primaire); color: #fff; margin-left: auto; border-bottom-right-radius: 4px; }
.bulle small { display: block; opacity: .65; font-size: 11px; margin-top: 2px; }
.rang-paiement { display: flex; align-items: center; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid var(--bord); gap: 10px; }
.rang-paiement:last-of-type { border-bottom: 0; }
.rang-paiement b { display: block; }
.rang-paiement small { color: var(--texte-3); }
.moyens { display: flex; gap: 10px; margin-top: 14px; }
.moyens span { flex: 1; text-align: center; padding: 10px; border: 1px solid var(--bord); border-radius: 10px; font-weight: 700; font-size: 14px; }
.appel-ligne { display: flex; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--bord); }
.appel-ligne:last-child { border-bottom: 0; }
.avatar { width: 38px; height: 38px; border-radius: 50%; color: #fff; font-weight: 700; display: flex; align-items: center; justify-content: center; flex: none; font-size: 14px; }

/* Itinéraires (liste dynamique) */
.itineraires { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
.itin { background: var(--blanc); border: 1px solid var(--bord); border-radius: 14px; padding: 18px 20px; display: flex; gap: 14px; align-items: flex-start; }
.itin .pic { margin: 0; width: 42px; height: 42px; border-radius: 12px; }
.itin .pic svg { width: 22px; height: 22px; }
.itin b { display: block; }
.itin small { color: var(--texte-2); }

/* FAQ */
.faq { max-width: 780px; margin: 0 auto; }
.faq details { background: var(--blanc); border: 1px solid var(--bord); border-radius: 14px; margin-bottom: 12px; box-shadow: var(--ombre); }
.faq summary { cursor: pointer; padding: 18px 22px; font-weight: 700; list-style: none; display: flex; justify-content: space-between; align-items: center; gap: 16px; }
.faq summary::-webkit-details-marker { display: none; }
.faq summary::after { content: '+'; font-size: 24px; line-height: 1; color: var(--primaire); transition: transform .2s; }
.faq details[open] summary::after { transform: rotate(45deg); }
.faq details p { padding: 0 22px 18px; margin: 0; color: var(--texte-2); }

/* Bandeau d'appel à l'action */
.cta { background: linear-gradient(120deg, var(--primaire) 0%, var(--accent) 100%); color: #fff; border-radius: 24px; padding: 48px; display: flex; align-items: center; justify-content: space-between; gap: 28px; flex-wrap: wrap; box-shadow: 0 20px 50px color-mix(in srgb, var(--primaire) 28%, transparent); }
.cta h2 { font-size: clamp(24px, 3vw, 32px); margin-bottom: 8px; }
.cta p { margin: 0; color: var(--nuit-texte); font-size: 17px; max-width: 560px; }
.cta .btn { background: #fff; color: var(--nuit); }

/* ===== Formulaires (préinscription, contact) ===== */
.page-form { display: grid; grid-template-columns: minmax(0, 1.65fr) minmax(0, 1fr); gap: 28px; align-items: start; }
.formulaire { background: var(--blanc); border: 1px solid var(--bord); border-radius: 20px; box-shadow: var(--ombre); padding: 32px; }
.formulaire fieldset { border: 0; padding: 0; margin: 0 0 28px; }
.formulaire legend { font-size: 18px; font-weight: 800; padding: 0; margin-bottom: 4px; display: flex; align-items: center; gap: 10px; }
.formulaire legend .num { width: 28px; height: 28px; border-radius: 50%; background: var(--primaire-clair); color: var(--primaire); font-size: 14px; display: inline-flex; align-items: center; justify-content: center; }
.formulaire .aide-section { color: var(--texte-2); font-size: 14px; margin-bottom: 16px; }
.grille-form { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.champ { display: flex; flex-direction: column; }
.champ.large { grid-column: 1 / -1; }
.champ label { font-weight: 600; font-size: 14px; margin-bottom: 6px; }
.req { color: var(--rouge); }
.champ input, .champ select, .champ textarea { width: 100%; font: inherit; font-size: 16px; padding: 12px 14px; border: 1px solid #cbd5e1; border-radius: 12px; background: #fff; color: var(--texte); }
.champ textarea { min-height: 130px; resize: vertical; }
.champ input:focus, .champ select:focus, .champ textarea:focus { outline: none; border-color: var(--primaire); box-shadow: 0 0 0 4px color-mix(in srgb, var(--primaire) 12%, transparent); }
.champ small { color: var(--texte-3); margin-top: 5px; font-size: 13px; }
.compteur { text-align: right; }
.piege { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }   /* champ anti-robot */
.case { display: flex; gap: 12px; align-items: flex-start; font-size: 14px; color: var(--texte-2); margin: 4px 0 22px; }
.case input { width: 20px; height: 20px; margin-top: 2px; flex: none; accent-color: var(--primaire); }
.alerte { display: flex; gap: 12px; align-items: flex-start; padding: 14px 16px; border-radius: 12px; margin-bottom: 22px; font-size: 15px; font-weight: 600; }
.alerte svg { margin-top: 2px; }
.alerte.err { background: var(--rouge-fond); color: var(--rouge); border: 1px solid #fecaca; }
.alerte.ok { background: var(--vert-fond); color: #047857; border: 1px solid #a7f3d0; }
.alerte ul { margin: 6px 0 0; padding-left: 18px; font-weight: 500; }

/* Colonne latérale */
.lateral { display: flex; flex-direction: column; gap: 20px; position: sticky; top: 92px; }
.boite { background: var(--blanc); border: 1px solid var(--bord); border-radius: var(--rayon); padding: 24px; box-shadow: var(--ombre); }
.boite h3 { font-size: 17px; }
.boite.nuit { background: linear-gradient(160deg, var(--nuit), var(--nuit-2)); color: #fff; border: 0; }
.boite.nuit p, .boite.nuit li { color: var(--nuit-texte); }
.contacts { list-style: none; margin: 0; padding: 0; }
.contacts li { display: flex; gap: 14px; align-items: flex-start; margin-bottom: 16px; }
.contacts li:last-child { margin-bottom: 0; }
.contacts .pic { margin: 0; width: 42px; height: 42px; border-radius: 12px; flex: none; }
.contacts .pic svg { width: 21px; height: 21px; }
.contacts b { display: block; font-size: 14px; }
.contacts span, .contacts a { color: var(--texte-2); text-decoration: none; }
.contacts a:hover { color: var(--primaire); }
.liste-etapes { margin: 0; padding-left: 20px; }
.liste-etapes li { margin-bottom: 8px; }

/* Confirmation */
.succes { max-width: 640px; margin: 0 auto; text-align: center; background: var(--blanc); border: 1px solid var(--bord); border-radius: 24px; box-shadow: var(--ombre); padding: 48px 32px; }
.succes .rond { width: 76px; height: 76px; border-radius: 50%; background: var(--vert-fond); color: var(--vert); display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; }
.succes .rond svg { width: 40px; height: 40px; }
.reference { display: inline-block; font-family: Consolas, 'Courier New', monospace; font-size: 22px; font-weight: 800; letter-spacing: 1px; background: var(--primaire-clair); color: var(--primaire); padding: 10px 20px; border-radius: 12px; margin: 8px 0 18px; }
.succes .hero-actions { justify-content: center; margin-top: 22px; }
.succes .btn-contour { color: var(--nuit); border-color: var(--bord); background: #fff; }

/* ===== Pied de page ===== */
.pied { background: var(--nuit); color: var(--nuit-texte); margin-top: 0; }
.pied-grille { display: grid; grid-template-columns: 1.5fr 1fr 1.3fr; gap: 40px; padding-top: 56px; padding-bottom: 40px; }
.pied h4 { color: #fff; font-size: 14px; letter-spacing: 1.2px; text-transform: uppercase; margin-bottom: 16px; }
.pied a { color: var(--nuit-texte); text-decoration: none; }
.pied a:hover { color: #fff; }
.pied-grille > div > a { display: block; padding: 4px 0; }
.pied-grille p { display: flex; gap: 10px; align-items: flex-start; margin-bottom: 10px; }
.pied-grille p svg { margin-top: 3px; color: var(--accent-vif); }
.pied .pied-texte { display: block; margin-top: 16px; max-width: 340px; }
.logo-pied { margin-bottom: 0; }
.pied-bas { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px; padding-top: 20px; padding-bottom: 28px; border-top: 1px solid rgba(255,255,255,.1); font-size: 14px; }

/* ===== Écrans moyens et mobiles ===== */
@media (max-width: 960px) {
    .cartes, .espaces, .etapes, .itineraires { grid-template-columns: 1fr 1fr; }
    .duo { grid-template-columns: 1fr; gap: 28px; }
    .duo.inverse .duo-visuel { order: 0; }
    .page-form { grid-template-columns: 1fr; }
    .lateral { position: static; }
    .chiffres-grille { grid-template-columns: 1fr 1fr; }
    .chiffre:nth-child(2) { border-right: 0; }
    .chiffre:nth-child(-n+2) { border-bottom: 1px solid var(--bord); }
}
@media (max-width: 760px) {
    .hero-int { padding: 64px 24px 80px; }
    .hero::before { background: linear-gradient(180deg, color-mix(in srgb, var(--nuit) 90%, transparent), color-mix(in srgb, var(--nuit) 80%, transparent)); }
    .section { padding: 56px 0; }
    .cartes, .espaces, .etapes, .itineraires { grid-template-columns: 1fr; }
    .grille-form { grid-template-columns: 1fr; }
    .formulaire { padding: 22px 18px; }
    .cta { padding: 32px 24px; }
    .pied-grille { grid-template-columns: 1fr; gap: 28px; }
    .hero-actions .btn { width: 100%; }
}
@media (prefers-reduced-motion: reduce) {
    * { animation: none !important; transition: none !important; scroll-behavior: auto !important; }
}

/* =========================================================
   École MOUSTAKBAL — habillage (logo texte, bandeau bleu, bouton Connexion)
   ========================================================= */
.barre { background: var(--nuit); }
.logo { font-size: 22px; font-weight: 800; letter-spacing: -.3px; color: #fff; }
.logo em { font-style: normal; color: var(--primaire-vif); }
.logo .logo-pastille { width: 38px; height: 38px; border-radius: 11px; }
.logo .logo-pastille svg { width: 21px; height: 21px; }
.nav a { color: var(--nuit-texte); font-size: 14.5px; padding: 9px 12px; }
.nav a.actif { background: transparent; color: #fff; box-shadow: inset 0 -2px 0 var(--primaire-vif); border-radius: 0; }
.nav a.btn-connexion { margin-left: 12px; padding: 9px 20px; border-radius: 10px; color: #fff; font-weight: 700; background: color-mix(in srgb, var(--primaire) 35%, transparent); border: 1px solid rgba(255,255,255,.18); }
.nav a.btn-connexion:hover { background: color-mix(in srgb, var(--primaire) 55%, transparent); }

/* Bandeau : dégradé bleu, sans photo (comme la maquette) */
.hero { background: linear-gradient(135deg, var(--nuit) 0%, var(--nuit-2) 55%, var(--primaire-fonce) 100%); }
.hero::before { background: radial-gradient(900px 400px at 85% 10%, color-mix(in srgb, var(--primaire) 28%, transparent), transparent 60%); }
.hero-int { padding: 88px 24px 100px; }
.hero h1 { font-size: clamp(34px, 5.4vw, 58px); line-height: 1.12; }
.hero h1 em { background: none; color: #fff; -webkit-text-fill-color: #fff; }
.hero p.chapo { color: var(--nuit-texte); max-width: 600px; }
.etiquette { text-transform: uppercase; letter-spacing: 1px; font-size: 12px; border-radius: 8px; background: rgba(255,255,255,.14); }
.btn-primaire { background: var(--primaire); box-shadow: 0 8px 20px color-mix(in srgb, var(--primaire) 35%, transparent); }
.btn-primaire:hover { background: var(--primaire-fonce); box-shadow: 0 10px 26px color-mix(in srgb, var(--primaire) 45%, transparent); }
.btn-contour { border-color: rgba(255,255,255,.55); background: transparent; }
.cta { background: linear-gradient(120deg, var(--nuit-2) 0%, var(--primaire) 100%); }
.section-nuit { background: linear-gradient(180deg, var(--nuit) 0%, var(--nuit-2) 100%); }
.pied { background: var(--nuit); }
.photo-bus { border-radius: 20px; box-shadow: 0 20px 50px rgba(15,23,42,.2); width: 100%; height: 340px; object-fit: cover; display: block; }
.puces { display: flex; flex-wrap: wrap; gap: 8px; margin: 0; padding: 0; list-style: none; }
.puces li { background: var(--primaire-clair); color: var(--primaire-fonce); padding: 5px 12px; border-radius: 999px; font-size: 13px; font-weight: 700; }
.case-option { display: flex; gap: 12px; align-items: flex-start; padding: 14px 16px; border: 1px solid var(--bord); border-radius: 12px; cursor: pointer; }
.case-option input { width: 20px; height: 20px; margin-top: 2px; accent-color: var(--primaire); flex: none; }
.case-option b { display: block; }
.case-option span { color: var(--texte-2); font-size: 14px; }
@media (max-width: 1020px) {
    .burger { display: flex; }
    .nav { display: none; position: absolute; top: 68px; left: 0; right: 0; flex-direction: column; align-items: stretch; background: var(--nuit); padding: 12px 24px 20px; border-bottom: 1px solid rgba(255,255,255,.1); box-shadow: 0 20px 30px rgba(0,0,0,.25); }
    .nav.ouvert { display: flex; }
    .nav a { padding: 13px 14px; }
    .nav a.actif { box-shadow: inset 3px 0 0 var(--primaire-vif); }
    .nav a.btn-connexion { margin: 8px 0 0; text-align: center; }
    .niveaux { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 760px) {
    .niveaux { grid-template-columns: 1fr; }
    .hero-int { padding: 60px 24px 72px; }
    .hero::before { background: radial-gradient(600px 300px at 80% 0%, color-mix(in srgb, var(--primaire) 25%, transparent), transparent 60%); }
}
.hero-texte { max-width: 780px; }
.champ.case-option { flex-direction: row; }

/* ===== Finitions communes (refonte du design) ===== */
.barre { background: color-mix(in srgb, var(--nuit) 94%, transparent); backdrop-filter: blur(10px); transition: var(--transition-theme); }
.hero { background: radial-gradient(900px 420px at 85% 0%, color-mix(in srgb, var(--accent) 30%, transparent), transparent 65%), linear-gradient(135deg, var(--nuit) 0%, var(--nuit-2) 55%, var(--primaire-fonce) 100%); }
.hero::before { background: radial-gradient(700px 360px at 10% 110%, color-mix(in srgb, var(--primaire) 30%, transparent), transparent 60%); }
.hero h1 em { color: var(--accent-vif); -webkit-text-fill-color: currentColor; }
.section-nuit, .pied { background: var(--degrade-nuit); }
.cta { background: radial-gradient(500px 260px at 100% 0%, color-mix(in srgb, var(--accent) 45%, transparent), transparent 70%), linear-gradient(120deg, var(--nuit-2) 0%, var(--primaire) 100%); }
.btn-primaire { background: var(--primaire); box-shadow: 0 8px 20px color-mix(in srgb, var(--primaire) 32%, transparent); }
.btn-primaire:hover { background: var(--primaire-fonce); }
.nav a.btn-connexion { background: var(--primaire); border-color: transparent; }
.nav a.btn-connexion:hover { background: var(--primaire-fonce); }
.formulaire legend .num svg { width: 16px; height: 16px; }
.boite.nuit .btn-clair { margin-top: 6px; }
.champ input, .champ select, .champ textarea { transition: border-color .15s, box-shadow .15s; }
.champ input:focus, .champ select:focus, .champ textarea:focus { box-shadow: 0 0 0 4px var(--anneau); }
:focus-visible { outline-color: var(--anneau); }
.pied .logo, .pied-grille > div > a.logo { display: inline-flex; color: #fff; padding: 0; }
.illu-bus { border-radius: 20px; padding: 24px; background: radial-gradient(400px 220px at 100% 0%, color-mix(in srgb, var(--accent) 40%, transparent), transparent 70%), var(--degrade-nuit); box-shadow: 0 20px 50px rgba(15,23,42,.2); }
.illu-bus svg { display: block; width: 100%; height: auto; }

/* =====================================================================
   REFONTE v2 — Accueil : bandeau en deux colonnes avec maquette du téléphone
   ===================================================================== */
.hero-grille { display: grid; grid-template-columns: 1.1fr .9fr; gap: 48px; align-items: center; }
.hero-accueil .hero-int { padding-top: 72px; padding-bottom: 96px; }
.hero-accueil .hero-texte { max-width: 600px; }
.hero-accueil h1 { font-size: clamp(36px, 5vw, 60px); letter-spacing: -1.5px; }
.hero .btn-contour { border-color: rgba(255,255,255,.35); }
.hero-atouts { display: flex; flex-wrap: wrap; gap: 10px 22px; list-style: none; padding: 0; margin: 30px 0 0; color: var(--nuit-texte); font-weight: 600; font-size: 14px; }
.hero-atouts li { display: flex; align-items: center; gap: 8px; }
.hero-atouts svg { width: 18px; height: 18px; color: var(--accent-vif); }
.hero-maquette { position: relative; display: flex; justify-content: center; padding: 20px 0; }
.telephone { width: 300px; padding: 14px; border-radius: 38px; background: #0b1020; box-shadow: 0 40px 80px rgba(0,0,0,.45), inset 0 0 0 2px rgba(255,255,255,.08); transform: rotate(-3deg); }
.telephone > * { background: #fff; color: var(--texte); }
.tel-barre { display: flex; align-items: center; gap: 10px; padding: 16px 16px 12px; border-radius: 26px 26px 0 0; background: var(--degrade-nuit) !important; color: #fff !important; font-size: 15px; }
.tel-logo { width: 30px; height: 30px; border-radius: 9px; display: flex; align-items: center; justify-content: center; background: var(--degrade); }
.tel-logo svg { width: 17px; height: 17px; }
.tel-bandeau { padding: 16px; background: var(--degrade) !important; color: #fff !important; }
.tel-bandeau small { display: block; opacity: .8; font-size: 12px; }
.tel-bandeau b { display: block; font-size: 20px; }
.tel-bandeau span { font-size: 13px; opacity: .9; }
.tel-carte { display: flex; align-items: center; gap: 10px; padding: 14px 16px; border-bottom: 1px solid var(--bord); }
.tel-carte b { display: block; font-size: 15px; }
.tel-carte small { color: var(--texte-3); font-size: 12px; }
.tel-av { width: 40px; height: 40px; flex: none; border-radius: 50%; background: var(--degrade); color: #fff; font-weight: 800; display: flex; align-items: center; justify-content: center; }
.tel-etat { margin-left: auto; padding: 4px 9px; border-radius: 999px; background: var(--vert-fond); color: var(--vert); font-size: 11px; font-weight: 800; }
.tel-arrets { list-style: none; margin: 0; padding: 16px 16px 22px 40px; border-radius: 0 0 26px 26px; position: relative; }
.tel-arrets li { position: relative; padding-bottom: 14px; font-size: 14px; }
.tel-arrets li:last-child { padding-bottom: 0; }
.tel-arrets li small { display: block; color: var(--texte-3); font-size: 12px; }
.tel-arrets li::before { content: ''; position: absolute; left: -22px; top: 4px; width: 12px; height: 12px; border-radius: 50%; border: 3px solid var(--bord); background: #fff; z-index: 1; }
.tel-arrets li::after { content: ''; position: absolute; left: -16px; top: 12px; bottom: -4px; width: 2px; background: var(--bord); }
.tel-arrets li:last-child::after { display: none; }
.tel-arrets li.fait::before { background: var(--accent); border-color: var(--accent); }
.tel-arrets li.fait::after { background: var(--accent); }
.tel-arrets li.ici::before { border-color: var(--primaire); box-shadow: 0 0 0 5px var(--anneau); }
.bulle-flottante { position: absolute; display: flex; align-items: center; gap: 10px; padding: 12px 14px; border-radius: 16px; background: #fff; color: var(--texte); box-shadow: 0 18px 40px rgba(0,0,0,.25); font-size: 13px; animation: flotte 5s ease-in-out infinite; }
.bulle-flottante svg { width: 34px; height: 34px; padding: 7px; border-radius: 10px; flex: none; }
.bulle-flottante b { display: block; font-size: 13.5px; }
.bulle-flottante small { color: var(--texte-3); }
.bulle-flottante.b1 { left: -10px; top: 70px; }
.bulle-flottante.b1 svg { background: var(--vert-fond); color: var(--vert); }
.bulle-flottante.b2 { right: -10px; bottom: 50px; animation-delay: -2.5s; }
.bulle-flottante.b2 svg { background: var(--primaire-clair); color: var(--primaire); }
@keyframes flotte { 50% { transform: translateY(-10px); } }
.carte .pic, .itin .pic, .contacts .pic { border-radius: 14px; }
.cartes .carte { position: relative; overflow: hidden; }
.cartes .carte::after { content: ''; position: absolute; left: 26px; right: 26px; bottom: 0; height: 3px; border-radius: 3px 3px 0 0; background: var(--degrade); transform: scaleX(0); transition: transform .25s; }
.cartes .carte:hover::after { transform: scaleX(1); }
.espace-tete.parent { background: var(--degrade); }
.espace-tete.chauffeur { background: linear-gradient(135deg, var(--accent), var(--primaire-fonce)); }
.espace-tete.admin { background: var(--degrade-nuit); }
.etape::before { background: var(--degrade); color: #fff; }
@media (max-width: 960px) { .hero-grille { grid-template-columns: 1fr; } .hero-maquette { display: none; } }
@media (prefers-reduced-motion: reduce) { .bulle-flottante { animation: none; } }
.tel-etat { white-space: nowrap; } .telephone { width: 320px; } .tel-carte small { white-space: nowrap; }

/* =====================================================================
   TOUCHES DE COULEUR — beige, jaune, bleu ciel, violet et rose sur le bleu
   (couleurs fixes : elles s'ajoutent à la couleur choisie dans « Couleurs »)
   ===================================================================== */
:root {
    --beige: #f6eedc;  --beige-fonce: #e8d9b5;
    --jaune: #fbbf24;  --jaune-vif: #fcd34d;  --jaune-fonce: #b45309;  --jaune-clair: #fef3c7;
    --ciel: #38bdf8;   --ciel-fonce: #0284c7; --ciel-clair: #e0f2fe;
    --violet: #8b5cf6; --violet-fonce: #6d28d9; --violet-clair: #ede9fe;
    --rose: #ec4899;   --rose-fonce: #be185d;  --rose-clair: #fce7f3;
    --arc: linear-gradient(90deg, var(--ciel), var(--violet), var(--rose), var(--jaune));
}

/* Fond beige doux pour les sections claires (s'adapte au mode sombre) */
body { background: color-mix(in srgb, var(--beige) 45%, var(--fond)); }
.section:not(.section-nuit):nth-of-type(even) { background: color-mix(in srgb, var(--beige) 80%, var(--fond)); }
.section-blanche { background: var(--blanc); }

/* Barre de navigation : fin liseré multicolore + soulignement jaune */
.barre { border-bottom: 0; }
.barre::after { content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 3px; background: var(--arc); opacity: .9; }
.nav a.actif { box-shadow: inset 0 -2px 0 var(--jaune); }
.logo em { color: var(--jaune-vif); }

/* Bandeau d'accueil : halos bleu ciel / violet / rose, accents jaunes */
.hero { background:
        radial-gradient(700px 380px at 90% 0%, color-mix(in srgb, var(--ciel) 35%, transparent), transparent 65%),
        radial-gradient(520px 320px at 55% 110%, color-mix(in srgb, var(--violet) 30%, transparent), transparent 65%),
        linear-gradient(135deg, var(--nuit) 0%, var(--nuit-2) 55%, var(--primaire-fonce) 100%); }
.hero::before { background: radial-gradient(500px 300px at 0% 100%, color-mix(in srgb, var(--rose) 22%, transparent), transparent 65%); }
.hero h1 em { color: var(--jaune-vif); -webkit-text-fill-color: currentColor; }
.etiquette { border-color: color-mix(in srgb, var(--jaune) 45%, transparent); }
.etiquette .point { background: var(--jaune); box-shadow: 0 0 0 0 color-mix(in srgb, var(--jaune) 70%, transparent); }
.hero-atouts svg { color: var(--jaune-vif); }
.hero .btn-primaire { background: var(--jaune); color: var(--nuit); box-shadow: 0 10px 24px color-mix(in srgb, var(--jaune) 35%, transparent); }
.hero .btn-primaire:hover { background: var(--jaune-vif); }
.bulle-flottante.b2 svg { background: var(--rose-clair); color: var(--rose); }

/* Chiffres : une couleur par chiffre */
.chiffres-grille { border-top: 4px solid transparent; border-image: var(--arc) 1; }
.chiffre:nth-child(1) strong { color: var(--ciel-fonce); }
.chiffre:nth-child(2) strong { color: var(--violet-fonce); }
.chiffre:nth-child(3) strong { color: var(--rose-fonce); }
.chiffre:nth-child(4) strong { color: var(--jaune-fonce); }

/* Titres de section */
.sur-titre { color: var(--violet-fonce); }
.section-nuit .sur-titre { color: var(--jaune-vif); }

/* Cartes : pastilles d'icône colorées + soulignement arc-en-ciel au survol */
.pic.bleu { background: var(--ciel-clair); color: var(--ciel-fonce); }
.pic.orange { background: var(--jaune-clair); color: var(--jaune-fonce); }
.pic.violet { background: var(--violet-clair); color: var(--violet-fonce); }
.pic.rose { background: var(--rose-clair); color: var(--rose-fonce); }
.cartes .carte::after { background: var(--arc); }
.cartes .carte:nth-child(6n+1):hover { border-color: var(--ciel); }
.cartes .carte:nth-child(6n+2):hover { border-color: var(--violet); }
.cartes .carte:nth-child(6n+3):hover { border-color: var(--rose); }
.cartes .carte:nth-child(6n+4):hover { border-color: var(--jaune); }

/* Étapes : numéros jaune, rose, bleu ciel */
.etape:nth-child(3n+1)::before { background: linear-gradient(135deg, var(--jaune-vif), var(--jaune)); color: var(--nuit); }
.etape:nth-child(3n+2)::before { background: linear-gradient(135deg, var(--rose), var(--violet)); color: #fff; }
.etape:nth-child(3n+3)::before { background: linear-gradient(135deg, var(--ciel), var(--primaire)); color: #fff; }
.etape { transition: border-color .2s, background .2s; }
.etape:hover { border-color: color-mix(in srgb, var(--jaune) 50%, transparent); background: rgba(255,255,255,.09); }

/* Les espaces : un dégradé par profil */
.espace-tete.parent { background: linear-gradient(135deg, var(--ciel), var(--primaire)); }
.espace-tete.chauffeur { background: linear-gradient(135deg, var(--violet), var(--rose)); }
.espace-tete.admin { background: linear-gradient(135deg, var(--nuit), var(--violet-fonce)); }
.espace-tete.financier, .espace-tete.finances { background: linear-gradient(135deg, var(--jaune), var(--jaune-fonce)); color: var(--nuit); }

/* Puces, pastilles, FAQ */
.puces li:nth-child(4n+2) { background: var(--violet-clair); color: var(--violet-fonce); }
.puces li:nth-child(4n+3) { background: var(--rose-clair); color: var(--rose-fonce); }
.puces li:nth-child(4n+4) { background: var(--jaune-clair); color: var(--jaune-fonce); }
.pastille.orange { background: var(--jaune-clair); color: var(--jaune-fonce); }
.faq summary::after { color: var(--rose); }
.faq details[open] { border-color: color-mix(in srgb, var(--violet) 40%, var(--bord)); }

/* Formulaires : numéros d'étape colorés */
.formulaire fieldset:nth-of-type(4n+2) legend .num { background: var(--violet-clair); color: var(--violet-fonce); }
.formulaire fieldset:nth-of-type(4n+3) legend .num { background: var(--rose-clair); color: var(--rose-fonce); }
.formulaire fieldset:nth-of-type(4n+4) legend .num { background: var(--jaune-clair); color: var(--jaune-fonce); }
.boite { border-top: 3px solid var(--jaune); }
.boite.nuit { border-top: 0; }

/* Bandeau d'appel : halo jaune et rose */
.cta { background:
       radial-gradient(420px 240px at 100% 0%, color-mix(in srgb, var(--jaune) 40%, transparent), transparent 70%),
       radial-gradient(420px 240px at 0% 100%, color-mix(in srgb, var(--rose) 35%, transparent), transparent 70%),
       linear-gradient(120deg, var(--nuit-2) 0%, var(--primaire) 100%); }
.cta .btn { background: var(--jaune); color: var(--nuit); }
.cta .btn:hover { background: var(--jaune-vif); }

/* Pied de page */
.pied { position: relative; }
.pied::before { content: ''; position: absolute; left: 0; right: 0; top: 0; height: 4px; background: var(--arc); }
.pied h4 { color: var(--jaune-vif); }
.pied-grille p svg { color: var(--ciel); }
.pied a:hover { color: var(--jaune-vif); }
.cta .btn-contour { background: transparent; color: #fff; border-color: rgba(255,255,255,.6); }
.cta .btn-contour:hover { background: rgba(255,255,255,.12); }
</style>
</head>
<body>
<a class="saut" href="#contenu">Aller au contenu</a>
<header class="barre">
    <div class="conteneur barre-int">
        <a class="logo" href="accueil.php" aria-label="<?= h(SITE['nom']) ?> — accueil"><span class="logo-pastille"><?= ico('bus') ?></span><span>Transport <em><?= h(SITE['nom_court']) ?></em></span></a>
        <button class="burger" id="burger" type="button" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="nav">
            <span></span><span></span><span></span>
        </button>
        <nav id="nav" class="nav" aria-label="Navigation principale">
            <?php foreach ($liens as $cle => [$url, $lib]): ?>
                <a href="<?= $url ?>" class="<?= $cle === $actif ? 'actif' : '' ?>" <?= $cle === $actif ? 'aria-current="page"' : '' ?>><?= $lib ?></a>
            <?php endforeach; ?>
            <?php if ($connecte): ?>
                <a class="btn-connexion" href="<?= h($tableaux[$_SESSION['role']]) ?>">Mon espace</a>
            <?php else: ?>
                <a class="btn-connexion" href="<?= h(SITE['connexion']) ?>">Connexion</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main id="contenu">
<?php
}

// Fin de page : pied de page + script du menu mobile
function site_bas(): void { ?>
</main>
<footer class="pied">
    <div class="conteneur pied-grille">
        <div>
            <a class="logo" href="accueil.php"><span class="logo-pastille"><?= ico('bus') ?></span><span>Transport <em><?= h(SITE['nom_court']) ?></em></span></a>
            <p class="pied-texte">Le trajet des élèves, suivi de l'arrêt jusqu'à l'école — pour l'administration, les chauffeurs et les parents.</p>
        </div>
        <div>
            <h4>Le site</h4>
            <a href="presentation.php">Présentation</a>
            <a href="services.php">Nos services</a>
            <a href="itineraires.php">Itinéraires</a>
            <a href="preinscription.php">Préinscription en ligne</a>
            <a href="contact.php">Contact</a>
        </div>
        <div>
            <h4>Nous joindre</h4>
            <p><?= ico('pin') ?><span><?= h(SITE['adresse']) ?></span></p>
            <p><?= ico('tel') ?><a href="tel:<?= h(preg_replace('/[^+0-9]/', '', SITE['telephone'])) ?>"><?= h(SITE['telephone']) ?></a></p>
            <p><?= ico('courriel') ?><a href="mailto:<?= h(SITE['email']) ?>"><?= h(SITE['email']) ?></a></p>
        </div>
    </div>
    <div class="conteneur pied-bas">
        <span>© <?= date('Y') ?> <?= h(SITE['nom']) ?>. Tous droits réservés.</span>
        <a href="<?= h(SITE['connexion']) ?>">Connexion · parents, chauffeurs, administration</a>
    </div>
</footer>
<script>
    // Menu mobile
    const burger = document.getElementById('burger'), nav = document.getElementById('nav');
    burger.addEventListener('click', () => {
        const ouvert = nav.classList.toggle('ouvert');
        burger.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
    });
</script>
</body>
</html>
<?php
}
