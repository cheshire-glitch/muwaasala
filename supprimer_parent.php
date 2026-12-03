<?php
// supprimer_parent.php — Supprime un parent et son compte de connexion
// Interdit si le parent a encore au moins un enfant : il faut d'abord retirer ses enfants.
require_once 'commun.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_parents.php'); exit; }

if (!verifier_csrf()) {
    flash('err', 'Session expirée, recharge la page.');
    retour_liste('gestion_parents.php');
}

$id = (int) ($_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT u.id, u.nom, u.prenom FROM parents p JOIN utilisateurs u ON u.id = p.utilisateur_id WHERE p.id = ?');
$st->execute([$id]);
$u = $st->fetch();

if (!$u) {
    flash('err', 'Parent introuvable.');
    retour_liste('gestion_parents.php');
}

// Interdit : on ne supprime pas un parent qui a encore des enfants
$st = $pdo->prepare('SELECT COUNT(*) FROM parent_eleve WHERE parent_id = ?');
$st->execute([$id]);
$nbEnfants = (int) $st->fetchColumn();
if ($nbEnfants > 0) {
    flash('err', 'Suppression impossible : ' . trim($u['prenom'] . ' ' . $u['nom']) . ' a ' . $nbEnfants . ' enfant' . ($nbEnfants > 1 ? 's' : '')
        . '. Retire d\'abord ses enfants (bouton « Affecter un élève » puis « Retirer »), ensuite tu pourras le supprimer.');
    retour_liste('gestion_parents.php');
}

try {
    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM parents WHERE id = ?')->execute([$id]);               // fiche parent
    $pdo->prepare('DELETE FROM utilisateurs WHERE id = ?')->execute([$u['id']]);     // compte de connexion
    $pdo->commit();
    flash('ok', 'Le parent « ' . trim($u['prenom'] . ' ' . $u['nom']) . ' » a été supprimé.');
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    // Ex. : le compte apparaît encore dans d'autres tables (notifications, messages…)
    flash('err', "Suppression impossible : ce parent est lié à d'autres données. Désactive-le plutôt.");
}
retour_liste('gestion_parents.php');
