<?php
// financier_factures.php — Liste des factures + génération des factures du mois pour les élèves transportés
require_once 'financier_commun.php';

// ===== Actions (POST) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifier_csrf()) { flash('err', 'Session expirée, recharge la page.'); header('Location: financier_factures.php'); exit; }
    $action = $_POST['action'] ?? '';

    if ($action === 'generer') {
        $periode = (string) ($_POST['periode'] ?? '');
        $montant = (float) str_replace([' ', ','], ['', '.'], (string) ($_POST['montant'] ?? '0'));
        $echeance = (string) ($_POST['echeance'] ?? '');
        $dEch = DateTime::createFromFormat('Y-m-d', $echeance);
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode))        { flash('err', 'Mois invalide.'); }
        elseif ($montant <= 0 || $montant > 10000000)                   { flash('err', 'Le montant par élève doit être supérieur à 0.'); }
        elseif (!$dEch || $dEch->format('Y-m-d') !== $echeance)         { flash('err', "Date d'échéance invalide."); }
        else {
            // Un élève actif, affecté à un itinéraire, avec un parent rattaché → une facture (jamais deux pour le même mois)
            $eleves = $pdo->query("
                SELECT e.id AS eleve_id, e.prenom, e.nom, MIN(pe.parent_id) AS parent_id
                FROM eleves e
                JOIN affectations_eleves a ON a.eleve_id = e.id
                JOIN parent_eleve pe ON pe.eleve_id = e.id
                WHERE e.actif = 1 GROUP BY e.id, e.prenom, e.nom")->fetchAll();
            $ins = $pdo->prepare('INSERT IGNORE INTO factures (parent_id, eleve_id, periode, libelle, montant, date_echeance, statut, date_creation) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $crees = 0;
            foreach ($eleves as $e) {
                $ins->execute([$e['parent_id'], $e['eleve_id'], $periode, 'Transport scolaire · ' . mois_fr($periode) . ' · ' . trim($e['prenom'] . ' ' . $e['nom']),
                               round($montant, 2), $echeance, 'impayee', date('Y-m-d H:i:s')]);
                $crees += $ins->rowCount();
            }
            $deja = count($eleves) - $crees;
            flash('ok', "$crees facture" . ($crees > 1 ? 's' : '') . ' créée' . ($crees > 1 ? 's' : '') . ' pour ' . mois_fr($periode)
                . ($deja > 0 ? " ($deja existaient déjà)." : '.'));
        }
    } elseif ($action === 'annuler') {
        $id = (int) ($_POST['id'] ?? 0);
        // On n'annule qu'une facture impayée et sans paiement en cours
        $n = $pdo->prepare("UPDATE factures SET statut = 'annulee' WHERE id = ? AND statut = 'impayee'
                            AND NOT EXISTS (SELECT 1 FROM paiements p WHERE p.facture_id = factures.id AND p.statut = 'en_attente')");
        $n->execute([$id]);
        flash($n->rowCount() ? 'ok' : 'err', $n->rowCount() ? 'Facture annulée.' : "Impossible d'annuler : facture déjà payée ou paiement en cours.");
    }
    header('Location: financier_factures.php');
    exit;
}

// ===== Filtres =====
$q       = trim((string) ($_GET['q'] ?? ''));
$periode = (string) ($_GET['periode'] ?? '');
$statut  = (string) ($_GET['statut'] ?? '');
$page    = max(1, (int) ($_GET['page'] ?? 1));
$parPage = 20;
$where = ['1=1']; $args = [];
if ($q !== '')       { $where[] = '(u.nom LIKE ? OR u.prenom LIKE ? OR e.nom LIKE ? OR e.prenom LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%", "%$q%"); }
if (preg_match('/^\d{4}-\d{2}$/', $periode)) { $where[] = 'f.periode = ?'; $args[] = $periode; } else { $periode = ''; }
if (in_array($statut, ['impayee', 'payee', 'annulee'], true)) { $where[] = 'f.statut = ?'; $args[] = $statut; } else { $statut = ''; }
$cond = implode(' AND ', $where);
$from = "FROM factures f JOIN eleves e ON e.id = f.eleve_id JOIN parents pa ON pa.id = f.parent_id JOIN utilisateurs u ON u.id = pa.utilisateur_id WHERE $cond";

$total = (int) val($pdo, "SELECT COUNT(*) $from", $args);
$somme = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN f.statut='impayee' THEN f.montant END),0) AS due, COALESCE(SUM(CASE WHEN f.statut='payee' THEN f.montant END),0) AS payee $from");
$somme->execute($args); $somme = $somme->fetch();
$off = ($page - 1) * $parPage;
$st = $pdo->prepare("SELECT f.*, CONCAT_WS(' ', u.prenom, u.nom) AS parent, CONCAT_WS(' ', e.prenom, e.nom) AS eleve $from ORDER BY f.periode DESC, f.id DESC LIMIT " . (int) $parPage . " OFFSET " . (int) $off);
$st->execute($args);
$factures = $st->fetchAll();

haut_fin('Factures', 'financier_factures.php');
?>
    <div class="entete-page">
        <div><div class="fil"><a href="financier_dash.php">Tableau de bord</a> › Factures</div>
            <h1>Factures</h1><p>Les frais de transport de chaque élève, adressés au parent.</p></div>
        <button class="btn btn-primaire" type="button" onclick="document.getElementById('modalGen').classList.add('ouvert')"><?= ico('plus') ?> Générer les factures du mois</button>
    </div>
    <?php afficher_flash(lire_flash()); ?>

    <section class="kpis" style="grid-template-columns:repeat(2,minmax(0,1fr))">
        <div class="kpi"><div class="pic orange"><?= ico('facture') ?></div><div><strong><?= fdj($somme['due']) ?></strong><span>À encaisser (filtre actuel)</span></div></div>
        <div class="kpi"><div class="pic vert"><?= ico('coche') ?></div><div><strong><?= fdj($somme['payee']) ?></strong><span>Déjà payé (filtre actuel)</span></div></div>
    </section>

    <div class="carte">
        <form class="filtres" method="get">
            <div class="recherche"><?= ico('chercher') ?><input name="q" placeholder="Rechercher un parent ou un élève" value="<?= h($q) ?>"></div>
            <input type="month" name="periode" value="<?= h($periode) ?>" class="<?= $periode ? 'choisi' : '' ?>">
            <select name="statut" class="<?= $statut ? 'choisi' : '' ?>">
                <option value="">Tous les statuts</option>
                <option value="impayee" <?= $statut === 'impayee' ? 'selected' : '' ?>>Impayées</option>
                <option value="payee" <?= $statut === 'payee' ? 'selected' : '' ?>>Payées</option>
                <option value="annulee" <?= $statut === 'annulee' ? 'selected' : '' ?>>Annulées</option>
            </select>
            <button class="btn btn-secondaire" type="submit">Filtrer</button>
            <?php if ($q || $periode || $statut): ?><a class="lien-reset" href="financier_factures.php">Réinitialiser</a><?php endif; ?>
        </form>
        <?php if (!$factures): ?>
            <div class="vide"><?= ico('vide') ?><b>Aucune facture</b>Clique sur « Générer les factures du mois » pour commencer.</div>
        <?php else: ?>
        <div class="tableau"><table>
            <thead><tr><th>Élève</th><th>Parent</th><th>Mois</th><th>Montant</th><th>Échéance</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($factures as $f): ?>
                <tr class="<?= $f['statut'] === 'annulee' ? 'inactif' : '' ?>">
                    <td><b><?= h($f['eleve']) ?></b></td><td><?= h($f['parent']) ?></td><td><?= h(mois_fr($f['periode'])) ?></td>
                    <td><b><?= h(fdj($f['montant'])) ?></b></td><td class="heure"><?= h(date('d/m/Y', strtotime($f['date_echeance']))) ?></td>
                    <td><?= badge_facture($f['statut']) ?></td>
                    <td><?php if ($f['statut'] === 'impayee'): ?>
                        <div class="actions"><form method="post" onsubmit="return confirm('Annuler cette facture ?')">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="annuler"><input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                            <button class="ib rouge" title="Annuler la facture" aria-label="Annuler la facture"><?= ico('annuler') ?></button></form></div>
                    <?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php pager($total, $page, $parPage, array_filter(['q' => $q, 'periode' => $periode, 'statut' => $statut]), 'financier_factures.php'); endif; ?>
    </div>

    <!-- Fenêtre : générer les factures -->
    <div class="modal-fond" id="modalGen" onclick="if(event.target===this)this.classList.remove('ouvert')">
        <form class="modal" method="post">
            <div class="pic orange" style="background:var(--primaire-clair);color:var(--primaire)"><?= ico('facture') ?></div>
            <h2>Générer les factures</h2>
            <p>Une facture par élève actif affecté à un itinéraire. Celles qui existent déjà pour ce mois ne sont pas recréées.</p>
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="generer">
            <div class="champ" style="margin-top:14px"><label for="gP">Mois</label><input id="gP" type="month" name="periode" required value="<?= date('Y-m') ?>"></div>
            <div class="champ" style="margin-top:12px"><label for="gM">Montant par élève (<?= h(DEVISE) ?>)</label><input id="gM" name="montant" inputmode="decimal" required placeholder="Ex. : 5000"></div>
            <div class="champ" style="margin-top:12px"><label for="gE">Date limite de paiement</label><input id="gE" type="date" name="echeance" required value="<?= date('Y-m-t') ?>"></div>
            <div class="boutons"><button type="button" class="btn btn-secondaire" onclick="document.getElementById('modalGen').classList.remove('ouvert')">Annuler</button>
                <button class="btn btn-primaire" type="submit">Générer</button></div>
        </form>
    </div>
<?php bas_fin();
