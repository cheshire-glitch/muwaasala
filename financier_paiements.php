<?php
// financier_paiements.php — Paiements des parents (carte · Waafi · D-Money · CAC Pay · espèces) : vérification et validation
require_once 'financier_commun.php';

// Valider ou refuser un paiement « à vérifier » (après contrôle du SMS / du reçu / de l'argent reçu)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifier_csrf()) { flash('err', 'Session expirée, recharge la page.'); }
    else {
        $ok   = ($_POST['resultat'] ?? '') === 'reussi';
        $fait = finaliser_paiement($pdo, (string) ($_POST['reference'] ?? ''), $ok, null, $ok ? 'Validé par le financier' : 'Refusé par le financier');
        flash($fait ? 'ok' : 'err', $fait ? ($ok ? 'Paiement validé : la facture est payée.' : 'Paiement refusé : la facture reste à payer.') : 'Ce paiement a déjà été traité.');
    }
    header('Location: financier_paiements.php');
    exit;
}

$q       = trim((string) ($_GET['q'] ?? ''));
$statut  = (string) ($_GET['statut'] ?? '');
$methode = (string) ($_GET['methode'] ?? '');
$page    = max(1, (int) ($_GET['page'] ?? 1));
$parPage = 20;
$where = ['1=1']; $args = [];
if ($q !== '') { $where[] = '(u.nom LIKE ? OR u.prenom LIKE ? OR e.nom LIKE ? OR e.prenom LIKE ? OR p.reference LIKE ? OR p.reference_client LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%", "%$q%", "%$q%", "%$q%"); }
if (in_array($statut, ['en_attente', 'reussi', 'echoue', 'rembourse_partiel', 'rembourse'], true)) { $where[] = 'p.statut = ?'; $args[] = $statut; } else { $statut = ''; }
if (in_array($methode, ['carte', 'waafi', 'dmoney', 'cacpay', 'especes'], true)) { $where[] = 'p.methode = ?'; $args[] = $methode; } else { $methode = ''; }
$from = 'FROM paiements p JOIN parents pa ON pa.id = p.parent_id JOIN utilisateurs u ON u.id = pa.utilisateur_id
         JOIN factures f ON f.id = p.facture_id JOIN eleves e ON e.id = f.eleve_id WHERE ' . implode(' AND ', $where);

$total = (int) val($pdo, "SELECT COUNT(*) $from", $args);
$off = ($page - 1) * $parPage;
$st = $pdo->prepare("SELECT p.*, f.periode, CONCAT_WS(' ', u.prenom, u.nom) AS parent, CONCAT_WS(' ', e.prenom, e.nom) AS eleve,
    COALESCE((SELECT SUM(r.montant) FROM remboursements r WHERE r.paiement_id = p.id AND r.statut IN ('en_cours','effectue','a_faire_manuellement')), 0) AS rembourse
    $from ORDER BY (p.statut = 'en_attente') DESC, p.id DESC LIMIT " . (int) $parPage . " OFFSET " . (int) $off);
$st->execute($args);
$paiements = $st->fetchAll();

haut_fin('Paiements', 'financier_paiements.php');
?>
    <div class="entete-page">
        <div><div class="fil"><a href="financier_dash.php">Tableau de bord</a> › Paiements</div>
            <h1>Paiements</h1><p>Vérifie chaque paiement « à vérifier » (référence SMS, reçu, argent reçu) puis valide-le.</p></div>
    </div>
    <?php afficher_flash(lire_flash()); ?>

    <div class="carte">
        <form class="filtres" method="get">
            <div class="recherche"><?= ico('chercher') ?><input name="q" placeholder="Parent, élève, référence…" value="<?= h($q) ?>"></div>
            <select name="statut" class="<?= $statut ? 'choisi' : '' ?>">
                <option value="">Tous les statuts</option>
                <?php foreach (['en_attente' => 'À vérifier', 'reussi' => 'Validés', 'echoue' => 'Refusés', 'rembourse_partiel' => 'Remboursés en partie', 'rembourse' => 'Remboursés'] as $k => $l): ?>
                    <option value="<?= $k ?>" <?= $statut === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
            </select>
            <select name="methode" class="<?= $methode ? 'choisi' : '' ?>">
                <option value="">Tous les moyens</option>
                <?php foreach (['carte', 'waafi', 'dmoney', 'cacpay', 'especes'] as $k): ?>
                    <option value="<?= $k ?>" <?= $methode === $k ? 'selected' : '' ?>><?= h(nom_methode($k)) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-secondaire" type="submit">Filtrer</button>
            <?php if ($q || $statut || $methode): ?><a class="lien-reset" href="financier_paiements.php">Réinitialiser</a><?php endif; ?>
        </form>
        <?php if (!$paiements): ?>
            <div class="vide"><?= ico('vide') ?><b>Aucun paiement</b>Les paiements des parents apparaîtront ici.</div>
        <?php else: ?>
        <div class="tableau"><table>
            <thead><tr><th>Date</th><th>Parent</th><th>Élève</th><th>Moyen de paiement</th><th>Montant</th><th>Remboursé</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($paiements as $p): ?>
                <tr>
                    <td class="heure"><?= h(date_fr($p['date_paiement'] ?: $p['date_creation'])) ?></td>
                    <td><b><?= h($p['parent']) ?></b><span class="sous"><?= h($p['reference']) ?></span></td>
                    <td><?= h($p['eleve']) ?><span class="sous"><?= h(mois_fr($p['periode'])) ?></span></td>
                    <td><?= h($p['libelle'] ?: nom_methode($p['methode'])) ?><?php if ($p['reference_client']): ?><span class="sous">Réf. SMS : <?= h($p['reference_client']) ?></span><?php endif; ?></td>
                    <td><b><?= h(fdj($p['montant'])) ?></b></td>
                    <td><?= (float) $p['rembourse'] > 0 ? h(fdj($p['rembourse'])) : '—' ?></td>
                    <td><?= badge_paiement($p['statut']) ?></td>
                    <td><?php if ($p['statut'] === 'en_attente'): ?><div class="actions">
                        <?php foreach (['reussi' => ['coche', 'Valider : argent bien reçu', 'vert', "Tu as vérifié que l’argent est bien reçu ?"], 'echoue' => ['annuler', 'Refuser : rien reçu', 'rouge', "Refuser ce paiement ?"]] as $res => [$ic, $tip, $cl, $conf]): ?>
                        <form method="post" onsubmit="return confirm('<?= h($conf) ?>')">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="reference" value="<?= h($p['reference']) ?>"><input type="hidden" name="resultat" value="<?= $res ?>">
                            <button class="ib <?= $cl ?>" title="<?= h($tip) ?>" aria-label="<?= h($tip) ?>"><?= ico($ic) ?></button></form>
                        <?php endforeach; ?></div><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php pager($total, $page, $parPage, array_filter(['q' => $q, 'statut' => $statut, 'methode' => $methode]), 'financier_paiements.php'); endif; ?>
    </div>
<?php bas_fin();
