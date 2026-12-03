<?php
// modifier_chauffeur.php — Formulaire de modification d'un chauffeur (pré-rempli)
require_once 'commun.php';

$id     = (int) ($_GET['id'] ?? 0);
$retour = (string) ($_GET['retour'] ?? '');

$st = $pdo->prepare("
    SELECT c.id, c.numero_permis, c.date_expiration_permis, c.disponible, c.motif_indisponibilite,
           u.nom, u.prenom, u.email, u.telephone, u.actif
    FROM chauffeurs c JOIN utilisateurs u ON u.id = c.utilisateur_id
    WHERE c.id = ?");
$st->execute([$id]);
$c = $st->fetch();

if (!$c) {
    flash('err', 'Chauffeur introuvable.');
    header('Location: gestion_chauffeurs.php');
    exit;
}
// Si l'enregistrement a échoué, on réaffiche ce qui avait été saisi
$c = array_merge($c, $_SESSION['saisie_chauffeur'] ?? []);
unset($_SESSION['saisie_chauffeur']);

$flash  = lire_flash();
$action = 'modifier';
$lienListe = 'gestion_chauffeurs.php' . ($retour !== '' ? '?' . $retour : '');

haut_page('Modifier un chauffeur', 'gestion_chauffeurs.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / <a href="<?= h($lienListe) ?>">Chauffeurs</a> / Modifier</div>
                <h1>Modifier le chauffeur : <?= h(trim($c['prenom'] . ' ' . $c['nom'])) ?></h1>
                <p>Change les informations puis clique sur « Enregistrer les modifications ».</p>
            </div>
            <a class="btn btn-secondaire" href="<?= h($lienListe) ?>"><?= icone('retour') ?> Retour à la liste</a>
        </header>
        <?php afficher_flash($flash); ?>
        <?php require 'formulaire_chauffeur.php'; ?>
<?php bas_page(); ?>
