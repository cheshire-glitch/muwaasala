<?php
// parent_dash.php — Tableau de bord du parent : la liste de ses enfants, avec « Suivre » à côté de chacun.
// Suivre → suivi_bus.php?eleve=ID (le bus en direct, les arrêts, écrire au chauffeur).
require_once 'espace_parent.php';
require_once 'parent_paiement_bloc.php';
$flash_p = $_SESSION['flash_p'] ?? null; unset($_SESSION['flash_p']);
$a_payer = factures_a_payer($pdo, (int) $moi['id']);

$enfants = suivi_enfants($pdo, (int) $moi['id']);
// Un chauffeur peut transporter plusieurs enfants du même parent : une seule conversation par chauffeur
$chauffeurs = [];
foreach ($enfants as $e) {
    if ($e['trajet']) { $chauffeurs[(int) $e['trajet']['chauffeur_id']]['nom'] = $e['trajet']['chauffeur']; $chauffeurs[(int) $e['trajet']['chauffeur_id']]['enfants'][] = $e['prenom']; }
}
$jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
$mois  = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php css_theme(); ?>
    <?php js_theme(); ?>
    <meta name="theme-color" content="#0b1b3f">
    <title>Mes enfants · Espace parent</title>
    <?php css_app(); ?>
</head>
<body>
    <?php barre_parent('parent_dash.php', ''); ?>
    <main class="contenu app-large">
        <?php
            $nbRoute = count(array_filter($enfants, fn($x) => $x['trajet'] && $x['trajet']['statut'] === 'en_cours'));
            $totalDu = array_sum(array_column($a_payer, 'montant'));
        ?>
        <!-- Bandeau d'accueil -->
        <section class="accueil-app">
            <div class="accueil-texte">
                <span class="accueil-date"><?= ico_app('calendrier') ?> <?= ucfirst($jours[(int) date('w')]) . ' ' . (int) date('j') . ' ' . $mois[(int) date('n') - 1] ?></span>
                <h1>Bonjour <?= h($moi['prenom'] ?: $moi['nom']) ?></h1>
                <p>Suivez le trajet de vos enfants en direct, de l'arrêt jusqu'à l'école.</p>
                <!-- Activer les notifications du téléphone (une seule fois) -->
                <button type="button" class="btn-notif" id="btnNotif" hidden><?= ico_app('cloche') ?> Activer les notifications (son + alerte)</button>
            </div>
            <div class="accueil-chiffres">
                <div><b><?= count($enfants) ?></b><span>enfant<?= count($enfants) > 1 ? 's' : '' ?> suivi<?= count($enfants) > 1 ? 's' : '' ?></span></div>
                <div><b><?= $nbRoute ?></b><span>bus en route</span></div>
                <div><b><?= $a_payer ? h(mnt($totalDu)) : '0' ?></b><span><?= $a_payer ? 'à payer' : 'facture à payer' ?></span></div>
            </div>
        </section>

        <?php if ($flash_p): ?><div class="alerte <?= h($flash_p[0]) ?>"><?= h($flash_p[1]) ?></div><?php endif; ?>

        <div class="app-grille">
            <section>
                <h2 class="titre-section"><?= ico_app('enfants') ?> Mes enfants <span class="compte"><?= count($enfants) ?></span></h2>
                <?php if (!$enfants): ?>
                    <p class="vide">Aucun enfant n'est encore rattaché à ton compte. Contacte l'administration.</p>
                <?php endif; ?>

                <!-- La liste des enfants -->
                <ul class="liste-enfants">
                    <?php foreach ($enfants as $e): [$etat, $couleur] = etat_court($e); $t = $e['trajet']; ?>
                        <li class="carte-enfant" data-eleve="<?= (int) $e['id'] ?>">
                            <div class="ce-haut">
                                <?= avatar_enfant($e) ?>
                                <div class="ce-infos">
                                    <b><?= h($e['prenom'] . ' ' . $e['nom']) ?></b>
                                    <?php if (!empty($e['classe'])): ?><span class="ce-classe"><?= ico_app('ecole') ?> <?= h($e['classe']) ?></span><?php endif; ?>
                                </div>
                            </div>
                            <?php if ($e['arret_montee']): ?>
                                <p class="ce-arret"><?= ico_app('pin') ?> <span>Arrêt : <b><?= h($e['arret_montee']) ?></b></span></p>
                            <?php endif; ?>
                            <span class="etat <?= $couleur ?>" data-role="etat"><?= h($etat) ?></span>
                            <div class="ce-actions">
                                <a class="btn-suivre" href="suivi_bus.php?eleve=<?= (int) $e['id'] ?>"><?= ico_app('suivre') ?> Suivre le bus</a>
                                <?php if ($t): ?>
                                    <button type="button" class="btn-msg petit" data-avec="<?= (int) $t['chauffeur_id'] ?>"
                                            data-titre="<?= h($t['chauffeur']) ?> · chauffeur de <?= h(implode(' et ', $chauffeurs[(int) $t['chauffeur_id']]['enfants'])) ?>"
                                            data-rapides='<?= h(json_encode(['Merci !', "{$e['prenom']} ne prend pas le bus aujourd'hui.", "J'arrive dans 2 minutes, merci d'attendre.", "Quelqu'un d'autre viendra chercher {$e['prenom']} à l'arrêt."], JSON_UNESCAPED_UNICODE)) ?>'
                                            aria-label="Écrire au chauffeur" title="Écrire au chauffeur"><?= ico_app('chat') ?> <span class="badge" data-badge="<?= (int) $t['chauffeur_id'] ?>" hidden>0</span></button>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <aside class="app-cote">
                <div class="panneau">
                    <?php bloc_a_payer($a_payer, $csrf, 'parent_dash.php'); ?>
                    <a class="lien-fleche" href="parent_paiements.php">Historique de mes paiements <?= ico_app('fleche') ?></a>
                </div>
                <a class="carte-signal" href="parent_reclamation.php">
                    <span class="cs-ico"><?= ico_app('alerte') ?></span>
                    <span><b>Le chauffeur n'est pas venu ?</b><small>Faites une réclamation pour être remboursé.</small></span>
                    <?= ico_app('fleche') ?>
                </a>
                <p class="petit"><?= ico_app('horloge') ?> Mise à jour automatique toutes les 10 secondes. Gardez cette page ouverte pour recevoir les notifications.</p>
            </aside>
        </div>
    </main>


<?php js_messagerie(); ?>
<script>
demarrerMessagerie({ url: 'messages_parent.php', csrf: <?= json_encode($csrf) ?>, role: 'parent', trajet: 0 });

// ----- Bouton « Activer les notifications » -----
const btnNotif = document.getElementById('btnNotif');
if ('Notification' in window && Notification.permission === 'default') {
    btnNotif.hidden = false;
    btnNotif.addEventListener('click', async () => {
        jouerSon();   // le premier appui autorise aussi le son
        const r = await Notification.requestPermission();
        btnNotif.textContent = r === 'granted' ? 'Notifications activées' : 'Notifications refusées (son seulement)';
        setTimeout(() => btnNotif.hidden = true, 2500);
    });
}

// ----- Mise à jour de l'état de chaque enfant toutes les 10 secondes -----
async function rafraichir() {
    if (document.hidden && !('Notification' in window && Notification.permission === 'granted')) return;
    try {
        const rep = await fetch('suivi_bus.php?json=1', { cache: 'no-store', credentials: 'same-origin' });
        if (rep.status === 401) { location.href = 'login.php'; return; }
        const donnees = await rep.json();
        donnees.forEach(d => {
            const span = document.querySelector(`.carte-enfant[data-eleve="${d.id}"] [data-role=etat]`);
            if (span) { span.textContent = d.etat[0]; span.className = 'etat ' + d.etat[1]; }
        });
        surveillerEnfants(donnees);   // son + notification si le bus arrive / l'enfant monte / arrive
    } catch (e) { /* pas de connexion : on réessaie */ }
}
rafraichir();
setInterval(rafraichir, 10000);
</script>
</body>
</html>
