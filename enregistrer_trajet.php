<?php
// enregistrer_trajet.php — Planifie un trajet (sur un ou plusieurs jours) ou enregistre les modifications
require_once 'commun.php';
require_once 'trajet_commun.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_trajets.php'); exit; }

$action = $_POST['action'] ?? '';
$id     = (int) ($_POST['id'] ?? 0);
$retour = (string) ($_POST['retour'] ?? '');
$page_form = $action === 'modifier'
    ? 'modifier_trajet.php?id=' . $id . '&retour=' . urlencode($retour)
    : 'ajouter_trajet.php';
$jours = array_values(array_intersect(array_map('intval', (array) ($_POST['jours'] ?? [])), array_keys(JOURS_SEMAINE)));
$erreur = function (string $message) use ($page_form, $jours) {
    flash('err', $message);
    $_SESSION['saisie_trajet'] = [
        'itineraire_id' => (int) ($_POST['itineraire_id'] ?? 0), 'vehicule_id' => (int) ($_POST['vehicule_id'] ?? 0),
        'chauffeur_id' => (int) ($_POST['chauffeur_id'] ?? 0), 'date_trajet' => $_POST['date_trajet'] ?? '',
        'heure_debut' => $_POST['heure_debut'] ?? '', 'heure_fin' => $_POST['heure_fin'] ?? '',
        'repeter' => isset($_POST['repeter']) ? 1 : 0, 'jusquau' => $_POST['jusquau'] ?? '', 'jours' => $jours,
    ];
    header('Location: ' . $page_form);
    exit;
};

if (!verifier_csrf())                                  { $erreur('Session expirée, recharge la page.'); }
if (!in_array($action, ['ajouter', 'modifier'], true)) { $erreur('Action inconnue.'); }

// ===== Lecture des champs =====
$itin      = (int) ($_POST['itineraire_id'] ?? 0);
$vehicule  = (int) ($_POST['vehicule_id'] ?? 0);
$chauffeur = (int) ($_POST['chauffeur_id'] ?? 0);
$dateTxt   = $_POST['date_trajet'] ?? '';
$debut     = $_POST['heure_debut'] ?? '';
$fin       = $_POST['heure_fin'] ?? '';
$d         = DateTime::createFromFormat('!Y-m-d', $dateTxt);
$heureOk   = fn($h) => (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $h);

$st = $pdo->prepare('SELECT nom, (SELECT COUNT(*) FROM arrets ar WHERE ar.itineraire_id = i.id) AS nb_arrets FROM itineraires i WHERE id = ?');
$st->execute([$itin]);
$itineraire = $st->fetch();
if (!$itineraire)                                  { $erreur('Choisis un itinéraire.'); }
if (!(int) $itineraire['nb_arrets'])               { $erreur("L'itinéraire « {$itineraire['nom']} » n'a aucun arrêt : ajoute d'abord ses arrêts."); }
if (!$d || $d->format('Y-m-d') !== $dateTxt)       { $erreur('Date invalide.'); }
if (!$heureOk($debut) || !$heureOk($fin))          { $erreur("Indique l'heure de départ et l'heure d'arrivée (format HH:MM)."); }
if ($fin <= $debut)                                { $erreur("L'heure d'arrivée doit être après l'heure de départ."); }
$debut .= ':00';
$fin   .= ':00';

// ===== Modification d'un trajet =====
if ($action === 'modifier') {
    $st = $pdo->prepare('SELECT statut, date_trajet, itineraire_id FROM trajets WHERE id = ?');
    $st->execute([$id]);
    $ancien = $st->fetch();
    if (!$ancien) { flash('err', 'Trajet introuvable.'); retour_liste('gestion_trajets.php'); }
    if (!in_array($ancien['statut'], ['prevu', 'en_cours'], true)) { flash('err', 'Un trajet terminé ou annulé ne peut plus être modifié.'); retour_liste('gestion_trajets.php'); }
    $itin = (int) $ancien['itineraire_id'];                       // l'itinéraire ne change pas
    if ($dateTxt < date('Y-m-d') && $dateTxt !== $ancien['date_trajet']) { $erreur('On ne peut pas déplacer un trajet dans le passé.'); }
    $pb = verifier_trajet($pdo, $itin, $vehicule, $chauffeur, $dateTxt, $debut, $fin, $id);
    if ($pb) { $erreur(implode(' ', $pb)); }
    $pdo->prepare('UPDATE trajets SET vehicule_id = ?, chauffeur_id = ?, date_trajet = ?, heure_debut = ?, heure_fin = ? WHERE id = ?')
        ->execute([$vehicule, $chauffeur, $dateTxt, $debut, $fin, $id]);
    flash('ok', "Trajet « {$itineraire['nom']} » du " . $d->format('d/m/Y') . ' enregistré.');
    retour_liste('gestion_trajets.php');
}

// ===== Nouveau trajet : un seul jour ou plusieurs jours =====
if ($dateTxt < date('Y-m-d')) { $erreur('On ne peut pas planifier un trajet dans le passé.'); }
$dates = [$dateTxt];
if (isset($_POST['repeter'])) {
    $jusq = DateTime::createFromFormat('!Y-m-d', $_POST['jusquau'] ?? '');
    if (!$jusq || $jusq < $d)                 { $erreur('Indique une date de fin de répétition après le premier jour.'); }
    if ($d->diff($jusq)->days > 120)          { $erreur('La répétition est limitée à 4 mois (120 jours).'); }
    if (!$jours)                              { $erreur('Coche au moins un jour de la semaine.'); }
    $dates = [];
    for ($x = clone $d; $x <= $jusq; $x->modify('+1 day')) {
        if (in_array((int) $x->format('w'), $jours, true)) { $dates[] = $x->format('Y-m-d'); }
    }
    if (!$dates) { $erreur('Aucun jour ne correspond aux jours cochés dans cette période.'); }
}

$crees = [];
$ignores = [];
$insert = $pdo->prepare("INSERT INTO trajets (itineraire_id, vehicule_id, chauffeur_id, date_trajet, heure_debut, heure_fin, statut) VALUES (?, ?, ?, ?, ?, ?, 'prevu')");
foreach ($dates as $jour) {
    $pb = verifier_trajet($pdo, $itin, $vehicule, $chauffeur, $jour, $debut, $fin);
    if ($pb) {
        $ignores[] = date('d/m', strtotime($jour)) . ' : ' . $pb[0];
        continue;
    }
    $insert->execute([$itin, $vehicule, $chauffeur, $jour, $debut, $fin]);
    $crees[] = $jour;
}

if (!$crees) {
    $erreur(count($dates) === 1 ? implode(' ', verifier_trajet($pdo, $itin, $vehicule, $chauffeur, $dates[0], $debut, $fin))
                                : 'Aucun trajet créé. ' . implode(' · ', array_slice($ignores, 0, 3)));
}
$n = count($crees);
$message = $n === 1
    ? "Trajet « {$itineraire['nom']} » planifié le " . date('d/m/Y', strtotime($crees[0])) . ' à ' . substr($debut, 0, 5) . '.'
    : "$n trajets « {$itineraire['nom']} » planifiés du " . date('d/m', strtotime($crees[0])) . ' au ' . date('d/m/Y', strtotime(end($crees))) . '.';
if ($ignores) {
    $message .= ' ' . count($ignores) . ' jour' . (count($ignores) > 1 ? 's ignorés' : ' ignoré') . ' : ' . implode(' · ', array_slice($ignores, 0, 3)) . (count($ignores) > 3 ? '…' : '');
}
flash($ignores ? 'err' : 'ok', $message);
header('Location: gestion_trajets.php?date=' . $crees[0]);
exit;
