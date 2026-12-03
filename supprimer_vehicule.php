<?php
// supprimer_vehicule.php — Supprime un véhicule
// Interdit s'il a des trajets à venir, ou s'il est le bus habituel d'un itinéraire.
require_once 'commun.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_vehicules.php'); exit; }
if (!verifier_csrf()) {
    flash('err', 'Session expirée, recharge la page.');
    retour_liste('gestion_vehicules.php');
}

$id = (int) ($_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT immatriculation FROM vehicules WHERE id = ?');
$st->execute([$id]);
$immat = $st->fetchColumn();
if ($immat === false) {
    flash('err', 'Véhicule introuvable.');
    retour_liste('gestion_vehicules.php');
}

$st = $pdo->prepare("SELECT COUNT(*) FROM trajets WHERE vehicule_id = ? AND date_trajet >= CURRENT_DATE AND statut IN ('prevu', 'en_cours')");
$st->execute([$id]);
$n = (int) $st->fetchColumn();
if ($n > 0) {
    flash('err', "Suppression impossible : le véhicule « $immat » a $n trajet" . ($n > 1 ? 's' : '') . ' à venir. Choisis d\'abord un autre bus pour ces trajets dans la page Trajets.');
    retour_liste('gestion_vehicules.php');
}
$st = $pdo->prepare('SELECT nom FROM itineraires WHERE vehicule_id = ?');
$st->execute([$id]);
$lignes = $st->fetchAll(PDO::FETCH_COLUMN);
if ($lignes) {
    flash('err', "Suppression impossible : « $immat » est le bus habituel de : " . implode(', ', $lignes) . '. Change d\'abord le bus habituel dans la page Itinéraires.');
    retour_liste('gestion_vehicules.php');
}

try {
    $pdo->prepare('DELETE FROM vehicules WHERE id = ?')->execute([$id]);
    flash('ok', "Le véhicule « $immat » a été supprimé.");
} catch (PDOException $ex) {
    flash('err', "Suppression impossible : « $immat » apparaît dans l'historique des trajets. Mets-le plutôt « Hors service ».");
}
retour_liste('gestion_vehicules.php');
