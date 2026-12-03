<?php
// ajouter_vehicule.php — Formulaire d'ajout d'un véhicule
require_once 'commun.php';
require_once 'vehicule_commun.php';

$flash  = lire_flash();
$action = 'ajouter';
$retour = '';
$v = array_merge(['id' => 0, 'immatriculation' => '', 'marque' => '', 'capacite' => '', 'etat' => 'disponible'], $_SESSION['saisie_vehicule'] ?? []);
unset($_SESSION['saisie_vehicule']);

haut_page('Ajouter un véhicule', 'gestion_vehicules.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / <a href="gestion_vehicules.php">Véhicules</a> / Ajouter</div>
                <h1>Ajouter un véhicule</h1>
                <p>Les champs marqués d'un <span style="color:var(--rouge)">*</span> sont obligatoires.</p>
            </div>
            <a class="btn btn-secondaire" href="gestion_vehicules.php"><?= icone('retour') ?> Retour à la liste</a>
        </header>
        <?php afficher_flash($flash); ?>
        <?php require 'formulaire_vehicule.php'; ?>
<?php bas_page(); ?>
