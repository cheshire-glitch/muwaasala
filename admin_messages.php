<?php
// admin_messages.php — L'admin lit les messages reçus par la page « Contact us » (table messages_contact)
require_once 'commun.php';   // sécurité admin, h(), csrf, flash, menu

// Icône enveloppe (au cas où commun.php ne la connaît pas)
$flash = lire_flash();

// ===== Actions (POST) : lu / non lu / supprimer =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifier_csrf()) { flash('err', 'Session expirée, recharge la page.'); header('Location: admin_messages.php'); exit; }
    $id  = (int) ($_POST['id'] ?? 0);
    $act = (string) ($_POST['action'] ?? '');
    try {
        if ($act === 'lu')        { $pdo->prepare('UPDATE messages_contact SET lu = 1 WHERE id = ?')->execute([$id]); }
        elseif ($act === 'non_lu') { $pdo->prepare('UPDATE messages_contact SET lu = 0 WHERE id = ?')->execute([$id]); flash('ok', 'Message marqué comme non lu.'); }
        elseif ($act === 'tout_lu') { $pdo->exec('UPDATE messages_contact SET lu = 1 WHERE lu = 0'); flash('ok', 'Tous les messages sont marqués comme lus.'); }
        elseif ($act === 'supprimer') { $pdo->prepare('DELETE FROM messages_contact WHERE id = ?')->execute([$id]); flash('ok', 'Message supprimé.'); }
    } catch (PDOException $e) { flash('err', 'Action impossible : ' . $e->getMessage()); }
    $retour = $act === 'lu' && $id ? 'admin_messages.php?voir=' . $id : 'admin_messages.php';
    header('Location: ' . $retour);
    exit;
}

// ===== Lecture =====
$tableOk = true; $messages = []; $nonLus = 0;
try {
    $filtre = ($_GET['filtre'] ?? '') === 'non_lus' ? 'non_lus' : 'tous';
    $sql = 'SELECT id, nom, email, sujet, message, lu, date_envoi FROM messages_contact'
         . ($filtre === 'non_lus' ? ' WHERE lu = 0' : '') . ' ORDER BY date_envoi DESC, id DESC LIMIT 200';
    $messages = $pdo->query($sql)->fetchAll();
    $nonLus   = (int) $pdo->query('SELECT COUNT(*) FROM messages_contact WHERE lu = 0')->fetchColumn();
    $total    = (int) $pdo->query('SELECT COUNT(*) FROM messages_contact')->fetchColumn();
} catch (PDOException $e) { $tableOk = false; $filtre = 'tous'; $total = 0; }

// Message ouvert : on le marque comme lu automatiquement
$voir = null;
if ($tableOk && isset($_GET['voir'])) {
    foreach ($messages as &$m) {
        if ((int) $m['id'] === (int) $_GET['voir']) {
            $voir = $m;
            if (!$m['lu']) { $pdo->prepare('UPDATE messages_contact SET lu = 1 WHERE id = ?')->execute([$m['id']]); $m['lu'] = 1; $nonLus = max(0, $nonLus - 1); }
            break;
        }
    }
    unset($m);
}

haut_page('Messages', 'admin_messages.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / Messages</div>
                <h1>Messages reçus</h1>
                <p>Les messages envoyés depuis la page « Contact us ».</p>
            </div>
            <?php if ($nonLus > 0): ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="tout_lu">
                <button class="btn btn-secondaire" type="submit">Tout marquer comme lu</button>
            </form>
            <?php endif; ?>
        </header>

        <?php afficher_flash($flash); ?>

        <?php if (!$tableOk): ?>
            <div class="alerte err"><span>La table « messages_contact » n'existe pas. Exécute le fichier <b>sql/10_messages_contact_matricule.sql</b> dans phpMyAdmin.</span></div>
        <?php else: ?>
        <section class="carte">
            <div class="filtres" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
                <a class="btn <?= $filtre === 'tous' ? 'btn-primaire' : 'btn-secondaire' ?>" href="admin_messages.php">Tous (<?= $total ?>)</a>
                <a class="btn <?= $filtre === 'non_lus' ? 'btn-primaire' : 'btn-secondaire' ?>" href="admin_messages.php?filtre=non_lus">Non lus (<?= $nonLus ?>)</a>
            </div>

            <?php if ($voir): ?>
            <div style="border:1px solid var(--bord);border-radius:12px;padding:18px;margin:16px 0;background:#f8fafc">
                <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
                    <div>
                        <b style="font-size:17px"><?= h($voir['sujet'] ?: '(Sans sujet)') ?></b>
                        <div class="sous"><?= h($voir['nom']) ?> · <a href="mailto:<?= h($voir['email']) ?>?subject=<?= rawurlencode('Re: ' . ($voir['sujet'] ?: 'Votre message')) ?>"><?= h($voir['email']) ?></a> · <?= h(date('d/m/Y H:i', strtotime($voir['date_envoi']))) ?></div>
                    </div>
                    <a class="btn btn-primaire" href="mailto:<?= h($voir['email']) ?>?subject=<?= rawurlencode('Re: ' . ($voir['sujet'] ?: 'Votre message')) ?>">Répondre par e-mail</a>
                </div>
                <p style="white-space:pre-wrap;line-height:1.6;margin:14px 0 0"><?= h($voir['message']) ?></p>
            </div>
            <?php endif; ?>

            <div class="tableau">
            <?php if (!$messages): ?>
                <div class="vide"><b><?= $filtre === 'non_lus' ? 'Aucun message non lu' : 'Aucun message pour le moment' ?></b>Les messages de la page « Contact us » apparaîtront ici.</div>
            <?php else: ?>
                <table>
                    <thead><tr><th>Expéditeur</th><th>Sujet</th><th class="col-masquable">Date</th><th>Statut</th><th style="text-align:right">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($messages as $m): ?>
                        <tr style="<?= $m['lu'] ? '' : 'font-weight:600;background:var(--primaire-clair)' ?>">
                            <td><a href="admin_messages.php?voir=<?= (int) $m['id'] ?><?= $filtre === 'non_lus' ? '&amp;filtre=non_lus' : '' ?>"><?= h($m['nom']) ?></a><span class="sous"><?= h($m['email']) ?></span></td>
                            <td><?= h($m['sujet'] ?: '(Sans sujet)') ?><span class="sous"><?= h(mb_strimwidth(preg_replace('/\s+/', ' ', $m['message']), 0, 70, '…')) ?></span></td>
                            <td class="col-masquable"><?= h(date('d/m/Y H:i', strtotime($m['date_envoi']))) ?></td>
                            <td><span class="badge <?= $m['lu'] ? 'inactif' : 'aucun' ?>"><?= $m['lu'] ? 'Lu' : 'Nouveau' ?></span></td>
                            <td>
                                <div class="actions" style="justify-content:flex-end">
                                    <a class="btn btn-secondaire" href="admin_messages.php?voir=<?= (int) $m['id'] ?>">Ouvrir</a>
                                    <?php if ($m['lu']): ?>
                                    <form method="post"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="action" value="non_lu">
                                        <button class="btn btn-secondaire" type="submit" title="Marquer comme non lu">Non lu</button></form>
                                    <?php endif; ?>
                                    <form method="post" onsubmit="return confirm('Supprimer ce message définitivement ?')"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="action" value="supprimer">
                                        <button class="btn btn-danger" type="submit">Supprimer</button></form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            </div>
        </section>
        <?php endif; ?>
<?php bas_page(); ?>
