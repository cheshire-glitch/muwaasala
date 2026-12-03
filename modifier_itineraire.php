<?php
// modifier_itineraire.php — Formulaire de modification d'un itinéraire (pré-rempli)
require_once 'commun.php';
require_once 'itineraire_commun.php';

$id = (int) ($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT id, nom, description, chauffeur_id, vehicule_id FROM itineraires WHERE id = ?');
$st->execute([$id]);
$it = $st->fetch();
if (!$it) {
    flash('err', 'Itinéraire introuvable.');
    header('Location: gestion_itineraires.php');
    exit;
}
$it = array_merge($it, $_SESSION['saisie_itineraire'] ?? []);
unset($_SESSION['saisie_itineraire']);

$st = $pdo->prepare('SELECT COUNT(*) FROM affectations_eleves a JOIN eleves e ON e.id = a.eleve_id WHERE a.itineraire_id = ? AND e.actif = 1');
$st->execute([$id]);
$nbEleves = (int) $st->fetchColumn();
[$chauffeurs, $vehicules] = listes_equipe($pdo);
$flash  = lire_flash();
$action = 'modifier';

haut_page('Modifier un itinéraire', 'gestion_itineraires.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / <a href="gestion_itineraires.php">Itinéraires</a> / Modifier</div>
                <h1>Modifier l'itinéraire : <?= h($it['nom']) ?></h1>
                <p>Pour changer les arrêts, utilise le bouton « Gérer les arrêts ».</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <a class="btn btn-secondaire" href="arrets_itineraire.php?id=<?= (int) $id ?>"><?= icone('pin') ?> Gérer les arrêts</a>
                <a class="btn btn-secondaire" href="gestion_itineraires.php"><?= icone('retour') ?> Retour à la liste</a>
            </div>
        </header>
        <?php afficher_flash($flash); ?>
        <?php require 'formulaire_itineraire.php'; ?>
<?php bas_page(); ?>
