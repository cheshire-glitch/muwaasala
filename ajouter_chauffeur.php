<?php
// ajouter_chauffeur.php — Formulaire de création d'un compte chauffeur
require_once 'commun.php';

$flash  = lire_flash();
$action = 'ajouter';
$retour = '';

// Champs vides (ou ceux saisis avant une erreur)
$c = array_merge([
    'id' => 0, 'nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '',
    'numero_permis' => '', 'date_expiration_permis' => '', 'disponible' => 1, 'motif_indisponibilite' => null, 'actif' => 1,
], $_SESSION['saisie_chauffeur'] ?? []);
unset($_SESSION['saisie_chauffeur']);

haut_page('Ajouter un chauffeur', 'gestion_chauffeurs.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / <a href="gestion_chauffeurs.php">Chauffeurs</a> / Ajouter</div>
                <h1>Ajouter un chauffeur</h1>
                <p>Les champs marqués d'un <span style="color:var(--rouge)">*</span> sont obligatoires.</p>
            </div>
            <a class="btn btn-secondaire" href="gestion_chauffeurs.php"><?= icone('retour') ?> Retour à la liste</a>
        </header>
        <?php afficher_flash($flash); ?>
        <?php require 'formulaire_chauffeur.php'; ?>
<?php bas_page(); ?>
