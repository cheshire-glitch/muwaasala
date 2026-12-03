<?php
// espace_chauffeur.php — Code partagé par les pages de l'espace chauffeur
// (sécurité, chauffeur connecté, fonctions utiles, haut et bas de page)
date_default_timezone_set('Africa/Djibouti');   // heures de montée/descente à l'heure de Djibouti
require_once __DIR__ . '/securite.php';   // session sécurisée + en-têtes
require_once 'config.php';   // doit créer la variable $pdo (connexion PDO)
require_once __DIR__ . '/app_commun.php';   // icônes + barre du haut (affichage seulement)

// Réservé aux chauffeurs
if (($_SESSION['role'] ?? '') !== 'chauffeur') {
    header('Location: login.php');
    exit;
}
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

function h($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }

// Jeton anti-falsification (CSRF)
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$csrf = $_SESSION['csrf'];
function verifier_csrf(): bool { return hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? ''); }
function flash(string $type, string $texte): void { $_SESSION['flash'] = [$type, $texte]; }
function lire_flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }

// ===== Le chauffeur connecté =====
// login.php doit avoir rangé l'id de l'utilisateur dans la session ($_SESSION['id'])
$idUtilisateur = (int) ($_SESSION['id'] ?? $_SESSION['user_id'] ?? $_SESSION['utilisateur_id'] ?? 0);
$st = $pdo->prepare("SELECT c.id, c.disponible, c.motif_indisponibilite, c.numero_permis, c.date_expiration_permis,
                            u.nom, u.prenom, u.email
                     FROM chauffeurs c JOIN utilisateurs u ON u.id = c.utilisateur_id
                     WHERE u.id = ? AND u.role = 'chauffeur' AND u.actif = 1");
$st->execute([$idUtilisateur]);
$moi = $st->fetch();
if (!$moi) {
    // Session sans id valable : on renvoie vers la connexion
    session_destroy();
    header('Location: login.php');
    exit;
}
$moi['nom_complet'] = trim($moi['prenom'] . ' ' . $moi['nom']);

const STATUTS_TRAJET = [
    'prevu'    => ['Prévu',    'bleu'],
    'en_cours' => ['En cours', 'vert'],
    'termine'  => ['Terminé',  'gris'],
    'annule'   => ['Annulé',   'rouge'],
];

function initiales(string $prenom, string $nom): string {
    return mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
}
function couleur_avatar(string $texte): string {
    $c = ['#2563eb', '#0d9488', '#7c3aed', '#db2777', '#ea580c', '#0891b2', '#4f46e5', '#16a34a'];
    return $c[abs(crc32($texte)) % count($c)];
}
function hm(?string $t): string { return $t ? substr($t, 0, 5) : ''; }
function date_fr(string $date): string {
    $jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    $mois  = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $t = strtotime($date);
    return $jours[(int) date('w', $t)] . ' ' . (int) date('j', $t) . ' ' . $mois[(int) date('n', $t) - 1];
}

// Photo de l'élève, ou ses initiales sur un rond de couleur
function avatar_eleve(array $e, string $classe = ''): string {
    $nom = trim($e['prenom'] . ' ' . $e['nom']);
    if (!empty($e['photo'])) {
        return '<img class="av ' . $classe . '" src="' . h($e['photo']) . '" alt="Photo de ' . h($nom) . '" loading="lazy">';
    }
    return '<div class="av ' . $classe . '" style="background:' . couleur_avatar($nom) . '">' . h(initiales($e['prenom'], $e['nom'])) . '</div>';
}

// ===== Aller ou retour ? =====
// Trajet qui commence avant midi = ALLER (arrêt 1 → école)
// Trajet qui commence à midi ou après = RETOUR (école → arrêts, dans l'ordre inverse)
function sens_trajet(array $t): string {
    return substr((string) $t['heure_debut'], 0, 5) < '12:00' ? 'aller' : 'retour';
}

// Une position GPS est-elle bien à Djibouti ? (0,0 ou une position vide est ignorée)
function dans_djibouti($lat, $lng): bool {
    if ($lat === null || $lng === null || $lat === '' || $lng === '') { return false; }
    $lat = (float) $lat; $lng = (float) $lng;
    return $lat >= 10.9 && $lat <= 12.8 && $lng >= 41.7 && $lng <= 43.5;
}

// ===== Trajets et élèves du chauffeur =====
// Un trajet du chauffeur connecté (ou null s'il ne lui appartient pas)
function charger_trajet(PDO $pdo, int $idTrajet, int $idChauffeur): ?array {
    $st = $pdo->prepare("SELECT t.id, t.itineraire_id, t.vehicule_id, t.date_trajet, t.heure_debut, t.heure_fin, t.statut,
                                i.nom AS itineraire, v.immatriculation, v.capacite
                         FROM trajets t JOIN itineraires i ON i.id = t.itineraire_id JOIN vehicules v ON v.id = t.vehicule_id
                         WHERE t.id = ? AND t.chauffeur_id = ?");
    $st->execute([$idTrajet, $idChauffeur]);
    $t = $st->fetch();
    if (!$t) { return null; }
    $t['sens'] = sens_trajet($t);
    return $t;
}

// Les élèves du trajet (ceux de l'itinéraire, actifs), avec leur statut actuel.
// Chaque élève est rattaché à SON arrêt (arret_montee_id) ; l'école = arret_descente_id.
//   ALLER  : il monte à son arrêt, il descend à l'école.
//   RETOUR : il monte à l'école, il descend à son arrêt.
// Table presences : une ligne par événement ; le statut actuel = le dernier événement.
function eleves_du_trajet(PDO $pdo, array $trajet): array {
    $st = $pdo->prepare("
        SELECT e.id, e.nom, e.prenom, e.photo, c.nom AS classe, a.arret_montee_id, a.arret_descente_id,
               (SELECT p.statut FROM presences p WHERE p.trajet_id = ? AND p.eleve_id = e.id
                 ORDER BY p.date_heure DESC, p.id DESC LIMIT 1) AS statut,
               (SELECT MAX(p.date_heure) FROM presences p WHERE p.trajet_id = ? AND p.eleve_id = e.id AND p.statut = 'monte')    AS heure_montee,
               (SELECT MAX(p.date_heure) FROM presences p WHERE p.trajet_id = ? AND p.eleve_id = e.id AND p.statut = 'descendu') AS heure_descente,
               (SELECT pe.parent_id FROM parent_eleve pe WHERE pe.eleve_id = e.id LIMIT 1) AS parent_id,
               (SELECT CONCAT_WS(' ', u.prenom, u.nom) FROM parent_eleve pe JOIN parents pa ON pa.id = pe.parent_id JOIN utilisateurs u ON u.id = pa.utilisateur_id
                 WHERE pe.eleve_id = e.id LIMIT 1) AS nom_parent
        FROM affectations_eleves a
        JOIN eleves e ON e.id = a.eleve_id
        LEFT JOIN classes c ON c.id = e.classe_id
        WHERE a.itineraire_id = ? AND e.actif = 1
        ORDER BY e.nom, e.prenom");
    $st->execute([$trajet['id'], $trajet['id'], $trajet['id'], $trajet['itineraire_id']]);
    $aller = ($trajet['sens'] ?? sens_trajet($trajet)) === 'aller';
    $liste = [];
    foreach ($st->fetchAll() as $e) {
        $e['monte_ici']   = (int) ($aller ? $e['arret_montee_id'] : $e['arret_descente_id']);
        $e['descend_ici'] = (int) ($aller ? $e['arret_descente_id'] : $e['arret_montee_id']);
        $liste[(int) $e['id']] = $e;
    }
    return $liste;
}

// Les arrêts dans l'ordre du trajet : ALLER = 1, 2, 3… école ; RETOUR = école… 3, 2, 1
function arrets_itineraire(PDO $pdo, int $itin, string $sens = 'aller'): array {
    $st = $pdo->prepare('SELECT id, nom, ordre, heure_passage, latitude, longitude FROM arrets WHERE itineraire_id = ? ORDER BY ordre');
    $st->execute([$itin]);
    $arrets = $st->fetchAll();
    foreach ($arrets as &$a) {
        if (!dans_djibouti($a['latitude'], $a['longitude'])) { $a['latitude'] = $a['longitude'] = null; }
    }
    unset($a);
    return $sens === 'retour' ? array_reverse($arrets) : $arrets;
}

function haut_page(string $titre, string $retour = '', bool $carte = false): void {
    global $moi; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php css_theme(); ?>
    <?php js_theme(); ?>
    <meta name="theme-color" content="#0b1b3f">
    <title><?= h($titre) ?> · Espace chauffeur</title>
    <?php css_app(); ?>
    <?php if ($carte): ?>
    <!-- Carte : API Leaflet + OpenStreetMap (gratuite, sans clé, fonctionne sur téléphone) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <?php endif; ?>
</head>
<body>
    <?php barre_app('chauffeur', [['chauffeur_dash.php', 'volant', 'Mon trajet']], 'chauffeur_dash.php', $moi['nom_complet'] ?? '', $retour); ?>
    <main class="contenu">
<?php }

function afficher_flash(?array $f): void {
    if ($f) { echo '<div class="alerte ' . h($f[0]) . '" role="status">' . h($f[1]) . '</div>'; }
}

function bas_page(): void { ?>
    </main>
    <script>
        const alerte = document.querySelector('.alerte.ok');
        if (alerte) setTimeout(() => { alerte.style.opacity = 0; setTimeout(() => alerte.remove(), 400); }, 4000);
    </script>
</body>
</html>
<?php }
