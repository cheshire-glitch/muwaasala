<?php
// ajouter_itineraire.php — Formulaire de création d'un itinéraire
require_once 'commun.php';

$flash  = lire_flash();
$action = 'ajouter';
$nbEleves = 0;
[$chauffeurs, $vehicules] = listes_equipe($pdo);
$it = array_merge(['id' => 0, 'nom' => '', 'description' => '', 'chauffeur_id' => 0, 'vehicule_id' => 0], $_SESSION['saisie_itineraire'] ?? []);
unset($_SESSION['saisie_itineraire']);

haut_page('Ajouter un itinéraire', 'gestion_itineraires.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / <a href="gestion_itineraires.php">Itinéraires</a> / Ajouter</div>
                <h1>Ajouter un itinéraire</h1>
                <p>Étape 1 : la ligne et son équipe. Étape 2 : ses arrêts, dans l'ordre.</p>
            </div>
            <a class="btn btn-secondaire" href="gestion_itineraires.php"><?= icone('retour') ?> Retour à la liste</a>
        </header>
        <?php afficher_flash($flash); ?>
        <?php require 'formulaire_itineraire.php'; ?>
<?php bas_page(); ?>
