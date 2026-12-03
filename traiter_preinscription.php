<?php
// traiter_preinscription.php — Valide (avec matricule), refuse ou met « en cours » une préinscription.
// Validation = tout ou rien : élève + compte parent (si besoin) + affectation + statut de la demande.
require_once 'commun.php';

// true = affiche le VRAI message d'erreur (pour déboguer). Remettre à false une fois que tout marche.
const DEBUG_VALIDATION = true;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_preinscriptions.php'); exit; }

$action = (string) ($_POST['action'] ?? '');
$id     = (int) ($_POST['id'] ?? 0);

$vers_liste = function () {
    parse_str((string) ($_POST['retour'] ?? ''), $r);
    $r = array_intersect_key($r, array_flip(['q', 'statut', 'page']));
    header('Location: gestion_preinscriptions.php' . ($r ? '?' . http_build_query($r) : ''));
    exit;
};
$erreur_validation = function (string $message) use ($id) {
    flash('err', $message);
    $_SESSION['saisie_validation'] = [
        'matricule' => mb_strtoupper(trim((string) ($_POST['matricule'] ?? ''))), 'classe_id' => (int) ($_POST['classe_id'] ?? 0),
        'itineraire_id' => (int) ($_POST['itineraire_id'] ?? 0), 'arret_montee_id' => (int) ($_POST['arret_montee_id'] ?? 0),
        'arret_descente_id' => (int) ($_POST['arret_descente_id'] ?? 0),
    ];
    header('Location: valider_preinscription.php?id=' . $id);
    exit;
};

if (!verifier_csrf())                                              { flash('err', 'Session expirée, recharge la page.'); $vers_liste(); }
if (!in_array($action, ['valider', 'refuser', 'en_cours'], true))  { flash('err', 'Action inconnue.'); $vers_liste(); }

$st = $pdo->prepare('SELECT * FROM preinscriptions WHERE id = ?');
$st->execute([$id]);
$r = $st->fetch();
if (!$r)                                                           { flash('err', 'Préinscription introuvable.'); $vers_liste(); }
if (!in_array($r['statut'], ['nouvelle', 'en_cours'], true))       { flash('err', 'Cette préinscription a déjà été traitée.'); $vers_liste(); }
$nomEleve = trim($r['eleve_prenom'] . ' ' . $r['eleve_nom']);
$admin    = (int) ($_SESSION['id'] ?? 0);

// ===== Refus / « en cours » =====
if ($action === 'refuser') {
    $motif = mb_substr(trim((string) ($_POST['motif'] ?? '')), 0, 255);
    $pdo->prepare("UPDATE preinscriptions SET statut = 'refusee', motif_refus = ?, traite_par = ?, date_traitement = NOW() WHERE id = ? AND statut IN ('nouvelle','en_cours')")
        ->execute([$motif !== '' ? $motif : null, $admin ?: null, $id]);
    flash('ok', "La préinscription de « $nomEleve » a été refusée.");
    $vers_liste();
}
if ($action === 'en_cours') {
    $pdo->prepare("UPDATE preinscriptions SET statut = 'en_cours' WHERE id = ? AND statut = 'nouvelle'")->execute([$id]);
    flash('ok', "La préinscription de « $nomEleve » est marquée « en cours ».");
    $vers_liste();
}

// ===== Validation =====
$matricule = mb_strtoupper(trim((string) ($_POST['matricule'] ?? '')));   // toujours en majuscules
$classe    = (int) ($_POST['classe_id'] ?? 0);
$itin      = (int) ($_POST['itineraire_id'] ?? 0);
$montee    = (int) ($_POST['arret_montee_id'] ?? 0);
$descente  = (int) ($_POST['arret_descente_id'] ?? 0);
if ($itin <= 0) { $itin = 0; $montee = 0; $descente = 0; }   // pas d'itinéraire = pas d'arrêts

// Contrôle du matricule (fait ici directement, au cas où matricule_valide() n'existe pas dans commun.php)
if ($matricule === '') { $erreur_validation('Saisis le matricule de l\'élève.'); }
if (!preg_match('~^[A-Z0-9][A-Z0-9._/\-]{1,29}$~', $matricule)) {
    $erreur_validation('Matricule invalide : 2 à 30 caractères (lettres, chiffres, - _ . /).');
}

$c = $pdo->prepare('SELECT COUNT(*) FROM classes WHERE id = ?');
$c->execute([$classe]);
if (!$c->fetchColumn()) { $erreur_validation('Choisis une classe.'); }

if ($itin > 0) {
    $c = $pdo->prepare('SELECT COUNT(*) FROM itineraires WHERE id = ?');
    $c->execute([$itin]);
    if (!$c->fetchColumn()) { $erreur_validation('Itinéraire introuvable.'); }
}

$c = $pdo->prepare('SELECT id FROM eleves WHERE matricule = ? LIMIT 1');
$c->execute([$matricule]);
if ($c->fetch()) { $erreur_validation("Le matricule « $matricule » est déjà attribué à un autre élève."); }

$c = $pdo->prepare('SELECT COUNT(*) FROM eleves WHERE nom = ? AND prenom = ? AND date_naissance <=> ?');
$c->execute([$r['eleve_nom'], $r['eleve_prenom'], $r['date_naissance']]);
if ($c->fetchColumn() && empty($_POST['doublon_ok'])) {
    $erreur_validation('Un élève identique existe déjà. Coche la confirmation si c\'est bien un autre enfant.');
}

$email      = mb_strtolower(trim((string) $r['parent_email']));
$adresse    = ($r['adresse'] ?? '') !== '' ? $r['adresse'] : null;
$nouveauMdp = null;
$etape      = 'début';   // sert à savoir OÙ l'erreur s'est produite

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->beginTransaction();

    // 1) Verrouillage de la demande
    $etape = 'verrouillage de la préinscription';
    $st = $pdo->prepare('SELECT statut FROM preinscriptions WHERE id = ? FOR UPDATE');
    $st->execute([$id]);
    if (!in_array($st->fetchColumn(), ['nouvelle', 'en_cours'], true)) { throw new RuntimeException('Cette préinscription a déjà été traitée.'); }

    // 2) Le parent : compte existant (même e-mail) ou nouveau compte
    $etape = 'recherche du compte parent';
    $st = $pdo->prepare('SELECT u.id, u.role, p.id AS parent_id FROM utilisateurs u LEFT JOIN parents p ON p.utilisateur_id = u.id WHERE u.email = ? LIMIT 1');
    $st->execute([$email]);
    $compte = $st->fetch();
    if ($compte && $compte['role'] !== 'parent') { throw new RuntimeException('Cet e-mail est déjà utilisé par un compte ' . $compte['role'] . '.'); }

    if ($compte) {
        $idUtil   = (int) $compte['id'];
        $idParent = (int) $compte['parent_id'];
        if (!$idParent) {
            $etape = 'création de la fiche parent (table parents)';
            $pdo->prepare('INSERT INTO parents (utilisateur_id, adresse) VALUES (?, ?)')->execute([$idUtil, $adresse]);
            $idParent = (int) $pdo->lastInsertId();
        }
    } else {
        $etape = 'création du compte utilisateur du parent';
        $nouveauMdp = function_exists('mot_de_passe_provisoire') ? mot_de_passe_provisoire() : substr(bin2hex(random_bytes(6)), 0, 10);
        $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, role, actif) VALUES (?, ?, ?, ?, ?, 'parent', 1)")
            ->execute([$r['parent_nom'], $r['parent_prenom'], $email, $r['parent_telephone'], password_hash($nouveauMdp, PASSWORD_DEFAULT)]);
        $idUtil = (int) $pdo->lastInsertId();

        $etape = 'création de la fiche parent (table parents)';
        $pdo->prepare('INSERT INTO parents (utilisateur_id, adresse) VALUES (?, ?)')->execute([$idUtil, $adresse]);
        $idParent = (int) $pdo->lastInsertId();
    }

    // 3) L'élève, avec son matricule
    $etape = "ajout de l'élève (table eleves)";
    $pdo->prepare('INSERT INTO eleves (nom, prenom, date_naissance, classe_id, adresse, actif, matricule) VALUES (?, ?, ?, ?, ?, 1, ?)')
        ->execute([$r['eleve_nom'], $r['eleve_prenom'], $r['date_naissance'] ?: null, $classe, $adresse, $matricule]);
    $idEleve = (int) $pdo->lastInsertId();

    // 4) Affectation à l'itinéraire (seulement s'il y en a un)
    if ($itin > 0) {
        $etape = "affectation à l'itinéraire (fonction affecter)";
        if (!function_exists('affecter')) { throw new RuntimeException('La fonction affecter() est absente de commun.php.'); }
        affecter($pdo, $idEleve, $itin, $montee, $descente);
    }

    // 5) Lien parent ↔ élève
    $etape = 'lien parent-élève (table parent_eleve)';
    $pdo->prepare('INSERT INTO parent_eleve (parent_id, eleve_id, lien) VALUES (?, ?, ?)')
        ->execute([$idParent, $idEleve, $r['parent_lien'] ?: null]);

    // 6) La demande passe à « validée »
    $etape = 'mise à jour de la préinscription';
    $pdo->prepare("UPDATE preinscriptions SET statut = 'validee', matricule = ?, eleve_id = ?, parent_id = ?, traite_par = ?, date_traitement = NOW() WHERE id = ?")
        ->execute([$matricule, $idEleve, $idParent, $admin ?: null, $id]);

    $pdo->commit();

} catch (RuntimeException $ex) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    $erreur_validation($ex->getMessage());

} catch (PDOException $ex) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log("traiter_preinscription [$etape] : " . $ex->getMessage());
    $codeMysql = (int) ($ex->errorInfo[1] ?? 0);   // 1062 = doublon (UNIQUE)

    if (DEBUG_VALIDATION) {
        $erreur_validation("Erreur SQL pendant : $etape — " . $ex->getMessage());
    }
    $erreur_validation($codeMysql === 1062
        ? 'Matricule ou e-mail déjà utilisé : vérifie le matricule et réessaie.'
        : "La validation n'a pas pu être enregistrée (aucune donnée n'a été modifiée).");

} catch (Throwable $ex) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log("traiter_preinscription [$etape] : " . $ex->getMessage());
    $erreur_validation(DEBUG_VALIDATION
        ? "Erreur PHP pendant : $etape — " . $ex->getMessage() . ' (ligne ' . $ex->getLine() . ')'
        : "La validation n'a pas pu être enregistrée.");
}

if ($nouveauMdp !== null) { $_SESSION['identifiants_parent'] = ['email' => $email, 'mdp' => $nouveauMdp]; }
flash('ok', "« $nomEleve » est validé(e) et ajouté(e) aux élèves (matricule $matricule)."
    . ($nouveauMdp !== null ? ' Le compte parent a été créé.' : ' Il/elle a été rattaché(e) au compte parent existant.'));
$vers_liste();
