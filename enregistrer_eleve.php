<?php
// enregistrer_eleve.php — Enregistre un nouvel élève ou les modifications d'un élève
require_once 'commun_eleve.php';
require_once 'photo_eleve.php';
require_once 'matricule_outils.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_eleve.php'); exit; }

$action = $_POST['action'] ?? '';
$id     = (int) ($_POST['id'] ?? 0);
$retour = (string) ($_POST['retour'] ?? '');

// Page où revenir en cas d'erreur (le formulaire)
$page_form = $action === 'modifier'
    ? 'modifier_eleve.php?id=' . $id . '&retour=' . urlencode($retour)
    : 'ajouter_eleve.php';
$erreur = function (string $message) use ($page_form) {
    flash('err', $message);
    $_SESSION['saisie'] = [   // garde la saisie pour ne pas tout retaper
        'nom' => $_POST['nom'] ?? '', 'prenom' => $_POST['prenom'] ?? '', 'matricule' => $_POST['matricule'] ?? '',
        'date_naissance' => $_POST['date_naissance'] ?? '', 'classe_id' => (int) ($_POST['classe_id'] ?? 0),
        'adresse' => $_POST['adresse'] ?? '', 'actif' => isset($_POST['actif']) ? 1 : 0,
        'itineraire_id' => (int) ($_POST['itineraire_id'] ?? 0),
        'arret_montee_id' => (int) ($_POST['arret_montee_id'] ?? 0),
        'arret_descente_id' => (int) ($_POST['arret_descente_id'] ?? 0),
        'parent_id' => (int) ($_POST['parent_id'] ?? 0), 'lien' => ($_POST['lien'] ?? '') === 'pere' ? 'pere' : 'mere',
    ];
    header('Location: ' . $page_form);
    exit;
};

if (!verifier_csrf())                                   { $erreur('Session expirée, recharge la page.'); }
if (!in_array($action, ['ajouter', 'modifier'], true))  { $erreur('Action inconnue.'); }

// ===== Lecture et vérification des champs =====
$nom      = trim($_POST['nom'] ?? '');
$prenom   = trim($_POST['prenom'] ?? '');
$adresse  = trim($_POST['adresse'] ?? '');
$classe   = (int) ($_POST['classe_id'] ?? 0);
$itin     = (int) ($_POST['itineraire_id'] ?? 0);
$montee   = (int) ($_POST['arret_montee_id'] ?? 0);
$descente = (int) ($_POST['arret_descente_id'] ?? 0);
$parent   = (int) ($_POST['parent_id'] ?? 0);
$lien     = ($_POST['lien'] ?? '') === 'pere' ? 'pere' : 'mere';
$actif    = isset($_POST['actif']) ? 1 : 0;
$matricule = normaliser_matricule((string) ($_POST['matricule'] ?? ''));
$d        = DateTime::createFromFormat('!Y-m-d', $_POST['date_naissance'] ?? '');

if ($nom === '' || $prenom === '')                      { $erreur('Le nom et le prénom sont obligatoires.'); }
if (mb_strlen($nom) > 100 || mb_strlen($prenom) > 100)  { $erreur('Le nom ou le prénom est trop long (100 caractères maximum).'); }
if (mb_strlen($adresse) > 255)                          { $erreur("L'adresse est trop longue (255 caractères maximum)."); }
if (!$d || $d->format('Y-m-d') !== ($_POST['date_naissance'] ?? '') || $d > new DateTime()) {
    $erreur('Date de naissance invalide.');
}
if ($msg = verifier_matricule($pdo, $matricule, $action === 'modifier' ? $id : 0)) { $erreur($msg); }
$c = $pdo->prepare('SELECT COUNT(*) FROM classes WHERE id = ?');
$c->execute([$classe]);
if (!$c->fetchColumn())                                 { $erreur('Choisis une classe.'); }
if ($itin > 0) {
    $c = $pdo->prepare('SELECT COUNT(*) FROM itineraires WHERE id = ?');
    $c->execute([$itin]);
    if (!$c->fetchColumn())                             { $erreur('Itinéraire introuvable.'); }
}
if ($aParents && $parent > 0) {
    $c = $pdo->prepare('SELECT COUNT(*) FROM parents WHERE id = ?');
    $c->execute([$parent]);
    if (!$c->fetchColumn())                             { $erreur('Parent introuvable.'); }
}
if ($action === 'modifier') {
    $c = $pdo->prepare('SELECT COUNT(*) FROM eleves WHERE id = ?');
    $c->execute([$id]);
    if (!$c->fetchColumn()) { flash('err', 'Élève introuvable.'); retour_liste(); }
}
$date = $d->format('Y-m-d');

// Photo (facultative) : on la vérifie avant d'enregistrer quoi que ce soit
$photo = verifier_photo_envoyee();
if (is_string($photo)) { $erreur($photo); }
$supprimerPhoto = isset($_POST['supprimer_photo']);

// ===== Enregistrement (tout ou rien) =====
try {
    $pdo->beginTransaction();
    if ($action === 'ajouter') {
        // Matricule vide → généré automatiquement (jamais '' : un texte vide ferait un doublon)
        $matriculeFinal = $matricule !== '' ? $matricule : generer_matricule($pdo);
        $pdo->prepare('INSERT INTO eleves (nom, prenom, matricule, date_naissance, classe_id, adresse, actif) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$nom, $prenom, $matriculeFinal, $date, $classe, $adresse, $actif]);
        $id = (int) $pdo->lastInsertId();
    } else {
        if ($matricule === '') {   // champ laissé vide : on garde l'ancien matricule, ou on en génère un s'il n'y en avait pas
            $q = $pdo->prepare('SELECT matricule FROM eleves WHERE id = ?'); $q->execute([$id]);
            $matricule = (string) ($q->fetchColumn() ?: generer_matricule($pdo));
        }
        $pdo->prepare('UPDATE eleves SET nom = ?, prenom = ?, matricule = ?, date_naissance = ?, classe_id = ?, adresse = ?, actif = ? WHERE id = ?')
            ->execute([$nom, $prenom, $matricule, $date, $classe, $adresse, $actif, $id]);
    }
    affecter($pdo, $id, $itin, $montee, $descente);
    if ($aParents) { lier_parent($pdo, $id, $parent, $lien); }
    $pdo->commit();
} catch (Exception $ex) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    $erreur(est_doublon($ex)
        ? 'Ce matricule est déjà utilisé par un autre élève. Choisis-en un autre ou laisse le champ vide.'
        : "Erreur lors de l'enregistrement : " . $ex->getMessage());
}

// ===== Photo : nouvelle photo, suppression, ou rien =====
$messagePhoto = '';
$st = $pdo->prepare('SELECT photo FROM eleves WHERE id = ?');
$st->execute([$id]);
$anciennePhoto = $st->fetchColumn() ?: null;
if (is_array($photo)) {
    $chemin = ranger_photo($photo, $id);
    if ($chemin) {
        $pdo->prepare('UPDATE eleves SET photo = ? WHERE id = ?')->execute([$chemin, $id]);
        supprimer_fichier_photo($anciennePhoto);
    } else {
        $messagePhoto = " Attention : la photo n'a pas pu être enregistrée (vérifie que le dossier « uploads » peut être créé).";
    }
} elseif ($supprimerPhoto && $anciennePhoto) {
    $pdo->prepare('UPDATE eleves SET photo = NULL WHERE id = ?')->execute([$id]);
    supprimer_fichier_photo($anciennePhoto);
}

flash($messagePhoto ? 'err' : 'ok', ($action === 'ajouter'
    ? "Élève « $prenom $nom » ajouté."
    : "Modifications de « $prenom $nom » enregistrées.") . $messagePhoto);
retour_liste();
