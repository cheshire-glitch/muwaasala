<?php
// financier_reclamations.php — Réclamations des parents (chauffeur absent) et calcul du remboursement
//   prix par jour = montant du transport ÷ 30   ·   remboursement = prix par jour × jours d'absence
require_once 'financier_commun.php';
require_once 'calcul_remboursement.php';

$statut = (string) ($_GET['statut'] ?? '');
if (!in_array($statut, ['en_attente', 'remboursee', 'rejetee'], true)) { $statut = ''; }
$page = max(1, (int) ($_GET['page'] ?? 1)); $parPage = 20;
$where = $statut ? 'r.statut = ?' : '1=1'; $args = $statut ? [$statut] : [];
$from = "FROM reclamations r JOIN factures f ON f.id = r.facture_id
    JOIN parents pa ON pa.id = r.parent_id JOIN utilisateurs u ON u.id = pa.utilisateur_id
    JOIN eleves e ON e.id = r.eleve_id
    JOIN chauffeurs c ON c.id = r.chauffeur_id JOIN utilisateurs uc ON uc.id = c.utilisateur_id
    LEFT JOIN remboursements rb ON rb.id = r.remboursement_id WHERE $where";
$total = (int) val($pdo, "SELECT COUNT(*) $from", $args);
$off = ($page - 1) * $parPage;
$st = $pdo->prepare("SELECT r.*, f.montant AS montant_facture, f.periode, CONCAT_WS(' ', u.prenom, u.nom) AS parent, CONCAT_WS(' ', e.prenom, e.nom) AS eleve,
    CONCAT_WS(' ', uc.prenom, uc.nom) AS chauffeur, rb.montant AS rembourse, rb.detail_calcul $from
    ORDER BY (r.statut = 'en_attente') DESC, r.id DESC LIMIT " . (int) $parPage . " OFFSET " . (int) $off);
$st->execute($args);
$lignes = $st->fetchAll();

haut_fin('Réclamations', 'financier_reclamations.php');
?>
    <div class="entete-page">
        <div><div class="fil"><a href="financier_dash.php">Tableau de bord</a> › Réclamations</div>
            <h1>Réclamations des parents</h1><p>Chauffeur absent : montant du transport ÷ 30 = prix par jour, × le nombre de jours d'absence = remboursement au parent.</p></div>
    </div>
    <?php afficher_flash(lire_flash()); ?>
    <div class="carte">
        <form class="filtres" method="get">
            <select name="statut" class="<?= $statut ? 'choisi' : '' ?>" onchange="this.form.submit()">
                <option value="">Toutes</option>
                <option value="en_attente" <?= $statut === 'en_attente' ? 'selected' : '' ?>>À traiter</option>
                <option value="remboursee" <?= $statut === 'remboursee' ? 'selected' : '' ?>>Remboursées</option>
                <option value="rejetee" <?= $statut === 'rejetee' ? 'selected' : '' ?>>Rejetées</option>
            </select>
            <?php if ($statut): ?><a class="lien-reset" href="financier_reclamations.php">Réinitialiser</a><?php endif; ?>
        </form>
        <?php if (!$lignes): ?>
            <div class="vide"><?= ico('vide') ?><b>Aucune réclamation</b>Les réclamations envoyées par les parents apparaîtront ici.</div>
        <?php else: ?>
        <div class="tableau"><table>
            <thead><tr><th>Date</th><th>Parent</th><th>Enfant</th><th>Chauffeur</th><th>Jours absent</th><th>Calcul</th><th>Remboursement</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($lignes as $r):
                $calc = calcul_remboursement((float) $r['montant_facture'], (int) $r['jours_absence']); ?>
                <tr>
                    <td class="heure"><?= h(date_fr($r['date_creation'])) ?></td>
                    <td><b><?= h($r['parent']) ?></b></td>
                    <td><?= h($r['eleve']) ?><span class="sous"><?= h(mois_fr($r['periode'])) ?></span></td>
                    <td><?= h($r['chauffeur']) ?></td>
                    <td><b><?= (int) $r['jours_absence'] ?></b> j</td>
                    <td><?= h($r['detail_calcul'] ?: $calc['detail']) ?></td>
                    <td><b><?= h(fdj($r['rembourse'] ?? $calc['montant'])) ?></b></td>
                    <td><?= badge_reclamation($r['statut']) ?></td>
                    <td><?php if ($r['statut'] === 'en_attente'): ?><div class="actions">
                        <form method="post" action="financier_rembourser.php" onsubmit="return confirm('Rembourser <?= h(fdj($calc['montant'])) ?> à <?= h(addslashes($r['parent'])) ?> ?')">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="rembourser"><input type="hidden" name="reclamation_id" value="<?= (int) $r['id'] ?>">
                            <button class="btn btn-primaire" type="submit"><?= ico('retour') ?> Rembourser</button></form>
                        <form method="post" action="financier_rembourser.php" onsubmit="return confirm('Rejeter cette réclamation ?')">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="rejeter"><input type="hidden" name="reclamation_id" value="<?= (int) $r['id'] ?>">
                            <button class="ib rouge" type="submit" title="Rejeter" aria-label="Rejeter"><?= ico('annuler') ?></button></form>
                    </div><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php pager($total, $page, $parPage, array_filter(['statut' => $statut]), 'financier_reclamations.php'); endif; ?>
    </div>
<?php bas_fin();
