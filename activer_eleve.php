<?php
// activer_eleve.php — Active (valide) un élève inactif avec son matricule, ou désactive un élève actif.
// Activation : le matricule saisi est vérifié (format + unicité) ; s'il est vide et que l'élève n'en a pas, il est généré.
require_once 'commun.php';
require_once 'matricule_outils.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_eleve.php'); exit; }

if (!verifier_csrf()) {
    flash('err', 'Session expirée, recharge la page.');
    retour_liste();
}

$id = (int) ($_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT nom, prenom, actif, matricule FROM eleves WHERE id = ?');
$st->execute([$id]);
$e = $st->fetch();

if (!$e) {
    flash('err', 'Élève introuvable.');
    retour_liste();
}

try {
    if ((int) $e['actif'] === 1) {
        // Désactivation : le matricule ne change pas
        $pdo->prepare('UPDATE eleves SET actif = 0 WHERE id = ?')->execute([$id]);
        flash('ok', $e['prenom'] . ' ' . $e['nom'] . ' est maintenant désactivé.');
    } else {
        // Activation : matricule saisi, sinon celui déjà enregistré, sinon un nouveau généré
        $saisi = normaliser_matricule((string) ($_POST['matricule'] ?? ''));
        if ($saisi === '') { $saisi = (string) ($e['matricule'] ?? ''); }
        if ($msg = verifier_matricule($pdo, $saisi, $id)) { flash('err', $msg); retour_liste(); }
        if ($saisi === '') { $saisi = generer_matricule($pdo); }
        $pdo->prepare('UPDATE eleves SET actif = 1, matricule = ? WHERE id = ?')->execute([$saisi, $id]);
        flash('ok', $e['prenom'] . ' ' . $e['nom'] . ' est maintenant actif (matricule ' . $saisi . ').');
    }
} catch (Throwable $ex) {
    flash('err', est_doublon($ex)
        ? 'Ce matricule est déjà utilisé par un autre élève. Choisis-en un autre.'
        : "Impossible de modifier l'élève : " . $ex->getMessage());
}
retour_liste();
