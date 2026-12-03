<?php
// gestion_contacts.php — Messages envoyés par les visiteurs depuis le formulaire « Contact » du site (admin)
require_once 'commun.php';

$flash = lire_flash();
try {
    $pdo->query('SELECT 1 FROM messages_contact LIMIT 1');
    $tableOk = true;
} catch (PDOException $e) {
    $tableOk = false;
}

$filtre  = ($_GET['filtre'] ?? '') === 'tous' ? 'tous' : 'non_lus';
$q       = trim($_GET['q'] ?? '');
$page    = max(1, (int) ($_GET['page'] ?? 1));
$parPage = 15;
$messages = []; $total = $nbNonLus = $nbTous = 0; $pages = 1;

if ($tableOk) {
    $nbTous   = (int) $pdo->query('SELECT COUNT(*) FROM messages_contact')->fetchColumn();
    $nbNonLus = (int) $pdo->query('SELECT COUNT(*) FROM messages_contact WHERE lu = 0')->fetchColumn();
    $where = ['1 = 1']; $p = [];
    if ($filtre === 'non_lus') { $where[] = 'lu = 0'; }
    if ($q !== '') { $where[] = '(nom LIKE ? OR email LIKE ? OR message LIKE ?)'; $like = '%' . $q . '%'; array_push($p, $like, $like, $like); }
    $cond = implode(' AND ', $where);
    $st = $pdo->prepare("SELECT COUNT(*) FROM messages_contact WHERE $cond");
    $st->execute($p);
    $total  = (int) $st->fetchColumn();
    $pages  = max(1, (int) ceil($total / $parPage));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $parPage;
    $st = $pdo->prepare("SELECT * FROM messages_contact WHERE $cond ORDER BY date_envoi DESC, id DESC LIMIT $parPage OFFSET $offset");
    $st->execute($p);
    $messages = $st->fetchAll();
}
$retour = $_SERVER['QUERY_STRING'] ?? '';
$qs = fn(array $extra) => http_build_query(array_filter(array_merge(['q' => $q, 'filtre' => $filtre === 'tous' ? 'tous' : '', 'page' => $page], $extra), fn($v) => $v !== '' && $v !== 1));

haut_page('Messages du site', 'gestion_contacts.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / Messages du site</div>
                <h1>Messages du formulaire Contact</h1>
                <p>Questions envoyées par les visiteurs depuis la page « Contact » du site.</p>
            </div>
            <?php if ($tableOk && $nbNonLus): ?>
            <form method="post" action="traiter_contact.php">
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="tout_lu"><input type="hidden" name="retour" value="<?= h($retour) ?>">
                <button class="btn btn-secondaire" type="submit"><?= icone('coche') ?> Tout marquer comme lu</button>
            </form>
            <?php endif; ?>
        </header>
        <?php afficher_flash($flash); ?>

        <?php if (!$tableOk): ?>
            <section class="carte"><div class="vide"><?= icone('attention') ?><b>Table manquante</b>Exécute d'abord <code>sql/11_site_public.sql</code> dans phpMyAdmin.</div></section>
        <?php else: ?>
        <section class="kpis">
            <div class="kpi"><div class="pic orange"><?= icone('courriel') ?></div><div><strong><?= $nbNonLus ?></strong><span>Non lus</span></div></div>
            <div class="kpi"><div class="pic bleu"><?= icone('doc') ?></div><div><strong><?= $nbTous ?></strong><span>Messages au total</span></div></div>
        </section>

        <section class="carte">
            <form class="filtres" method="get" action="gestion_contacts.php">
                <div class="recherche"><?= icone('chercher') ?><input type="search" name="q" value="<?= h($q) ?>" placeholder="Rechercher : nom, e-mail, texte du message"></div>
                <select name="filtre" class="<?= $filtre === 'tous' ? 'choisi' : '' ?>" aria-label="Affichage">
                    <option value="non_lus" <?= $filtre === 'non_lus' ? 'selected' : '' ?>>Non lus</option>
                    <option value="tous" <?= $filtre === 'tous' ? 'selected' : '' ?>>Tous les messages</option>
                </select>
                <button class="btn btn-secondaire" type="submit"><?= icone('chercher') ?> Filtrer</button>
                <?php if ($q !== '' || $filtre === 'tous'): ?><a class="lien-reset" href="gestion_contacts.php">Effacer les filtres</a><?php endif; ?>
            </form>

            <?php if (!$messages): ?>
                <div class="vide"><?= icone('vide') ?><b><?= $filtre === 'non_lus' && $q === '' ? 'Aucun message non lu' : 'Aucun message' ?></b>Les messages envoyés depuis le site apparaîtront ici.</div>
            <?php endif; ?>

            <?php foreach ($messages as $m):
                $sujet = SUJETS_CONTACT[$m['sujet']] ?? $m['sujet'];
                $objet = rawurlencode('Re : ' . $sujet . ' — Transport scolaire');
            ?>
            <article class="message-contact <?= $m['lu'] ? '' : 'non-lu' ?>">
                <div class="entete-msg">
                    <b><?= h($m['nom']) ?></b>
                    <span class="badge <?= $m['lu'] ? 'inactif' : 'bleu' ?>"><?= $m['lu'] ? 'Lu' : 'Nouveau' ?></span>
                    <span class="puce-classe"><?= h($sujet) ?></span>
                    <span class="sous heure" style="margin-left:auto"><?= h(date('d/m/Y à H:i', strtotime($m['date_envoi']))) ?></span>
                </div>
                <div class="sous"><?= icone('courriel') ?> <?= h($m['email']) ?><?php if (!empty($m['telephone'])): ?> · <?= icone('tel') ?> <?= h($m['telephone']) ?><?php endif; ?></div>
                <p class="corps-msg"><?= h($m['message']) ?></p>
                <div class="actions">
                    <a class="btn btn-primaire" href="mailto:<?= h($m['email']) ?>?subject=<?= h($objet) ?>"><?= icone('courriel') ?> Répondre par e-mail</a>
                    <form method="post" action="traiter_contact.php">
                        <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="retour" value="<?= h($retour) ?>">
                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="action" value="<?= $m['lu'] ? 'non_lu' : 'lu' ?>">
                        <button class="btn btn-secondaire" type="submit"><?= $m['lu'] ? 'Marquer non lu' : 'Marquer comme lu' ?></button>
                    </form>
                    <form method="post" action="traiter_contact.php" class="form-suppr-msg" data-nom="<?= h($m['nom']) ?>">
                        <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="retour" value="<?= h($retour) ?>">
                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="action" value="supprimer">
                        <button class="btn btn-secondaire" type="submit" title="Supprimer"><?= icone('poubelle') ?> Supprimer</button>
                    </form>
                </div>
            </article>
            <?php endforeach; ?>

            <?php if ($pages > 1): ?>
            <div class="pagination">
                <span>Page <?= $page ?> sur <?= $pages ?> · <?= $total ?> message<?= $total > 1 ? 's' : '' ?></span>
                <div class="pages"><?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i === $page ? 'cur' : '' ?>" href="gestion_contacts.php?<?= h($qs(['page' => $i])) ?>"><?= $i ?></a><?php endfor; ?></div>
            </div>
            <?php endif; ?>
        </section>
        <?php endif; ?>
    <script>
        document.querySelectorAll('.form-suppr-msg').forEach(f => f.addEventListener('submit', e => {
            if (!confirm('Supprimer définitivement le message de « ' + f.dataset.nom + ' » ?')) e.preventDefault();
        }));
    </script>
<?php bas_page();
