<?php
// enregistrer_parent.php — Crée un compte parent ou enregistre les modifications d'un parent
require_once 'commun.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_parents.php'); exit; }

$action = $_POST['action'] ?? '';
$id     = (int) ($_POST['id'] ?? 0);         // id dans la table parents
$retour = (string) ($_POST['retour'] ?? '');

$page_form = $action === 'modifier'
    ? 'modifier_parent.php?id=' . $id . '&retour=' . urlencode($retour)
    : 'ajouter_parent.php';
// En cas d'erreur : message + retour au formulaire avec la saisie (sauf les mots de passe)
$erreur = function (string $message) use ($page_form) {
    flash('err', $message);
    $_SESSION['saisie_parent'] = [
        'nom' => $_POST['nom'] ?? '', 'prenom' => $_POST['prenom'] ?? '', 'email' => $_POST['email'] ?? '',
        'telephone' => $_POST['telephone'] ?? '', 'adresse' => $_POST['adresse'] ?? '',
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
$adresse = trim($_POST['adresse'] ?? '');
$mdp     = (string) ($_POST['mot_de_passe'] ?? '');
$mdp2    = (string) ($_POST['mot_de_passe2'] ?? '');
$actif   = isset($_POST['actif']) ? 1 : 0;

if ($nom === '' || $prenom === '')                     { $erreur('Le nom et le prénom sont obligatoires.'); }
if (mb_strlen($nom) > 100 || mb_strlen($prenom) > 100) { $erreur('Le nom ou le prénom est trop long (100 caractères maximum).'); }
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) { $erreur('Adresse e-mail invalide.'); }
if (!preg_match('/^\+?[0-9 .\-]{6,30}$/', $tel))      { $erreur('Numéro de téléphone invalide (chiffres, espaces et + uniquement).'); }
if (mb_strlen($adresse) > 255)                         { $erreur("L'adresse est trop longue (255 caractères maximum)."); }

// Mot de passe : obligatoire à la création, facultatif à la modification
$changerMdp = $action === 'ajouter' || $mdp !== '' || $mdp2 !== '';
if ($changerMdp) {
    if (strlen($mdp) < 8)  { $erreur('Le mot de passe doit contenir au moins 8 caractères.'); }
    if ($mdp !== $mdp2)    { $erreur('Les deux mots de passe ne sont pas identiques.'); }
}

// Parent à modifier : on récupère son compte utilisateur
$idUtil = 0;
if ($action === 'modifier') {
    $st = $pdo->prepare('SELECT utilisateur_id FROM parents WHERE id = ?');
    $st->execute([$id]);
    $idUtil = (int) $st->fetchColumn();
    if (!$idUtil) { flash('err', 'Parent introuvable.'); retour_liste('gestion_parents.php'); }
}

// L'e-mail doit être unique (sauf pour le parent lui-même)
$st = $pdo->prepare('SELECT COUNT(*) FROM utilisateurs WHERE email = ? AND id <> ?');
$st->execute([$email, $idUtil]);
if ($st->fetchColumn()) { $erreur('Cette adresse e-mail est déjà utilisée par un autre compte.'); }

// ===== Enregistrement (tout ou rien) =====
try {
    $pdo->beginTransaction();
    if ($action === 'ajouter') {
        $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, role, actif) VALUES (?, ?, ?, ?, ?, 'parent', ?)")
            ->execute([$nom, $prenom, $email, $tel, password_hash($mdp, PASSWORD_DEFAULT), $actif]);
        $idUtil = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO parents (utilisateur_id, adresse) VALUES (?, ?)')
            ->execute([$idUtil, $adresse !== '' ? $adresse : null]);
    } else {
        $pdo->prepare('UPDATE utilisateurs SET nom = ?, prenom = ?, email = ?, telephone = ?, actif = ? WHERE id = ?')
            ->execute([$nom, $prenom, $email, $tel, $actif, $idUtil]);
        if ($changerMdp) {
            $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?')
                ->execute([password_hash($mdp, PASSWORD_DEFAULT), $idUtil]);
        }
        $pdo->prepare('UPDATE parents SET adresse = ? WHERE id = ?')
            ->execute([$adresse !== '' ? $adresse : null, $id]);
    }
    $pdo->commit();
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log(basename(__FILE__) . ' : ' . $ex->getMessage());
    $erreur("Erreur lors de l'enregistrement : rien n'a été modifié. Vérifie les informations saisies et réessaie.");
}

flash('ok', $action === 'ajouter'
    ? "Compte parent de « $prenom $nom » créé."
    : "Modifications de « $prenom $nom » enregistrées.");
retour_liste('gestion_parents.php');
