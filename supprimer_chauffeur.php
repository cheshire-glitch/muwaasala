<?php
// supprimer_chauffeur.php — Supprime un chauffeur et son compte de connexion
// Interdit s'il a encore des trajets à venir : il faut d'abord les confier à un autre chauffeur.
require_once 'commun.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_chauffeurs.php'); exit; }

if (!verifier_csrf()) {
    flash('err', 'Session expirée, recharge la page.');
    retour_liste('gestion_chauffeurs.php');
}

$id = (int) ($_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT u.id, u.nom, u.prenom FROM chauffeurs c JOIN utilisateurs u ON u.id = c.utilisateur_id WHERE c.id = ?');
$st->execute([$id]);
$u = $st->fetch();
if (!$u) {
    flash('err', 'Chauffeur introuvable.');
    retour_liste('gestion_chauffeurs.php');
}
$nom = trim($u['prenom'] . ' ' . $u['nom']);

// Interdit : trajets prévus ou en cours
$st = $pdo->prepare("SELECT COUNT(*) FROM trajets WHERE chauffeur_id = ? AND date_trajet >= CURRENT_DATE AND statut IN ('prevu', 'en_cours')");
$st->execute([$id]);
$n = (int) $st->fetchColumn();
if ($n > 0) {
    flash('err', "Suppression impossible : $nom a $n trajet" . ($n > 1 ? 's' : '') . ' à venir. Confie-les d\'abord à un autre chauffeur dans la page Trajets.');
    retour_liste('gestion_chauffeurs.php');
}

// Interdit : titulaire d'un itinéraire
$st = $pdo->prepare('SELECT nom FROM itineraires WHERE chauffeur_id = ?');
$st->execute([$id]);
$lignes = $st->fetchAll(PDO::FETCH_COLUMN);
if ($lignes) {
    flash('err', "Suppression impossible : $nom est le chauffeur titulaire de : " . implode(', ', $lignes) . '. Change d\'abord le titulaire dans la page Itinéraires.');
    retour_liste('gestion_chauffeurs.php');
}

try {
    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM chauffeurs WHERE id = ?')->execute([$id]);            // fiche chauffeur
    $pdo->prepare('DELETE FROM utilisateurs WHERE id = ?')->execute([$u['id']]);     // compte de connexion
    $pdo->commit();
    flash('ok', "Le chauffeur « $nom » a été supprimé.");
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    // Ex. : il apparaît dans l'historique des trajets passés : on garde la trace
    flash('err', "Suppression impossible : $nom apparaît dans l'historique des trajets. Désactive plutôt son compte.");
}
retour_liste('gestion_chauffeurs.php');
