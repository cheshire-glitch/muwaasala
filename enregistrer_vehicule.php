<?php
// enregistrer_vehicule.php — Enregistre un nouveau véhicule ou les modifications d'un véhicule
require_once 'commun.php';
require_once 'vehicule_commun.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_vehicules.php'); exit; }

$action = $_POST['action'] ?? '';
$id     = (int) ($_POST['id'] ?? 0);
$retour = (string) ($_POST['retour'] ?? '');
$page_form = $action === 'modifier'
    ? 'modifier_vehicule.php?id=' . $id . '&retour=' . urlencode($retour)
    : 'ajouter_vehicule.php';
$erreur = function (string $message) use ($page_form) {
    flash('err', $message);
    $_SESSION['saisie_vehicule'] = [
        'immatriculation' => $_POST['immatriculation'] ?? '', 'marque' => $_POST['marque'] ?? '',
        'capacite' => $_POST['capacite'] ?? '', 'etat' => $_POST['etat'] ?? 'disponible',
    ];
    header('Location: ' . $page_form);
    exit;
};

if (!verifier_csrf())                                  { $erreur('Session expirée, recharge la page.'); }
if (!in_array($action, ['ajouter', 'modifier'], true)) { $erreur('Action inconnue.'); }

$immat    = mb_strtoupper(trim(preg_replace('/\s+/', ' ', $_POST['immatriculation'] ?? '')));
$marque   = trim($_POST['marque'] ?? '');
$capTxt   = trim($_POST['capacite'] ?? '');
$capacite = (int) $capTxt;
$etat     = $_POST['etat'] ?? '';

if ($immat === '' || mb_strlen($immat) > 30)                  { $erreur("L'immatriculation est obligatoire (30 caractères maximum)."); }
if (mb_strlen($marque) > 50)                                  { $erreur('La marque est trop longue (50 caractères maximum).'); }
if (!ctype_digit($capTxt) || $capacite < 1 || $capacite > 100) { $erreur('La capacité doit être un nombre entre 1 et 100.'); }
if (!isset(ETATS_VEHICULE[$etat]))                            { $erreur("Choisis l'état du véhicule."); }

if ($action === 'modifier') {
    $st = $pdo->prepare('SELECT COUNT(*) FROM vehicules WHERE id = ?');
    $st->execute([$id]);
    if (!$st->fetchColumn()) { flash('err', 'Véhicule introuvable.'); retour_liste('gestion_vehicules.php'); }
    // La capacité ne peut pas être plus petite que le nombre d'élèves des itinéraires où ce bus est prévu
    $st = $pdo->prepare("SELECT i.nom, (SELECT COUNT(*) FROM affectations_eleves a JOIN eleves e ON e.id = a.eleve_id
                                         WHERE a.itineraire_id = i.id AND e.actif = 1) AS nb
                         FROM trajets t JOIN itineraires i ON i.id = t.itineraire_id
                         WHERE t.vehicule_id = ? AND t.date_trajet >= CURRENT_DATE AND t.statut = 'prevu'");
    $st->execute([$id]);
    foreach ($st->fetchAll() as $r) {
        if ((int) $r['nb'] > $capacite) {
            $erreur("Capacité trop petite : ce bus est prévu sur « {$r['nom']} », qui compte {$r['nb']} élèves.");
        }
    }
}
$st = $pdo->prepare('SELECT COUNT(*) FROM vehicules WHERE immatriculation = ? AND id <> ?');
$st->execute([$immat, $id]);
if ($st->fetchColumn()) { $erreur('Cette immatriculation est déjà enregistrée pour un autre véhicule.'); }

try {
    if ($action === 'ajouter') {
        $pdo->prepare('INSERT INTO vehicules (immatriculation, marque, capacite, etat) VALUES (?, ?, ?, ?)')
            ->execute([$immat, $marque !== '' ? $marque : null, $capacite, $etat]);
    } else {
        $pdo->prepare('UPDATE vehicules SET immatriculation = ?, marque = ?, capacite = ?, etat = ? WHERE id = ?')
            ->execute([$immat, $marque !== '' ? $marque : null, $capacite, $etat, $id]);
    }
} catch (PDOException $ex) {
    error_log(basename(__FILE__) . ' : ' . $ex->getMessage());
    $erreur("Erreur lors de l'enregistrement : rien n'a été modifié. Vérifie les informations saisies et réessaie.");
}

flash('ok', $action === 'ajouter' ? "Véhicule « $immat » ajouté." : "Modifications du véhicule « $immat » enregistrées.");
retour_liste('gestion_vehicules.php');
