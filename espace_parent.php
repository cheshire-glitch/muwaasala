<?php
// espace_parent.php — Code partagé par les pages de l'espace parent
date_default_timezone_set('Africa/Djibouti');
require_once __DIR__ . '/securite.php';   // session sécurisée + en-têtes
require_once 'config.php';   // doit créer la variable $pdo (connexion PDO)
require_once __DIR__ . '/app_commun.php';   // icônes + barre du haut (affichage seulement)

// Réservé aux parents
if (($_SESSION['role'] ?? '') !== 'parent') {
    if (isset($_GET['json'])) { http_response_code(401); exit; }
    header('Location: login.php');
    exit;
}
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// Jeton anti-falsification (CSRF) pour l'envoi des messages
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$csrf = $_SESSION['csrf'];

function h($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }
function hm(?string $t): string { return $t ? substr($t, 0, 5) : ''; }

// Le parent connecté (login.php doit avoir rangé l'id de l'utilisateur dans $_SESSION['id'])
$idUtilisateur = (int) ($_SESSION['id'] ?? $_SESSION['user_id'] ?? $_SESSION['utilisateur_id'] ?? 0);
$st = $pdo->prepare("SELECT p.id, u.nom, u.prenom FROM parents p JOIN utilisateurs u ON u.id = p.utilisateur_id
                     WHERE u.id = ? AND u.role = 'parent' AND u.actif = 1");
$st->execute([$idUtilisateur]);
$moi = $st->fetch();
if (!$moi) {
    if (isset($_GET['json'])) { http_response_code(401); exit; }
    session_destroy();
    header('Location: login.php');
    exit;
}

// ===== Carte limitée à Djibouti =====
// Une coordonnée hors de Djibouti (ex. : 0,0 quand l'arrêt n'a pas de GPS) est ignorée.
const ZONE_DJIBOUTI = ['lat_min' => 10.9, 'lat_max' => 12.8, 'lng_min' => 41.7, 'lng_max' => 43.5];
function dans_djibouti($lat, $lng): bool {
    if ($lat === null || $lng === null) { return false; }
    $lat = (float) $lat; $lng = (float) $lng;
    return $lat >= ZONE_DJIBOUTI['lat_min'] && $lat <= ZONE_DJIBOUTI['lat_max']
        && $lng >= ZONE_DJIBOUTI['lng_min'] && $lng <= ZONE_DJIBOUTI['lng_max'];
}
// Distance en mètres entre deux points GPS
function distance_m(float $lat1, float $lng1, float $lat2, float $lng2): float {
    $r = fn($x) => $x * M_PI / 180;
    $h = sin(($r($lat2) - $r($lat1)) / 2) ** 2 + cos($r($lat1)) * cos($r($lat2)) * sin(($r($lng2) - $r($lng1)) / 2) ** 2;
    return 2 * 6371000 * asin(min(1, sqrt($h)));
}
const RAYON_ARRET_M = 150;

// Trajet qui commence avant midi = ALLER (arrêt 1 → école) ; sinon RETOUR (école → arrêts dans l'ordre inverse)
function sens_trajet(array $t): string {
    return substr((string) $t['heure_debut'], 0, 5) < '12:00' ? 'aller' : 'retour';
}   // le bus est « à l'arrêt » quand il passe à moins de 150 m

/**
 * Situation du jour pour chaque enfant du parent :
 * son trajet du jour (en cours d'abord), la dernière position du bus, le statut de l'enfant,
 * et pour chaque arrêt de l'itinéraire : le bus y est-il déjà passé, et à quelle heure.
 * Seuls les trajets des enfants de CE parent sont renvoyés.
 */
function suivi_enfants(PDO $pdo, int $idParent): array {
    $st = $pdo->prepare("
        SELECT e.id, e.nom, e.prenom, e.photo, cl.nom AS classe, a.itineraire_id, a.arret_montee_id, a.arret_descente_id,
               am.nom AS arret_montee, am.heure_passage AS heure_montee_prevue,
               ad.nom AS arret_descente
        FROM parent_eleve pe
        JOIN eleves e ON e.id = pe.eleve_id
        LEFT JOIN affectations_eleves a ON a.eleve_id = e.id
        LEFT JOIN arrets am ON am.id = a.arret_montee_id
        LEFT JOIN arrets ad ON ad.id = a.arret_descente_id
        LEFT JOIN classes cl ON cl.id = e.classe_id
        WHERE pe.parent_id = ? AND e.actif = 1
        ORDER BY e.prenom");
    $st->execute([$idParent]);
    $enfants = $st->fetchAll();

    foreach ($enfants as &$e) {
        $e['trajet'] = null;
        if (!$e['itineraire_id']) { continue; }
        // Trajet du jour : celui en cours, sinon le prochain prévu, sinon le dernier terminé
        $st = $pdo->prepare("
            SELECT t.id, t.chauffeur_id, t.statut, t.heure_debut, t.heure_fin, i.nom AS itineraire, v.immatriculation,
                   CONCAT_WS(' ', u.prenom, u.nom) AS chauffeur
            FROM trajets t
            JOIN itineraires i  ON i.id = t.itineraire_id
            JOIN vehicules v    ON v.id = t.vehicule_id
            JOIN chauffeurs c   ON c.id = t.chauffeur_id
            JOIN utilisateurs u ON u.id = c.utilisateur_id
            WHERE t.itineraire_id = ? AND t.date_trajet = CURRENT_DATE AND t.statut <> 'annule'
            ORDER BY CASE t.statut WHEN 'en_cours' THEN 0 WHEN 'prevu' THEN 1 ELSE 2 END, t.heure_debut");
        $st->execute([$e['itineraire_id']]);
        $t = $st->fetch();
        if (!$t) { continue; }
        $t['sens'] = sens_trajet($t);

        // Dernier événement de l'enfant sur ce trajet (monte ou descendu)
        $st = $pdo->prepare('SELECT statut, date_heure FROM presences WHERE trajet_id = ? AND eleve_id = ? ORDER BY date_heure DESC, id DESC LIMIT 1');
        $st->execute([$t['id'], $e['id']]);
        $p = $st->fetch();
        $t['statut_enfant'] = $p['statut'] ?? null;
        $t['heure_enfant']  = $p ? date('H:i', strtotime($p['date_heure'])) : null;

        // Arrêts dans l'ordre du trajet (ALLER : 1, 2… école ; RETOUR : école… 2, 1). Coordonnées hors Djibouti ignorées.
        $st = $pdo->prepare('SELECT id, nom, ordre, heure_passage, latitude, longitude FROM arrets WHERE itineraire_id = ? ORDER BY ordre');
        $st->execute([$e['itineraire_id']]);
        $arrets = array_map(fn($a) => [
            'id' => (int) $a['id'], 'nom' => $a['nom'], 'heure' => hm($a['heure_passage']),
            'lat' => dans_djibouti($a['latitude'], $a['longitude']) ? (float) $a['latitude'] : null,
            'lng' => dans_djibouti($a['latitude'], $a['longitude']) ? (float) $a['longitude'] : null,
            'passe' => false, 'heure_reelle' => null,
        ], $st->fetchAll());
        if ($t['sens'] === 'retour') { $arrets = array_reverse($arrets); }

        // Positions du bus pendant ce trajet (la dernière sert à la carte)
        $t['position'] = null;
        $positions = [];
        if (in_array($t['statut'], ['en_cours', 'termine'], true)) {
            $st = $pdo->prepare('SELECT latitude, longitude, precision_m, date_heure FROM positions_bus WHERE trajet_id = ? ORDER BY date_heure, id');
            $st->execute([$t['id']]);
            $positions = $st->fetchAll();
            $der = end($positions);
            if ($der && $t['statut'] === 'en_cours') {
                $t['position'] = [
                    'lat' => (float) $der['latitude'], 'lng' => (float) $der['longitude'],
                    'precision' => $der['precision_m'] !== null ? (int) $der['precision_m'] : null,
                    'heure' => date('H:i:s', strtotime($der['date_heure'])),
                    'il_y_a' => max(0, time() - strtotime($der['date_heure'])),
                    'dans_djibouti' => dans_djibouti($der['latitude'], $der['longitude']),
                ];
            }
        }

        // ===== Arrêts où le bus est déjà passé =====
        $atteint = -1;
        if (in_array($t['statut'], ['en_cours', 'termine'], true)) {
            // 1) Un élève a été coché à cet arrêt par le chauffeur
            $st = $pdo->prepare('SELECT arret_id, MIN(date_heure) AS h FROM presences WHERE trajet_id = ? GROUP BY arret_id');
            $st->execute([$t['id']]);
            $parArret = [];
            foreach ($st->fetchAll() as $r) { $parArret[(int) $r['arret_id']] = $r['h']; }
            foreach ($arrets as $k => &$a) {
                $h = $parArret[$a['id']] ?? null;
                // 2) Sinon : le GPS du bus est passé à moins de 150 m de l'arrêt
                if (!$h && $a['lat'] !== null) {
                    foreach ($positions as $pos) {
                        if (distance_m($a['lat'], $a['lng'], (float) $pos['latitude'], (float) $pos['longitude']) <= RAYON_ARRET_M) { $h = $pos['date_heure']; break; }
                    }
                }
                if ($h) { $a['heure_reelle'] = date('H:i', strtotime($h)); $atteint = $k; }
            }
            unset($a);
            if ($t['statut'] === 'termine') { $atteint = count($arrets) - 1; }
            // Tous les arrêts avant le dernier arrêt atteint sont « passés »
            foreach ($arrets as $k => &$a) { $a['passe'] = $k <= $atteint; }
            unset($a);
        }
        // Tous les arrêts du bus, dans l'ordre du trajet
        $t['arrets_tous']   = $arrets;
        $t['prochain_tous'] = ($t['statut'] === 'en_cours' && $atteint + 1 < count($arrets)) ? $atteint + 1 : null;

        // Le parent voit TOUS les arrêts du bus (l'arrêt de son enfant est marqué ⭐)
        $t['arrets']   = $arrets;
        $t['prochain'] = $t['prochain_tous'];
        $e['trajet'] = $t;
    }
    return $enfants;
}

// Position (0, 1, 2…) de l'arrêt de l'enfant dans l'itinéraire
function index_arret_enfant(array $e): ?int {
    foreach ($e['trajet']['arrets_tous'] ?? [] as $k => $a) {
        if ($a['id'] === (int) $e['arret_montee_id']) { return $k; }
    }
    return null;
}

// Phrase qui résume où en est l'enfant
function phrase_enfant(array $e): string {
    $t = $e['trajet'];
    if (!$t) { return "Pas de trajet aujourd'hui."; }
    $prenom = $e['prenom'];
    $aller  = $t['sens'] === 'aller';
    $sonArret = $e['arret_montee'];                         // l'arrêt de l'enfant
    $ecole    = $e['arret_descente'] ?: "l'école";
    switch ($t['statut_enfant']) {
        case 'monte':
            return $aller ? "🚌 $prenom est dans le bus depuis {$t['heure_enfant']}. Direction : $ecole."
                          : "🚌 $prenom est dans le bus depuis {$t['heure_enfant']}. Descente à « $sonArret ».";
        case 'descendu':
            return $aller ? "✅ Arrivée de $prenom à $ecole à {$t['heure_enfant']}."
                          : "✅ $prenom est descendu(e) à « $sonArret » à {$t['heure_enfant']}.";
    }
    if ($t['statut'] === 'termine') { return "$prenom n'a pas pris le bus aujourd'hui."; }
    if ($t['statut'] !== 'en_cours') {
        return $aller ? "Bus prévu à « $sonArret » à " . hm($e['heure_montee_prevue']) . '.'
                      : "Retour : le bus part de $ecole à " . hm($t['heure_debut']) . '.';
    }
    if (!$aller) { return "Le bus du retour est parti. $prenom n'a pas encore été coché(e) dans le bus."; }

    // ALLER en cours : où est le bus par rapport à l'arrêt de l'enfant ?
    $k = index_arret_enfant($e);
    $arrets = $t['arrets_tous'];
    if ($k !== null && $arrets[$k]['passe']) {
        return "Le bus est passé à « $sonArret » à " . ($arrets[$k]['heure_reelle'] ?: '—') . ", mais $prenom n'a pas été coché(e) dans le bus.";
    }
    if ($t['prochain_tous'] !== null && $k !== null) {
        $reste = $k - $t['prochain_tous'];
        if ($reste === 0) { return "🚌 Le bus arrive bientôt à l'arrêt de $prenom, « $sonArret »."; }
        return "🚌 Le bus est en route vers « $sonArret » : encore $reste arrêt" . ($reste > 1 ? 's' : '') . " avant celui de $prenom.";
    }
    return "Le bus est en route. $prenom l'attend à « $sonArret » (prévu à " . hm($e['heure_montee_prevue']) . ').';
}

// État du jour en quelques mots (pour la liste des enfants) : [texte, couleur]
function etat_court(array $e): array {
    $t = $e['trajet'];
    if (!$t) { return ["Pas de trajet aujourd'hui", 'gris']; }
    $aller = $t['sens'] === 'aller';
    if ($t['statut_enfant'] === 'monte')    { return ['Dans le bus depuis ' . $t['heure_enfant'], 'bleu']; }
    if ($t['statut_enfant'] === 'descendu') { return [($aller ? "Arrivé(e) à l'école à " : 'Descendu(e) à ') . $t['heure_enfant'], 'vert']; }
    if ($t['statut'] === 'termine')         { return ["N'a pas pris le bus", 'gris']; }
    if ($t['statut'] === 'en_cours')        { return ['Bus en route', 'orange']; }
    return [($aller ? 'Aller' : 'Retour') . ' prévu à ' . hm($aller && $e['heure_montee_prevue'] ? $e['heure_montee_prevue'] : $t['heure_debut']), 'gris'];
}

// Photo de l'enfant, ou ses initiales (si la photo ne se charge pas, les initiales restent visibles derrière)
function avatar_enfant(array $e, string $classe = 'av'): string {
    $nom = trim($e['prenom'] . ' ' . $e['nom']);
    $ini = h(mb_strtoupper(mb_substr($e['prenom'], 0, 1) . mb_substr($e['nom'], 0, 1)));
    if (!empty($e['photo'])) {
        return '<span class="' . $classe . ' av-photo" data-ini="' . $ini . '"><img src="' . h($e['photo']) . '" alt="Photo de ' . h($nom) . '" onerror="this.remove()"></span>';
    }
    return '<div class="' . $classe . '">' . $ini . '</div>';
}

// Barre du haut de l'espace parent ($actif = page en cours ; $retour = bouton retour pour les pages de détail)
function barre_parent(string $actif, string $retour = ''): void {
    global $moi;
    barre_app('parent', [
        ['parent_dash.php',        'maison', 'Accueil'],
        ['parent_paiements.php',   'piece',  'Paiements'],
        ['parent_reclamation.php', 'alerte', 'Réclamation'],
    ], $actif, trim(($moi['prenom'] ?? '') . ' ' . ($moi['nom'] ?? '')), $retour);
}
