<?php
// etat_vehicule.php — Change l'état d'un véhicule (disponible, en service, en maintenance, hors service)
require_once 'commun.php';
require_once 'vehicule_commun.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_vehicules.php'); exit; }
if (!verifier_csrf()) {
    flash('err', 'Session expirée, recharge la page.');
    retour_liste('gestion_vehicules.php');
}

$id   = (int) ($_POST['id'] ?? 0);
$etat = $_POST['etat'] ?? '';
$st = $pdo->prepare('SELECT immatriculation FROM vehicules WHERE id = ?');
$st->execute([$id]);
$immat = $st->fetchColumn();

if ($immat === false) {
    flash('err', 'Véhicule introuvable.');
} elseif (!isset(ETATS_VEHICULE[$etat])) {
    flash('err', 'État inconnu.');
} else {
    $pdo->prepare('UPDATE vehicules SET etat = ? WHERE id = ?')->execute([$etat, $id]);
    $message = "Le véhicule « $immat » est maintenant : " . mb_strtolower(ETATS_VEHICULE[$etat][0]) . '.';
    if (in_array($etat, ETATS_BLOQUANTS, true)) {
        $st = $pdo->prepare("SELECT COUNT(*) FROM trajets WHERE vehicule_id = ? AND date_trajet >= CURRENT_DATE AND statut = 'prevu'");
        $st->execute([$id]);
        $n = (int) $st->fetchColumn();
        if ($n) { $message .= " $n trajet" . ($n > 1 ? 's' : '') . ' à venir doi' . ($n > 1 ? 'vent' : 't') . ' recevoir un autre bus.'; }
    }
    flash('ok', $message);
}
retour_liste('gestion_vehicules.php');
