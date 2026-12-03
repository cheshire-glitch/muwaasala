<?php
// supprimer_trajet.php — Supprime un trajet prévu ou annulé
// (un trajet en cours ou terminé est gardé pour l'historique)
require_once 'commun.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_trajets.php'); exit; }
if (!verifier_csrf()) {
    flash('err', 'Session expirée, recharge la page.');
    retour_liste('gestion_trajets.php');
}

$id = (int) ($_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT t.statut, t.heure_debut, i.nom FROM trajets t JOIN itineraires i ON i.id = t.itineraire_id WHERE t.id = ?');
$st->execute([$id]);
$t = $st->fetch();

if (!$t) {
    flash('err', 'Trajet introuvable.');
} elseif (!in_array($t['statut'], ['prevu', 'annule'], true)) {
    flash('err', 'Un trajet en cours ou terminé ne peut pas être supprimé : il est gardé dans l\'historique.');
} else {
    try {
        $pdo->prepare('DELETE FROM trajets WHERE id = ?')->execute([$id]);
        flash('ok', "Trajet « {$t['nom']} » de " . substr($t['heure_debut'], 0, 5) . ' supprimé.');
    } catch (PDOException $ex) {
        flash('err', 'Suppression impossible : ce trajet est lié à d\'autres données (incidents, présences…). Annule-le plutôt.');
    }
}
retour_liste('gestion_trajets.php');
