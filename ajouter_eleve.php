<?php
// ajouter_eleve.php — Formulaire d'ajout d'un élève
require_once 'commun_eleve.php';

[$classes, $itineraires, $arrets, $parents] = listes_formulaire($pdo, $aParents);
$flash  = lire_flash();
$action = 'ajouter';
$retour = '';

// Champs vides (ou ceux saisis avant une erreur)
$e = array_merge([
    'id' => 0, 'nom' => '', 'prenom' => '', 'matricule' => '', 'date_naissance' => '', 'classe_id' => 0, 'adresse' => '',
    'actif' => 1, 'itineraire_id' => 0, 'arret_montee_id' => 0, 'arret_descente_id' => 0, 'photo' => null,
    'parent_id' => 0, 'lien' => 'mere',
], $_SESSION['saisie'] ?? []);
unset($_SESSION['saisie']);

haut_page('Ajouter un élève');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / <a href="gestion_eleve.php">Élèves</a> / Ajouter</div>
                <h1>Ajouter un élève</h1>
                <p>Les champs marqués d'un <span style="color:var(--rouge)">*</span> sont obligatoires.</p>
            </div>
            <a class="btn btn-secondaire" href="gestion_eleve.php"><?= icone('retour') ?> Retour à la liste</a>
        </header>
        <?php afficher_flash($flash); ?>
        <?php require 'formulaire_eleve.php'; ?>
<?php bas_page(); ?>
