<?php
// disponibilite_chauffeur.php — Déclare un chauffeur indisponible (malade, congé…) ou de nouveau disponible
require_once 'commun.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_chauffeurs.php'); exit; }

if (!verifier_csrf()) {
    flash('err', 'Session expirée, recharge la page.');
    retour_liste('gestion_chauffeurs.php');
}

$id    = (int) ($_POST['id'] ?? 0);
$dispo = ($_POST['disponible'] ?? '') === '1' ? 1 : 0;
$motif = in_array($_POST['motif'] ?? '', ['Maladie', 'Congé', 'Formation', 'Autre'], true) ? $_POST['motif'] : 'Autre';

$st = $pdo->prepare('SELECT u.nom, u.prenom FROM chauffeurs c JOIN utilisateurs u ON u.id = c.utilisateur_id WHERE c.id = ?');
$st->execute([$id]);
$u = $st->fetch();
if (!$u) {
    flash('err', 'Chauffeur introuvable.');
    retour_liste('gestion_chauffeurs.php');
}
$nom = trim($u['prenom'] . ' ' . $u['nom']);

$pdo->prepare('UPDATE chauffeurs SET disponible = ?, motif_indisponibilite = ? WHERE id = ?')
    ->execute([$dispo, $dispo ? null : $motif, $id]);

if ($dispo) {
    flash('ok', "$nom est de nouveau disponible.");
} else {
    // Trajets à venir qu'il faudra confier à un autre chauffeur
    $st = $pdo->prepare("SELECT COUNT(*) FROM trajets WHERE chauffeur_id = ? AND date_trajet >= CURRENT_DATE AND statut = 'prevu'");
    $st->execute([$id]);
    $n = (int) $st->fetchColumn();
    flash('ok', "$nom est déclaré indisponible (" . mb_strtolower($motif) . ').'
        . ($n ? " $n trajet" . ($n > 1 ? 's' : '') . ' à venir doi' . ($n > 1 ? 'vent' : 't') . ' être confié' . ($n > 1 ? 's' : '') . ' à un autre chauffeur.' : ''));
}
retour_liste('gestion_chauffeurs.php');
