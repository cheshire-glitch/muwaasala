<?php
// supprimer_itineraire.php — Supprime un itinéraire et ses arrêts
// Interdit s'il a encore des élèves affectés ou des trajets.
require_once 'commun.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_itineraires.php'); exit; }
$fin = function () { header('Location: gestion_itineraires.php'); exit; };
if (!verifier_csrf()) { flash('err', 'Session expirée, recharge la page.'); $fin(); }

$id = (int) ($_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT nom FROM itineraires WHERE id = ?');
$st->execute([$id]);
$nom = $st->fetchColumn();
if ($nom === false) { flash('err', 'Itinéraire introuvable.'); $fin(); }

$st = $pdo->prepare('SELECT COUNT(*) FROM affectations_eleves WHERE itineraire_id = ?');
$st->execute([$id]);
$nbE = (int) $st->fetchColumn();
if ($nbE > 0) {
    flash('err', "Suppression impossible : « $nom » a $nbE élève" . ($nbE > 1 ? 's' : '') . ' affecté' . ($nbE > 1 ? 's' : '') . '. Affecte-les d\'abord à un autre itinéraire dans la page Élèves.');
    $fin();
}
$st = $pdo->prepare('SELECT COUNT(*) FROM trajets WHERE itineraire_id = ?');
$st->execute([$id]);
$nbT = (int) $st->fetchColumn();
if ($nbT > 0) {
    flash('err', "Suppression impossible : « $nom » a $nbT trajet" . ($nbT > 1 ? 's' : '') . ' enregistré' . ($nbT > 1 ? 's' : '') . ' (prévus ou dans l\'historique). Supprime d\'abord les trajets prévus dans la page Trajets.');
    $fin();
}

try {
    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM arrets WHERE itineraire_id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM itineraires WHERE id = ?')->execute([$id]);
    $pdo->commit();
    flash('ok', "L'itinéraire « $nom » et ses arrêts ont été supprimés.");
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    flash('err', "Suppression impossible : « $nom » est lié à d'autres données.");
}
$fin();
