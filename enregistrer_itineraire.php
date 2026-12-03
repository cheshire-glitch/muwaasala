<?php
// enregistrer_itineraire.php — Enregistre un nouvel itinéraire ou les modifications d'un itinéraire
require_once 'commun.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_itineraires.php'); exit; }

$action = $_POST['action'] ?? '';
$id     = (int) ($_POST['id'] ?? 0);
$page_form = $action === 'modifier' ? 'modifier_itineraire.php?id=' . $id : 'ajouter_itineraire.php';
$erreur = function (string $message) use ($page_form) {
    flash('err', $message);
    $_SESSION['saisie_itineraire'] = [
        'nom' => $_POST['nom'] ?? '', 'description' => $_POST['description'] ?? '',
        'chauffeur_id' => (int) ($_POST['chauffeur_id'] ?? 0), 'vehicule_id' => (int) ($_POST['vehicule_id'] ?? 0),
    ];
    header('Location: ' . $page_form);
    exit;
};

if (!verifier_csrf())                                  { $erreur('Session expirée, recharge la page.'); }
if (!in_array($action, ['ajouter', 'modifier'], true)) { $erreur('Action inconnue.'); }

$nom       = trim(preg_replace('/\s+/', ' ', $_POST['nom'] ?? ''));
$desc      = trim($_POST['description'] ?? '');
$chauffeur = (int) ($_POST['chauffeur_id'] ?? 0);
$vehicule  = (int) ($_POST['vehicule_id'] ?? 0);

if ($nom === '' || mb_strlen($nom) > 100) { $erreur('Le nom est obligatoire (100 caractères maximum).'); }
if (mb_strlen($desc) > 1000)              { $erreur('La description est trop longue (1000 caractères maximum).'); }
if ($chauffeur > 0) {
    $st = $pdo->prepare('SELECT COUNT(*) FROM chauffeurs WHERE id = ?');
    $st->execute([$chauffeur]);
    if (!$st->fetchColumn()) { $erreur('Chauffeur introuvable.'); }
}
if ($vehicule > 0) {
    $st = $pdo->prepare('SELECT COUNT(*) FROM vehicules WHERE id = ?');
    $st->execute([$vehicule]);
    if (!$st->fetchColumn()) { $erreur('Véhicule introuvable.'); }
}
if ($action === 'modifier') {
    $st = $pdo->prepare('SELECT COUNT(*) FROM itineraires WHERE id = ?');
    $st->execute([$id]);
    if (!$st->fetchColumn()) { flash('err', 'Itinéraire introuvable.'); header('Location: gestion_itineraires.php'); exit; }
}
$st = $pdo->prepare('SELECT COUNT(*) FROM itineraires WHERE nom = ? AND id <> ?');
$st->execute([$nom, $id]);
if ($st->fetchColumn()) { $erreur('Un autre itinéraire porte déjà ce nom.'); }

$val = fn(int $x) => $x > 0 ? $x : null;
try {
    if ($action === 'ajouter') {
        $pdo->prepare('INSERT INTO itineraires (nom, description, chauffeur_id, vehicule_id) VALUES (?, ?, ?, ?)')
            ->execute([$nom, $desc !== '' ? $desc : null, $val($chauffeur), $val($vehicule)]);
        $id = (int) $pdo->lastInsertId();
        flash('ok', "Itinéraire « $nom » créé. Ajoute maintenant ses arrêts, dans l'ordre.");
        header('Location: arrets_itineraire.php?id=' . $id);
        exit;
    }
    $pdo->prepare('UPDATE itineraires SET nom = ?, description = ?, chauffeur_id = ?, vehicule_id = ? WHERE id = ?')
        ->execute([$nom, $desc !== '' ? $desc : null, $val($chauffeur), $val($vehicule), $id]);
} catch (PDOException $ex) {
    error_log(basename(__FILE__) . ' : ' . $ex->getMessage());
    $erreur("Erreur lors de l'enregistrement : rien n'a été modifié. Vérifie les informations saisies et réessaie.");
}
flash('ok', "Modifications de l'itinéraire « $nom » enregistrées.");
header('Location: gestion_itineraires.php');
exit;
