<?php
// modifier_eleve.php — Formulaire de modification d'un élève (pré-rempli)
require_once 'commun_eleve.php';

$id     = (int) ($_GET['id'] ?? 0);
$retour = (string) ($_GET['retour'] ?? '');

// Lecture de l'élève, de son itinéraire et de son parent
$selParent = $aParents
    ? "(SELECT pe.parent_id FROM parent_eleve pe WHERE pe.eleve_id = e.id ORDER BY pe.id LIMIT 1) AS parent_id,
       (SELECT pe.lien FROM parent_eleve pe WHERE pe.eleve_id = e.id ORDER BY pe.id LIMIT 1) AS lien"
    : "0 AS parent_id, 'mere' AS lien";
$st = $pdo->prepare("
    SELECT e.id, e.nom, e.prenom, e.matricule, e.date_naissance, e.classe_id, e.adresse, e.actif, e.photo,
           a.itineraire_id, a.arret_montee_id, a.arret_descente_id, $selParent
    FROM eleves e
    LEFT JOIN affectations_eleves a ON a.eleve_id = e.id
    WHERE e.id = ?");
$st->execute([$id]);
$e = $st->fetch();

if (!$e) {
    flash('err', 'Élève introuvable.');
    header('Location: gestion_eleve.php');
    exit;
}
$e['lien'] = $e['lien'] ?: 'mere';
// Si l'enregistrement a échoué, on réaffiche ce que l'utilisateur avait saisi
$e = array_merge($e, $_SESSION['saisie'] ?? []);
unset($_SESSION['saisie']);

[$classes, $itineraires, $arrets, $parents] = listes_formulaire($pdo, $aParents);
$flash  = lire_flash();
$action = 'modifier';

haut_page("Modifier l'élève");
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / <a href="gestion_eleve.php<?= $retour !== '' ? '?' . h($retour) : '' ?>">Élèves</a> / Modifier</div>
                <h1>Modifier l'élève : <?= h($e['prenom'] . ' ' . $e['nom']) ?></h1>
                <p>Change les informations puis clique sur « Enregistrer les modifications ».</p>
            </div>
            <a class="btn btn-secondaire" href="gestion_eleve.php<?= $retour !== '' ? '?' . h($retour) : '' ?>"><?= icone('retour') ?> Retour à la liste</a>
        </header>
        <?php afficher_flash($flash); ?>
        <?php require 'formulaire_eleve.php'; ?>
<?php bas_page(); ?>
