<?php
// ajouter_parent.php — Formulaire de création d'un compte parent
require_once 'commun.php';

$flash  = lire_flash();
$action = 'ajouter';
$retour = '';

// Champs vides (ou ceux saisis avant une erreur)
$p = array_merge(
    ['id' => 0, 'nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '', 'adresse' => '', 'actif' => 1],
    $_SESSION['saisie_parent'] ?? []
);
unset($_SESSION['saisie_parent']);

haut_page('Ajouter un parent', 'gestion_parents.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / <a href="gestion_parents.php">Parents</a> / Ajouter</div>
                <h1>Ajouter un parent</h1>
                <p>Les champs marqués d'un <span style="color:var(--rouge)">*</span> sont obligatoires.</p>
            </div>
            <a class="btn btn-secondaire" href="gestion_parents.php"><?= icone('retour') ?> Retour à la liste</a>
        </header>
        <?php afficher_flash($flash); ?>
        <?php require 'formulaire_parent.php'; ?>
<?php bas_page(); ?>
