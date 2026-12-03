<?php
// modifier_vehicule.php — Formulaire de modification d'un véhicule (pré-rempli)
require_once 'commun.php';
require_once 'vehicule_commun.php';

$id     = (int) ($_GET['id'] ?? 0);
$retour = (string) ($_GET['retour'] ?? '');
$st = $pdo->prepare('SELECT id, immatriculation, marque, capacite, etat FROM vehicules WHERE id = ?');
$st->execute([$id]);
$v = $st->fetch();
if (!$v) {
    flash('err', 'Véhicule introuvable.');
    header('Location: gestion_vehicules.php');
    exit;
}
$v = array_merge($v, $_SESSION['saisie_vehicule'] ?? []);
unset($_SESSION['saisie_vehicule']);

$flash  = lire_flash();
$action = 'modifier';
$lienListe = 'gestion_vehicules.php' . ($retour !== '' ? '?' . $retour : '');

haut_page('Modifier un véhicule', 'gestion_vehicules.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / <a href="<?= h($lienListe) ?>">Véhicules</a> / Modifier</div>
                <h1>Modifier le véhicule : <?= h($v['immatriculation']) ?></h1>
                <p>Change les informations puis clique sur « Enregistrer les modifications ».</p>
            </div>
            <a class="btn btn-secondaire" href="<?= h($lienListe) ?>"><?= icone('retour') ?> Retour à la liste</a>
        </header>
        <?php afficher_flash($flash); ?>
        <?php require 'formulaire_vehicule.php'; ?>
<?php bas_page(); ?>
