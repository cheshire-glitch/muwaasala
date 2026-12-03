<?php
// statut_trajet.php — Démarrer, terminer, annuler ou rétablir un trajet
require_once 'commun.php';
require_once 'trajet_commun.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_trajets.php'); exit; }
if (!verifier_csrf()) {
    flash('err', 'Session expirée, recharge la page.');
    retour_liste('gestion_trajets.php');
}

$id     = (int) ($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';
$st = $pdo->prepare('SELECT t.*, i.nom AS itineraire FROM trajets t JOIN itineraires i ON i.id = t.itineraire_id WHERE t.id = ?');
$st->execute([$id]);
$t = $st->fetch();
if (!$t) {
    flash('err', 'Trajet introuvable.');
    retour_liste('gestion_trajets.php');
}
$nom = "« {$t['itineraire']} » de " . substr($t['heure_debut'], 0, 5);

// Passages autorisés d'un statut à l'autre
$regles = [
    'demarrer' => ['prevu',    'en_cours'],
    'terminer' => ['en_cours', 'termine'],
    'annuler'  => ['prevu',    'annule'],
    'retablir' => ['annule',   'prevu'],
];
if (!isset($regles[$action]) || $t['statut'] !== $regles[$action][0]) {
    flash('err', "Action impossible pour un trajet « " . mb_strtolower(STATUTS_TRAJET[$t['statut']][0] ?? $t['statut']) . ' ».');
    retour_liste('gestion_trajets.php');
}
$nouveau = $regles[$action][1];

if ($action === 'demarrer') {
    if ($t['date_trajet'] > date('Y-m-d')) {
        flash('err', 'On ne peut pas démarrer un trajet prévu pour un autre jour.');
        retour_liste('gestion_trajets.php');
    }
    $pb = verifier_trajet($pdo, (int) $t['itineraire_id'], (int) $t['vehicule_id'], (int) $t['chauffeur_id'], $t['date_trajet'], $t['heure_debut'], $t['heure_fin'], $id);
    if ($pb) {
        flash('err', 'Impossible de démarrer : ' . implode(' ', $pb) . ' Remplace d\'abord le chauffeur ou le bus.');
        retour_liste('gestion_trajets.php');
    }
}
if ($action === 'retablir') {
    if ($t['date_trajet'] < date('Y-m-d')) {
        flash('err', 'On ne peut pas rétablir un trajet d\'un jour passé.');
        retour_liste('gestion_trajets.php');
    }
    $pb = verifier_trajet($pdo, (int) $t['itineraire_id'], (int) $t['vehicule_id'], (int) $t['chauffeur_id'], $t['date_trajet'], $t['heure_debut'], $t['heure_fin'], $id);
    if ($pb) {
        flash('err', 'Impossible de rétablir : ' . implode(' ', $pb));
        retour_liste('gestion_trajets.php');
    }
}

$pdo->beginTransaction();
$pdo->prepare('UPDATE trajets SET statut = ? WHERE id = ?')->execute([$nouveau, $id]);
// Le bus passe « en service » pendant le trajet, puis redevient « disponible »
if ($action === 'demarrer') {
    $pdo->prepare("UPDATE vehicules SET etat = 'en_service' WHERE id = ? AND etat = 'disponible'")->execute([$t['vehicule_id']]);
}
if ($action === 'terminer') {
    $pdo->prepare("UPDATE vehicules SET etat = 'disponible' WHERE id = ? AND etat = 'en_service'
                   AND NOT EXISTS (SELECT 1 FROM trajets WHERE vehicule_id = ? AND statut = 'en_cours')")->execute([$t['vehicule_id'], $t['vehicule_id']]);
}
$pdo->commit();

$textes = ['demarrer' => 'démarré', 'terminer' => 'terminé', 'annuler' => 'annulé', 'retablir' => 'rétabli'];
flash('ok', "Trajet $nom " . $textes[$action] . '.');
retour_liste('gestion_trajets.php');
