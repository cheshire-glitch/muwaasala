<?php
// ajouter_trajet.php — Formulaire pour planifier un trajet (un jour ou plusieurs jours)
require_once 'commun.php';
require_once 'trajet_commun.php';

$flash  = lire_flash();
$action = 'ajouter';
$retour = '';
$dateParDefaut = DateTime::createFromFormat('!Y-m-d', $_GET['date'] ?? '');
$dateParDefaut = $dateParDefaut && $dateParDefaut >= new DateTime('today') ? $dateParDefaut->format('Y-m-d') : date('Y-m-d');
[$itineraires, $chauffeurs, $vehicules] = listes_trajet($pdo);

$t = array_merge([
    'id' => 0, 'itineraire_id' => 0, 'vehicule_id' => 0, 'chauffeur_id' => 0,
    'date_trajet' => $dateParDefaut, 'heure_debut' => '', 'heure_fin' => '',
    'repeter' => 0, 'jusquau' => '', 'jours' => [0, 1, 2, 3, 4],
], $_SESSION['saisie_trajet'] ?? []);
unset($_SESSION['saisie_trajet']);

haut_page('Planifier un trajet', 'gestion_trajets.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / <a href="gestion_trajets.php">Trajets</a> / Planifier</div>
                <h1>Planifier un trajet</h1>
                <p>Les champs marqués d'un <span style="color:var(--rouge)">*</span> sont obligatoires.</p>
            </div>
            <a class="btn btn-secondaire" href="gestion_trajets.php"><?= icone('retour') ?> Retour au planning</a>
        </header>
        <?php afficher_flash($flash); ?>
        <?php if (!$itineraires || !$vehicules || !$chauffeurs): ?>
            <div class="alerte avert"><?= icone('attention') ?><span>Pour planifier un trajet, il faut au moins un itinéraire avec des arrêts, un bus et un chauffeur.</span></div>
        <?php endif; ?>
        <?php require 'formulaire_trajet.php'; ?>
<?php bas_page(); ?>
