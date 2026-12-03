<?php
// supprimer_eleve.php — Supprime définitivement un élève
require_once 'commun_eleve.php';
require_once 'photo_eleve.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_eleve.php'); exit; }

if (!verifier_csrf()) {
    flash('err', 'Session expirée, recharge la page.');
    retour_liste();
}

$id = (int) ($_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT nom, prenom, photo FROM eleves WHERE id = ?');
$st->execute([$id]);
$e = $st->fetch();

if (!$e) {
    flash('err', 'Élève introuvable.');
    retour_liste();
}

// On garde l'historique de l'appel : un élève déjà pointé par un chauffeur n'est pas supprimé
$st = $pdo->prepare('SELECT COUNT(*) FROM presences WHERE eleve_id = ?');
$st->execute([$id]);
if ((int) $st->fetchColumn() > 0) {
    flash('err', "Suppression impossible : l'élève apparaît déjà dans l'appel des trajets. Désactive-le plutôt.");
    retour_liste();
}

try {
    $pdo->beginTransaction();
    // On supprime d'abord ce qui dépend de l'élève, puis l'élève
    $pdo->prepare('DELETE FROM affectations_eleves WHERE eleve_id = ?')->execute([$id]);
    if ($aParents) { $pdo->prepare('DELETE FROM parent_eleve WHERE eleve_id = ?')->execute([$id]); }
    $pdo->prepare('DELETE FROM eleves WHERE id = ?')->execute([$id]);
    $pdo->commit();
    supprimer_fichier_photo($e['photo']);
    flash('ok', 'Élève « ' . $e['prenom'] . ' ' . $e['nom'] . ' » supprimé.');
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    // Ex. : l'élève apparaît dans d'autres tables (présences, etc.)
    flash('err', "Suppression impossible : l'élève est lié à d'autres données. Désactive-le plutôt.");
}
retour_liste();
