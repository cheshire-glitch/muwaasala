<?php
// enregistrer_chauffeur.php — Crée un compte chauffeur ou enregistre les modifications d'un chauffeur
require_once 'commun.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_chauffeurs.php'); exit; }

$action = $_POST['action'] ?? '';
$id     = (int) ($_POST['id'] ?? 0);           // id dans la table chauffeurs
$retour = (string) ($_POST['retour'] ?? '');
$motifs = ['Maladie', 'Congé', 'Formation', 'Autre'];

$page_form = $action === 'modifier'
    ? 'modifier_chauffeur.php?id=' . $id . '&retour=' . urlencode($retour)
    : 'ajouter_chauffeur.php';
// En cas d'erreur : message + retour au formulaire avec la saisie (sauf les mots de passe)
$erreur = function (string $message) use ($page_form, $motifs) {
    flash('err', $message);
    $_SESSION['saisie_chauffeur'] = [
        'nom' => $_POST['nom'] ?? '', 'prenom' => $_POST['prenom'] ?? '', 'email' => $_POST['email'] ?? '',
        'telephone' => $_POST['telephone'] ?? '', 'numero_permis' => $_POST['numero_permis'] ?? '',
        'date_expiration_permis' => $_POST['date_expiration_permis'] ?? '',
        'disponible' => isset($_POST['disponible']) ? 1 : 0,
        'motif_indisponibilite' => in_array($_POST['motif'] ?? '', $motifs, true) ? $_POST['motif'] : null,
        'actif' => isset($_POST['actif']) ? 1 : 0,
    ];
    header('Location: ' . $page_form);
    exit;
};

if (!verifier_csrf())                                  { $erreur('Session expirée, recharge la page.'); }
if (!in_array($action, ['ajouter', 'modifier'], true)) { $erreur('Action inconnue.'); }

// ===== Lecture et vérification des champs =====
$nom     = trim($_POST['nom'] ?? '');
$prenom  = trim($_POST['prenom'] ?? '');
$email   = mb_strtolower(trim($_POST['email'] ?? ''));
$tel     = trim($_POST['telephone'] ?? '');
$permis  = mb_strtoupper(trim($_POST['numero_permis'] ?? ''));
$expTxt  = $_POST['date_expiration_permis'] ?? '';
$mdp     = (string) ($_POST['mot_de_passe'] ?? '');
$mdp2    = (string) ($_POST['mot_de_passe2'] ?? '');
$dispo   = isset($_POST['disponible']) ? 1 : 0;
$motif   = $dispo ? null : (in_array($_POST['motif'] ?? '', $motifs, true) ? $_POST['motif'] : 'Autre');
$actif   = isset($_POST['actif']) ? 1 : 0;
$exp     = DateTime::createFromFormat('!Y-m-d', $expTxt);

if ($nom === '' || $prenom === '')                     { $erreur('Le nom et le prénom sont obligatoires.'); }
if (mb_strlen($nom) > 100 || mb_strlen($prenom) > 100) { $erreur('Le nom ou le prénom est trop long (100 caractères maximum).'); }
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) { $erreur('Adresse e-mail invalide.'); }
if (!preg_match('/^\+?[0-9 .\-]{6,30}$/', $tel))      { $erreur('Numéro de téléphone invalide (chiffres, espaces et + uniquement).'); }
if ($permis === '' || mb_strlen($permis) > 50)         { $erreur('Le numéro de permis est obligatoire (50 caractères maximum).'); }
if (!$exp || $exp->format('Y-m-d') !== $expTxt)        { $erreur("Date d'expiration du permis invalide."); }
if ($action === 'ajouter' && $exp < new DateTime('today')) {
    $erreur('Le permis est déjà expiré : on ne peut pas créer un chauffeur avec un permis expiré.');
}

// Mot de passe : obligatoire à la création, facultatif à la modification
$changerMdp = $action === 'ajouter' || $mdp !== '' || $mdp2 !== '';
if ($changerMdp) {
    if (strlen($mdp) < 8) { $erreur('Le mot de passe doit contenir au moins 8 caractères.'); }
    if ($mdp !== $mdp2)   { $erreur('Les deux mots de passe ne sont pas identiques.'); }
}

// Chauffeur à modifier : on récupère son compte utilisateur
$idUtil = 0;
if ($action === 'modifier') {
    $st = $pdo->prepare('SELECT utilisateur_id FROM chauffeurs WHERE id = ?');
    $st->execute([$id]);
    $idUtil = (int) $st->fetchColumn();
    if (!$idUtil) { flash('err', 'Chauffeur introuvable.'); retour_liste('gestion_chauffeurs.php'); }
}

// E-mail et numéro de permis uniques
$st = $pdo->prepare('SELECT COUNT(*) FROM utilisateurs WHERE email = ? AND id <> ?');
$st->execute([$email, $idUtil]);
if ($st->fetchColumn()) { $erreur('Cette adresse e-mail est déjà utilisée par un autre compte.'); }
$st = $pdo->prepare('SELECT COUNT(*) FROM chauffeurs WHERE numero_permis = ? AND id <> ?');
$st->execute([$permis, $id]);
if ($st->fetchColumn()) { $erreur('Ce numéro de permis est déjà enregistré pour un autre chauffeur.'); }

// ===== Enregistrement (tout ou rien) =====
try {
    $pdo->beginTransaction();
    if ($action === 'ajouter') {
        $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, role, actif) VALUES (?, ?, ?, ?, ?, 'chauffeur', ?)")
            ->execute([$nom, $prenom, $email, $tel, password_hash($mdp, PASSWORD_DEFAULT), $actif]);
        $idUtil = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO chauffeurs (utilisateur_id, numero_permis, date_expiration_permis, disponible, motif_indisponibilite) VALUES (?, ?, ?, ?, ?)')
            ->execute([$idUtil, $permis, $exp->format('Y-m-d'), $dispo, $motif]);
    } else {
        $pdo->prepare('UPDATE utilisateurs SET nom = ?, prenom = ?, email = ?, telephone = ?, actif = ? WHERE id = ?')
            ->execute([$nom, $prenom, $email, $tel, $actif, $idUtil]);
        if ($changerMdp) {
            $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?')
                ->execute([password_hash($mdp, PASSWORD_DEFAULT), $idUtil]);
        }
        $pdo->prepare('UPDATE chauffeurs SET numero_permis = ?, date_expiration_permis = ?, disponible = ?, motif_indisponibilite = ? WHERE id = ?')
            ->execute([$permis, $exp->format('Y-m-d'), $dispo, $motif, $id]);
    }
    $pdo->commit();
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log(basename(__FILE__) . ' : ' . $ex->getMessage());
    $erreur("Erreur lors de l'enregistrement : rien n'a été modifié. Vérifie les informations saisies et réessaie.");
}

$message = $action === 'ajouter'
    ? "Compte chauffeur de « $prenom $nom » créé."
    : "Modifications de « $prenom $nom » enregistrées.";
if ($exp < new DateTime('today')) {
    $message .= ' Attention : son permis est expiré, il ne pourra pas être choisi pour un trajet.';
}
flash($exp < new DateTime('today') ? 'err' : 'ok', $message);
retour_liste('gestion_chauffeurs.php');
