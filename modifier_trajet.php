<?php
// modifier_trajet.php — Modifier un trajet : changer l'horaire, remplacer le chauffeur ou le bus
require_once 'commun.php';
require_once 'trajet_commun.php';

$id     = (int) ($_GET['id'] ?? 0);
$retour = (string) ($_GET['retour'] ?? '');
$lienListe = 'gestion_trajets.php' . ($retour !== '' ? '?' . $retour : '');

$st = $pdo->prepare('SELECT t.id, t.itineraire_id, t.vehicule_id, t.chauffeur_id, t.date_trajet, t.heure_debut, t.heure_fin, t.statut, i.nom AS itineraire
                     FROM trajets t JOIN itineraires i ON i.id = t.itineraire_id WHERE t.id = ?');
$st->execute([$id]);
$t = $st->fetch();
if (!$t) {
    flash('err', 'Trajet introuvable.');
    header('Location: gestion_trajets.php');
    exit;
}
if (!in_array($t['statut'], ['prevu', 'en_cours'], true)) {
    flash('err', 'Un trajet terminé ou annulé ne peut plus être modifié.');
    header('Location: ' . $lienListe);
    exit;
}
// Problèmes actuels (chauffeur malade, bus en panne…) affichés en haut du formulaire
$problemes = verifier_trajet($pdo, (int) $t['itineraire_id'], (int) $t['vehicule_id'], (int) $t['chauffeur_id'],
                             $t['date_trajet'], $t['heure_debut'], $t['heure_fin'], (int) $t['id']);
$t = array_merge($t, $_SESSION['saisie_trajet'] ?? []);
unset($_SESSION['saisie_trajet']);

[$itineraires, $chauffeurs, $vehicules] = listes_trajet($pdo);
$flash  = lire_flash();
$action = 'modifier';

haut_page('Modifier un trajet', 'gestion_trajets.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / <a href="<?= h($lienListe) ?>">Trajets</a> / Modifier</div>
                <h1><?= h($t['itineraire']) ?> · <?= substr($t['heure_debut'], 0, 5) ?></h1>
                <p><?= h(ucfirst(date_fr($t['date_trajet']))) ?><?= $t['statut'] === 'en_cours' ? ' · trajet en cours' : '' ?></p>
            </div>
            <a class="btn btn-secondaire" href="<?= h($lienListe) ?>"><?= icone('retour') ?> Retour au planning</a>
        </header>
        <?php afficher_flash($flash); ?>
        <?php if ($problemes): ?>
            <div class="alerte avert" role="status">
                <?= icone('attention') ?>
                <span>Ce trajet doit être corrigé : <?= h(implode(' ', $problemes)) ?> Choisis un remplaçant ci-dessous.</span>
            </div>
        <?php endif; ?>
        <?php require 'formulaire_trajet.php'; ?>
<?php bas_page(); ?>
