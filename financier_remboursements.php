<?php
// financier_remboursements.php — Historique des remboursements + validation des remboursements à faire à la main
require_once 'financier_commun.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifier_csrf()) { flash('err', 'Session expirée, recharge la page.'); }
    elseif (($_POST['action'] ?? '') === 'marquer_fait') {
        $n = $pdo->prepare("UPDATE remboursements SET statut = 'effectue', message = 'Effectué à la main par le financier' WHERE id = ? AND statut = 'a_faire_manuellement'");
        $n->execute([(int) ($_POST['id'] ?? 0)]);
        flash($n->rowCount() ? 'ok' : 'err', $n->rowCount() ? 'Remboursement marqué comme effectué.' : 'Remboursement introuvable ou déjà traité.');
    }
    header('Location: financier_remboursements.php');
    exit;
}

$statut  = (string) ($_GET['statut'] ?? '');
$page    = max(1, (int) ($_GET['page'] ?? 1));
$parPage = 20;
$where = '1=1'; $args = [];
if (in_array($statut, ['en_cours', 'effectue', 'a_faire_manuellement', 'echoue'], true)) { $where = 'r.statut = ?'; $args[] = $statut; } else { $statut = ''; }
$from = "FROM remboursements r JOIN paiements p ON p.id = r.paiement_id JOIN parents pa ON pa.id = p.parent_id JOIN utilisateurs u ON u.id = pa.utilisateur_id
         JOIN factures f ON f.id = p.facture_id JOIN eleves e ON e.id = f.eleve_id LEFT JOIN utilisateurs fin ON fin.id = r.financier_id WHERE $where";
$total = (int) val($pdo, "SELECT COUNT(*) $from", $args);
$off = ($page - 1) * $parPage;
$st = $pdo->prepare("SELECT r.*, p.reference, p.methode, p.reference, CONCAT_WS(' ', u.prenom, u.nom) AS parent, CONCAT_WS(' ', e.prenom, e.nom) AS eleve,
    CONCAT_WS(' ', fin.prenom, fin.nom) AS par $from ORDER BY r.id DESC LIMIT " . (int) $parPage . " OFFSET " . (int) $off);
$st->execute($args);
$lignes = $st->fetchAll();

haut_fin('Remboursements', 'financier_remboursements.php');
?>
    <div class="entete-page">
        <div><div class="fil"><a href="financier_dash.php">Tableau de bord</a> › Remboursements</div>
            <h1>Remboursements</h1><p>Historique, avec le calcul utilisé pour chacun.</p></div>
    </div>
    <?php afficher_flash(lire_flash()); ?>
    <div class="carte">
        <form class="filtres" method="get">
            <select name="statut" class="<?= $statut ? 'choisi' : '' ?>" onchange="this.form.submit()">
                <option value="">Tous les statuts</option>
                <?php foreach (['a_faire_manuellement' => 'À envoyer', 'en_cours' => 'En cours', 'effectue' => 'Effectués', 'echoue' => 'Échoués'] as $k => $l): ?>
                    <option value="<?= $k ?>" <?= $statut === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
            </select>
            <?php if ($statut): ?><a class="lien-reset" href="financier_remboursements.php">Réinitialiser</a><?php endif; ?>
        </form>
        <?php if (!$lignes): ?>
            <div class="vide"><?= ico('vide') ?><b>Aucun remboursement</b>Les remboursements faits depuis la page Paiements apparaîtront ici.</div>
        <?php else: ?>
        <div class="tableau"><table>
            <thead><tr><th>Date</th><th>Parent</th><th>Élève</th><th>Montant</th><th>Motif et calcul</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($lignes as $r): ?>
                <tr>
                    <td class="heure"><?= h(date_fr($r['date_creation'])) ?><span class="sous">par <?= h($r['par']) ?></span></td>
                    <td><b><?= h($r['parent']) ?></b><span class="sous">Rembourser sur : <?= h($r['libelle'] ?: nom_methode($r['methode'])) ?></span></td>
                    <td><?= h($r['eleve']) ?></td><td><b><?= h(fdj($r['montant'])) ?></b></td>
                    <td><?= h($r['motif']) ?><span class="sous"><?= h($r['detail_calcul']) ?></span></td>
                    <td><?= badge_remboursement($r['statut']) ?><?php if ($r['statut'] === 'echoue' && $r['message']): ?><span class="sous"><?= h($r['message']) ?></span><?php endif; ?></td>
                    <td><?php if ($r['statut'] === 'a_faire_manuellement'): ?><div class="actions"><form method="post" onsubmit="return confirm('Confirmer que tu as bien envoyé cet argent au parent ?')">
                        <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="marquer_fait"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button class="btn btn-secondaire" type="submit"><?= ico('coche') ?> C'est fait</button></form></div><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php pager($total, $page, $parPage, array_filter(['statut' => $statut]), 'financier_remboursements.php'); endif; ?>
    </div>
<?php bas_fin();
