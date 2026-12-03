<?php
// modifier_parent.php — Formulaire de modification d'un parent (pré-rempli)
require_once 'commun.php';

$id     = (int) ($_GET['id'] ?? 0);
$retour = (string) ($_GET['retour'] ?? '');

$st = $pdo->prepare("
    SELECT p.id, p.adresse, u.nom, u.prenom, u.email, u.telephone, u.actif
    FROM parents p JOIN utilisateurs u ON u.id = p.utilisateur_id
    WHERE p.id = ?");
$st->execute([$id]);
$p = $st->fetch();

if (!$p) {
    flash('err', 'Parent introuvable.');
    header('Location: gestion_parents.php');
    exit;
}
// Si l'enregistrement a échoué, on réaffiche ce qui avait été saisi
$p = array_merge($p, $_SESSION['saisie_parent'] ?? []);
unset($_SESSION['saisie_parent']);

$flash  = lire_flash();
$action = 'modifier';
$lienListe = 'gestion_parents.php' . ($retour !== '' ? '?' . $retour : '');

haut_page('Modifier un parent', 'gestion_parents.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / <a href="<?= h($lienListe) ?>">Parents</a> / Modifier</div>
                <h1>Modifier le parent : <?= h(trim($p['prenom'] . ' ' . $p['nom'])) ?></h1>
                <p>Change les informations puis clique sur « Enregistrer les modifications ».</p>
            </div>
            <a class="btn btn-secondaire" href="<?= h($lienListe) ?>"><?= icone('retour') ?> Retour à la liste</a>
        </header>
        <?php afficher_flash($flash); ?>
        <?php require 'formulaire_parent.php'; ?>
<?php bas_page(); ?>
