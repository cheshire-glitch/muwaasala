<?php
// activer_chauffeur.php — Active ou désactive le compte de connexion d'un chauffeur
require_once 'commun.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_chauffeurs.php'); exit; }

if (!verifier_csrf()) {
    flash('err', 'Session expirée, recharge la page.');
    retour_liste('gestion_chauffeurs.php');
}

$id = (int) ($_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT u.id, u.nom, u.prenom, u.actif FROM chauffeurs c JOIN utilisateurs u ON u.id = c.utilisateur_id WHERE c.id = ?');
$st->execute([$id]);
$u = $st->fetch();

if (!$u) {
    flash('err', 'Chauffeur introuvable.');
} else {
    $nouveau = (int) $u['actif'] === 1 ? 0 : 1;
    $pdo->prepare('UPDATE utilisateurs SET actif = ? WHERE id = ?')->execute([$nouveau, $u['id']]);
    $nom = trim($u['prenom'] . ' ' . $u['nom']);
    flash('ok', $nouveau
        ? "Compte de « $nom » activé : le chauffeur peut se connecter."
        : "Compte de « $nom » désactivé : le chauffeur ne peut plus se connecter.");
}
retour_liste('gestion_chauffeurs.php');
