<?php
// activer_parent.php — Active un compte parent désactivé, ou désactive un compte actif
require_once 'commun.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_parents.php'); exit; }

if (!verifier_csrf()) {
    flash('err', 'Session expirée, recharge la page.');
    retour_liste('gestion_parents.php');
}

$id = (int) ($_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT u.id, u.nom, u.prenom, u.actif FROM parents p JOIN utilisateurs u ON u.id = p.utilisateur_id WHERE p.id = ?');
$st->execute([$id]);
$u = $st->fetch();

if (!$u) {
    flash('err', 'Parent introuvable.');
} else {
    $nouveau = (int) $u['actif'] === 1 ? 0 : 1;
    $pdo->prepare('UPDATE utilisateurs SET actif = ? WHERE id = ?')->execute([$nouveau, $u['id']]);
    $nom = trim($u['prenom'] . ' ' . $u['nom']);
    flash('ok', $nouveau
        ? "Compte de « $nom » activé : le parent peut se connecter."
        : "Compte de « $nom » désactivé : le parent ne peut plus se connecter.");
}
retour_liste('gestion_parents.php');
