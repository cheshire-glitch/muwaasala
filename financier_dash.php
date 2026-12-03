<?php
// financier_dash.php — Tableau de bord du financier :
// graphiques avancés, paiements à valider directement depuis le tableau de bord,
// et remboursement automatique selon le calcul dès validation de la réclamation
require_once 'financier_commun.php';
require_once 'calcul_remboursement.php';

// Action rapide depuis le tableau de bord : valider ou refuser un paiement « en_attente »
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action_dash'] ?? '') === 'valider_paiement') {
    if (!verifier_csrf()) {
        flash('err', 'Session expirée, recharge la page.');
    } else {
        $ok   = ($_POST['resultat'] ?? '') === 'reussi';
        $fait = finaliser_paiement($pdo, (string) ($_POST['reference'] ?? ''), $ok, null, $ok ? 'Validé par le financier depuis le tableau de bord' : 'Refusé par le financier depuis le tableau de bord');
        flash($fait ? 'ok' : 'err', $fait ? ($ok ? 'Paiement validé : la facture est désormais marquée payée.' : 'Paiement refusé : la facture reste à payer.') : 'Ce paiement a déjà été traité.');
    }
    header('Location: financier_dash.php');
    exit;
}

$debutMois = date('Y-m-01');
$debutSuiv = date('Y-m-01', strtotime('+1 month', strtotime($debutMois)));
$periode   = date('Y-m');
$encStat   = "('reussi','rembourse_partiel','rembourse')";
$remStat   = "('effectue','a_faire_manuellement')";

// KPIs principaux
$encaisse  = (float) val($pdo, "SELECT COALESCE(SUM(montant),0) FROM paiements WHERE statut IN $encStat AND date_paiement >= ? AND date_paiement < ?", [$debutMois, $debutSuiv]);
$rembourse = (float) val($pdo, "SELECT COALESCE(SUM(montant),0) FROM remboursements WHERE statut IN $remStat AND date_creation >= ? AND date_creation < ?", [$debutMois, $debutSuiv]);
$netMois   = max(0.0, $encaisse - $rembourse);
$impaye    = $pdo->query("SELECT COUNT(*) AS n, COALESCE(SUM(montant),0) AS total FROM factures WHERE statut = 'impayee'")->fetch();
$du = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN statut='payee' THEN montant END),0) AS paye, COALESCE(SUM(CASE WHEN statut IN ('payee','impayee') THEN montant END),0) AS total FROM factures WHERE periode = ?");
$du->execute([$periode]);
$du = $du->fetch();
$taux = (float) $du['total'] > 0 ? round(100 * $du['paye'] / $du['total']) : 0;

$a_verifier = (int) val($pdo, "SELECT COUNT(*) FROM paiements WHERE statut = 'en_attente'");
$a_traiter  = (int) val($pdo, "SELECT COUNT(*) FROM reclamations WHERE statut = 'en_attente'");
$a_envoyer  = (int) val($pdo, "SELECT COUNT(*) FROM remboursements WHERE statut = 'a_faire_manuellement'");

// 1) Évolution sur 6 derniers mois : Encaissé, Remboursé, Net & Taux de recouvrement (%)
$labels = []; $serie_enc = []; $serie_rem = []; $serie_net = []; $serie_taux = [];
for ($i = 5; $i >= 0; $i--) {
    $d1  = date('Y-m-01', strtotime("-$i month", strtotime($debutMois)));
    $d2  = date('Y-m-01', strtotime('+1 month', strtotime($d1)));
    $ym  = substr($d1, 0, 7);
    $labels[] = ucfirst(mb_substr(mois_fr($ym), 0, 4)) . '.';

    $eM = (float) val($pdo, "SELECT COALESCE(SUM(montant),0) FROM paiements WHERE statut IN $encStat AND date_paiement >= ? AND date_paiement < ?", [$d1, $d2]);
    $rM = (float) val($pdo, "SELECT COALESCE(SUM(montant),0) FROM remboursements WHERE statut IN $remStat AND date_creation >= ? AND date_creation < ?", [$d1, $d2]);
    $serie_enc[] = $eM;
    $serie_rem[] = $rM;
    $serie_net[] = max(0.0, $eM - $rM);

    $stT = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN statut='payee' THEN montant END),0) AS p, COALESCE(SUM(CASE WHEN statut IN ('payee','impayee') THEN montant END),0) AS t FROM factures WHERE periode = ?");
    $stT->execute([$ym]);
    $rowT = $stT->fetch();
    $serie_taux[] = (float) $rowT['t'] > 0 ? round(100 * $rowT['p'] / $rowT['t'], 1) : 0;
}

// 2) Répartition par moyen de paiement
$methodes = ['carte' => 0.0, 'waafi' => 0.0, 'dmoney' => 0.0, 'cacpay' => 0.0, 'especes' => 0.0];
foreach ($pdo->query("SELECT methode, SUM(montant) AS t FROM paiements WHERE statut IN $encStat GROUP BY methode") as $r) {
    $methodes[$r['methode']] = (float) $r['t'];
}

// 3) Répartition des factures (Payées vs Impayées vs Annulées)
$statuts_fact = ['payee' => 0.0, 'impayee' => 0.0, 'annulee' => 0.0];
foreach ($pdo->query("SELECT statut, COALESCE(SUM(montant),0) AS t FROM factures GROUP BY statut") as $r) {
    if (isset($statuts_fact[$r['statut']])) {
        $statuts_fact[$r['statut']] = (float) $r['t'];
    }
}

// 4) Encaissements journaliers sur les 14 derniers jours
$jours_labels = []; $jours_enc = [];
$brut_jours = [];
foreach ($pdo->query("SELECT DATE(date_paiement) AS d, COALESCE(SUM(montant),0) AS t FROM paiements WHERE statut IN $encStat AND date_paiement >= CURDATE() - INTERVAL 13 DAY GROUP BY DATE(date_paiement)") as $r) {
    $brut_jours[$r['d']] = (float) $r['t'];
}
for ($i = 13; $i >= 0; $i--) {
    $ts = strtotime("-$i day");
    $jours_labels[] = date('d/m', $ts);
    $jours_enc[]    = $brut_jours[date('Y-m-d', $ts)] ?? 0.0;
}

// Liste des paiements à valider (statut = 'en_attente')
$paiements_a_valider = $pdo->query("
    SELECT p.id, p.montant, p.methode, p.libelle, p.reference, p.reference_client, p.date_creation,
           CONCAT_WS(' ', u.prenom, u.nom) AS parent, CONCAT_WS(' ', e.prenom, e.nom) AS eleve, f.periode
    FROM paiements p
    JOIN parents pa ON pa.id = p.parent_id JOIN utilisateurs u ON u.id = pa.utilisateur_id
    JOIN factures f ON f.id = p.facture_id JOIN eleves e ON e.id = f.eleve_id
    WHERE p.statut = 'en_attente'
    ORDER BY p.id ASC LIMIT 10")->fetchAll();

// Réclamations en attente avec bouton de validation (remboursement automatique selon le calcul)
$reclam = $pdo->query("SELECT r.id, r.jours_absence, r.date_creation, f.montant AS montant_facture, f.periode,
        CONCAT_WS(' ', u.prenom, u.nom) AS parent, CONCAT_WS(' ', e.prenom, e.nom) AS eleve, CONCAT_WS(' ', uc.prenom, uc.nom) AS chauffeur
    FROM reclamations r JOIN factures f ON f.id = r.facture_id JOIN parents pa ON pa.id = r.parent_id JOIN utilisateurs u ON u.id = pa.utilisateur_id
    JOIN eleves e ON e.id = r.eleve_id JOIN chauffeurs c ON c.id = r.chauffeur_id JOIN utilisateurs uc ON uc.id = c.utilisateur_id
    WHERE r.statut = 'en_attente' ORDER BY r.id ASC LIMIT 8")->fetchAll();

// Chauffeurs les plus signalés
$signales = $pdo->query("SELECT CONCAT_WS(' ', uc.prenom, uc.nom) AS chauffeur, COUNT(*) AS nb, SUM(r.jours_absence) AS jours,
        COALESCE(SUM(rb.montant), 0) AS rembourse
    FROM reclamations r JOIN chauffeurs c ON c.id = r.chauffeur_id JOIN utilisateurs uc ON uc.id = c.utilisateur_id
    LEFT JOIN remboursements rb ON rb.id = r.remboursement_id AND rb.statut IN ('effectue','a_faire_manuellement')
    WHERE r.statut <> 'rejetee' GROUP BY r.chauffeur_id, uc.prenom, uc.nom ORDER BY jours DESC LIMIT 5")->fetchAll();

// Derniers paiements traités
$derniers = $pdo->query("
    SELECT p.id, p.montant, p.methode, p.libelle, p.reference, p.statut, p.date_creation,
           CONCAT_WS(' ', u.prenom, u.nom) AS parent, CONCAT_WS(' ', e.prenom, e.nom) AS eleve, f.periode
    FROM paiements p
    JOIN parents pa ON pa.id = p.parent_id JOIN utilisateurs u ON u.id = pa.utilisateur_id
    JOIN factures f ON f.id = p.facture_id JOIN eleves e ON e.id = f.eleve_id
    ORDER BY p.id DESC LIMIT 6")->fetchAll();

$jours = ['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'];
haut_fin('Tableau de bord financier', 'financier_dash.php');
?>
<style>
    /* ===== Version compacte : tout est réduit pour un affichage plus dense ===== */
    .espace-fin, main, .contenu { font-size: 13px; }

    /* En-tête de page plus petit */
    .entete-page { margin-bottom: 16px; }
    .entete-page h1 { font-size: 20px; margin: 2px 0; }
    .entete-page .fil { font-size: 12px; }
    .entete-page p { font-size: 12px; margin: 2px 0 0; }

    /* KPIs compacts */
    .kpis { gap: 12px; margin-bottom: 18px; }
    .kpi { padding: 12px 14px; gap: 10px; }
    .kpi .pic { width: 38px; height: 38px; }
    .kpi .pic svg { width: 18px; height: 18px; }
    .kpi strong { font-size: 17px; }
    .kpi span { font-size: 11px; }

    /* Cartes et blocs plus serrés */
    .carte { margin-bottom: 16px; }
    .entete-bloc { padding: 10px 14px; }
    .entete-bloc b { font-size: 13px; }
    .btn-sm { padding: 5px 9px; font-size: 12px; border-radius: 6px; }
    .pill-compteur { font-size: 11px; padding: 1px 7px; }

    /* Tableaux compacts */
    .tableau table { font-size: 12px; }
    .tableau th { padding: 7px 10px; font-size: 11px; }
    .tableau td { padding: 7px 10px; }
    .tableau .sous, .tableau .heure { font-size: 11px; }

    /* ===== Graphiques ===== */
    .grille-graph-2 { display: grid; grid-template-columns: 2fr 1fr; gap: 14px; margin-bottom: 16px; }
    .grille-graph-eq { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 18px; }
    .carte-graph { padding: 14px; display: flex; flex-direction: column; }
    .entete-graph { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin-bottom: 10px; }
    .entete-graph b { font-size: 13px; color: var(--texte); }
    .entete-graph small { color: var(--texte-3); font-size: 11px; }
    .zone-canvas { position: relative; height: 200px; width: 100%; }
    .zone-canvas-sm { position: relative; height: 170px; width: 100%; }
    .carte-action-urgente { border-left: 4px solid var(--primaire); margin-bottom: 18px; }
    .carte-reclam-urgente { border-left: 4px solid var(--orange); margin-bottom: 18px; }
    .entete-bloc b { display: flex; align-items: center; gap: 8px; }
    .pill-compteur { background: var(--primaire); color: #fff; font-weight: 700; border-radius: 999px; }
    .pill-compteur.orange { background: var(--orange); }
    .btn-succes { background: var(--vert); color: #fff; box-shadow: 0 1px 2px rgba(5,150,105,.25); }
    .btn-succes:hover { background: #047857; }
    .formule-box { font-size: 11px; color: var(--texte-2); background: var(--gris-fond); padding: 3px 7px; border-radius: 6px; display: inline-block; }
    @media (max-width: 1024px) {
        .grille-graph-2, .grille-graph-eq { grid-template-columns: 1fr; }
    }
</style>

    <div class="entete-page">
        <div>
            <div class="fil">Espace financier</div>
            <h1>Bonjour <?= h($_SESSION['prenom'] ?: $_SESSION['nom']) ?></h1>
            <p><?= ucfirst($jours[(int) date('w')]) . ' ' . date('d/m/Y') ?> · pilotage financier de <?= h(mois_fr($periode)) ?></p>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <a class="btn btn-secondaire" href="financier_paiements.php?statut=en_attente"><?= ico('carte') ?> Paiements (<?= $a_verifier ?>)</a>
            <a class="btn btn-primaire" href="financier_factures.php"><?= ico('plus') ?> Générer les factures</a>
        </div>
    </div>

    <?php afficher_flash(lire_flash()); ?>

    <?php if ($a_envoyer > 0): ?>
        <div class="alerte avert"><?= ico('retour') ?><span><b><?= $a_envoyer ?> remboursement<?= $a_envoyer > 1 ? 's' : '' ?> validé<?= $a_envoyer > 1 ? 's' : '' ?></b> à envoyer aux parents.</span>
            <a class="btn btn-secondaire btn-sm" href="financier_remboursements.php?statut=a_faire_manuellement">Confirmer l'envoi</a></div>
    <?php endif; ?>

    <!-- KPIs principaux -->
    <section class="kpis">
        <div class="kpi"><div class="pic vert"><?= ico('carte') ?></div><div><strong><?= fdj($encaisse) ?></strong><span>Encaissé ce mois</span></div></div>
        <div class="kpi"><div class="pic orange"><?= ico('retour') ?></div><div><strong><?= fdj($rembourse) ?></strong><span>Remboursé ce mois</span></div></div>
        <div class="kpi"><div class="pic bleu"><?= ico('piece') ?></div><div><strong><?= fdj($netMois) ?></strong><span>Solde net du mois</span></div></div>
        <div class="kpi"><div class="pic gris"><?= ico('coche') ?></div><div><strong><?= $taux ?> %</strong><span>Recouvrement (<?= fdj($impaye['total']) ?> impayés)</span></div></div>
    </section>

    <!-- 1. LISTE DES PAIEMENTS À VALIDER DIRECTEMENT SUR LE TABLEAU DE BORD -->
    <div class="carte carte-action-urgente">
        <div class="entete-bloc">
            <b><?= ico('carte') ?> Paiements à valider <span class="pill-compteur"><?= $a_verifier ?></span></b>
            <a href="financier_paiements.php?statut=en_attente" style="font-size:12px;font-weight:600;color:var(--primaire);text-decoration:none">Voir toute la liste →</a>
        </div>
        <?php if (!$paiements_a_valider): ?>
            <div class="vide" style="padding:20px 16px"><?= ico('coche') ?><b>Tous les paiements sont validés</b>Aucun paiement en attente de vérification.</div>
        <?php else: ?>
        <div class="tableau"><table>
            <thead><tr><th>Date</th><th>Parent & Réf.</th><th>Élève / Période</th><th>Moyen & Réf. SMS</th><th>Montant</th><th style="text-align:right">Validation</th></tr></thead>
            <tbody>
            <?php foreach ($paiements_a_valider as $p): ?>
                <tr>
                    <td class="heure"><?= h(date_fr($p['date_creation'])) ?></td>
                    <td><b><?= h($p['parent']) ?></b><span class="sous"><?= h($p['reference']) ?></span></td>
                    <td><?= h($p['eleve']) ?><span class="sous"><?= h(mois_fr($p['periode'])) ?></span></td>
                    <td>
                        <?= h($p['libelle'] ?: nom_methode($p['methode'])) ?>
                        <?php if ($p['reference_client']): ?><span class="sous">Réf. SMS : <b><?= h($p['reference_client']) ?></b></span><?php endif; ?>
                    </td>
                    <td><b style="font-size:14px;color:var(--texte)"><?= h(fdj($p['montant'])) ?></b></td>
                    <td>
                        <div class="actions">
                            <form method="post" onsubmit="return confirm('Confirmer la validation de ce paiement de <?= h(addslashes(fdj($p['montant']))) ?> ?')">
                                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                <input type="hidden" name="action_dash" value="valider_paiement">
                                <input type="hidden" name="reference" value="<?= h($p['reference']) ?>">
                                <input type="hidden" name="resultat" value="reussi">
                                <button class="btn btn-succes btn-sm" type="submit"><?= ico('coche') ?> Valider</button>
                            </form>
                            <form method="post" onsubmit="return confirm('Refuser ce paiement (argent non reçu) ?')">
                                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                <input type="hidden" name="action_dash" value="valider_paiement">
                                <input type="hidden" name="reference" value="<?= h($p['reference']) ?>">
                                <input type="hidden" name="resultat" value="echoue">
                                <button class="ib rouge" type="submit" title="Refuser ce paiement" aria-label="Refuser"><?= ico('annuler') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </div>

    <!-- 2. RÉCLAMATIONS / PLAINTES À VALIDER -> REMBOURSEMENT AUTOMATIQUE SELON LE CALCUL -->
    <div class="carte carte-reclam-urgente">
        <div class="entete-bloc">
            <b><?= ico('plainte') ?> Réclamations des parents à valider (remboursement automatique selon le calcul) <span class="pill-compteur orange"><?= $a_traiter ?></span></b>
            <a href="financier_reclamations.php" style="font-size:12px;font-weight:600;color:var(--orange);text-decoration:none">Historique complet →</a>
        </div>
        <?php if (!$reclam): ?>
            <div class="vide" style="padding:20px 16px"><?= ico('coche') ?><b>Aucune plainte en attente</b>Toutes les réclamations ont été traitées.</div>
        <?php else: ?>
        <div class="tableau"><table>
            <thead><tr><th>Parent</th><th>Enfant / Période</th><th>Chauffeur signalé</th><th>Absence</th><th>Formule de calcul</th><th>À rembourser</th><th style="text-align:right">Action</th></tr></thead>
            <tbody>
            <?php foreach ($reclam as $r):
                $c = calcul_remboursement((float) $r['montant_facture'], (int) $r['jours_absence']); ?>
                <tr>
                    <td><b><?= h($r['parent']) ?></b><span class="sous"><?= h(date_fr($r['date_creation'])) ?></span></td>
                    <td><?= h($r['eleve']) ?><span class="sous"><?= h(mois_fr($r['periode'])) ?></span></td>
                    <td><?= h($r['chauffeur']) ?></td>
                    <td><span class="badge aucun"><?= (int) $r['jours_absence'] ?> jour<?= $r['jours_absence'] > 1 ? 's' : '' ?></span></td>
                    <td><span class="formule-box"><?= h($c['detail']) ?></span></td>
                    <td><b style="font-size:14px;color:var(--orange)"><?= h(fdj($c['montant'])) ?></b></td>
                    <td>
                        <div class="actions">
                            <form method="post" action="financier_rembourser.php" onsubmit="return confirm('Valider cette plainte et déclencher automatiquement le remboursement de <?= h(addslashes(fdj($c['montant']))) ?> à <?= h(addslashes($r['parent'])) ?> selon le calcul ?')">
                                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                <input type="hidden" name="action" value="rembourser">
                                <input type="hidden" name="reclamation_id" value="<?= (int) $r['id'] ?>">
                                <input type="hidden" name="retour_dash" value="1">
                                <button class="btn btn-primaire btn-sm" type="submit"><?= ico('retour') ?> Valider &amp; Rembourser</button>
                            </form>
                            <form method="post" action="financier_rembourser.php" onsubmit="return confirm('Rejeter cette réclamation sans remboursement ?')">
                                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                <input type="hidden" name="action" value="rejeter">
                                <input type="hidden" name="reclamation_id" value="<?= (int) $r['id'] ?>">
                                <input type="hidden" name="retour_dash" value="1">
                                <button class="ib rouge" type="submit" title="Rejeter la plainte" aria-label="Rejeter"><?= ico('annuler') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </div>

    <!-- 3. BEAUX GRAPHIQUES ET DIAGRAMMES FINANCIERS -->
    <section class="grille-graph-2">
        <div class="carte carte-graph">
            <div class="entete-graph">
                <b>Évolution mensuelle : Encaissements, Remboursements &amp; Solde Net</b>
                <small>6 derniers mois (FDJ)</small>
            </div>
            <div class="zone-canvas"><canvas id="gMois"></canvas></div>
        </div>
        <div class="carte carte-graph">
            <div class="entete-graph">
                <b>Répartition par moyen de paiement</b>
                <small>Total encaissé</small>
            </div>
            <div class="zone-canvas"><canvas id="gMethodes"></canvas></div>
        </div>
    </section>

    <section class="grille-graph-eq">
        <div class="carte carte-graph">
            <div class="entete-graph">
                <b>Tendance des encaissements (14 derniers jours)</b>
                <small>Flux quotidien</small>
            </div>
            <div class="zone-canvas-sm"><canvas id="gJours"></canvas></div>
        </div>
        <div class="carte carte-graph">
            <div class="entete-graph">
                <b>État global de la facturation &amp; Taux de recouvrement</b>
                <small>Payées vs Impayées vs Annulées</small>
            </div>
            <div class="zone-canvas-sm"><canvas id="gFactures"></canvas></div>
        </div>
    </section>

    <!-- 4. SYNTHÈSE BASSE : DERNIERS PAIEMENTS TRAITÉS & CHAUFFEURS SIGNALÉS -->
    <section class="grille-graph-2" style="align-items:start">
        <div class="carte">
            <div class="note-form" style="display:flex;justify-content:space-between;align-items:center">
                <b>Activité récente des paiements</b>
                <a href="financier_paiements.php" style="color:var(--primaire);font-weight:600;text-decoration:none">Tout voir</a>
            </div>
            <?php if (!$derniers): ?>
                <div class="vide"><?= ico('vide') ?><b>Aucun paiement enregistré</b></div>
            <?php else: ?>
            <div class="tableau"><table>
                <thead><tr><th>Date</th><th>Parent</th><th>Élève</th><th>Moyen</th><th>Montant</th><th>Statut</th></tr></thead>
                <tbody>
                <?php foreach ($derniers as $p): ?>
                    <tr><td class="heure"><?= h(date_fr($p['date_creation'])) ?></td><td><?= h($p['parent']) ?></td>
                        <td><?= h($p['eleve']) ?><span class="sous"><?= h(mois_fr($p['periode'])) ?></span></td>
                        <td><?= h($p['libelle'] ?: nom_methode($p['methode'])) ?></td><td><b><?= h(fdj($p['montant'])) ?></b></td><td><?= badge_paiement($p['statut']) ?></td></tr>
                <?php endforeach; ?>
                </tbody></table></div>
            <?php endif; ?>
        </div>
        <div class="carte">
            <div class="note-form"><b>Chauffeurs les plus signalés (absences)</b></div>
            <?php if (!$signales): ?>
                <div class="vide"><?= ico('vide') ?><b>Aucune absence signalée</b></div>
            <?php else: ?>
            <div class="tableau"><table>
                <thead><tr><th>Chauffeur</th><th>Jours</th><th>Remboursé</th></tr></thead>
                <tbody>
                <?php foreach ($signales as $s): ?>
                    <tr><td><b><?= h($s['chauffeur']) ?></b><span class="sous"><?= (int) $s['nb'] ?> plainte<?= $s['nb'] > 1 ? 's' : '' ?></span></td><td><?= (int) $s['jours'] ?> j</td><td><b><?= h(fdj($s['rembourse'])) ?></b></td></tr>
                <?php endforeach; ?>
                </tbody></table></div>
            <?php endif; ?>
        </div>
    </section>

<script src="chart.umd.min.js"></script>
<script>
const fmt = v => new Intl.NumberFormat('fr-FR').format(v) + ' FDJ';
const fmtShort = v => new Intl.NumberFormat('fr-FR').format(v);

Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
Chart.defaults.font.size = 11;
Chart.defaults.color = '#475569';

// 1. Graphique mixte Barres + Courbe (Encaissé, Remboursé, Net)
const gMois = new Chart(document.getElementById('gMois'), {
    data: {
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
        datasets: [
            {
                type: 'line',
                label: 'Solde Net',
                data: <?= json_encode($serie_net) ?>,
                borderColor: '#1d4ed8',
                backgroundColor: 'rgba(29, 78, 216, 0.12)',
                borderWidth: 2.5,
                pointRadius: 3,
                pointBackgroundColor: '#1d4ed8',
                tension: 0.35,
                order: 0
            },
            {
                type: 'bar',
                label: 'Encaissé',
                data: <?= json_encode($serie_enc) ?>,
                backgroundColor: '#10b981',
                borderRadius: 5,
                barPercentage: 0.65,
                order: 1
            },
            {
                type: 'bar',
                label: 'Remboursé',
                data: <?= json_encode($serie_rem) ?>,
                backgroundColor: '#f59e0b',
                borderRadius: 5,
                barPercentage: 0.65,
                order: 2
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { callback: fmtShort } }
        },
        plugins: {
            legend: { position: 'top', labels: { usePointStyle: true, boxWidth: 7, padding: 10 } },
            tooltip: { callbacks: { label: c => c.dataset.label + ' : ' + fmt(c.parsed.y) } }
        }
    }
});

// 2. Diagramme en anneau (Moyens de paiement)
const gMethodes = new Chart(document.getElementById('gMethodes'), {
    type: 'doughnut',
    data: {
        labels: ['Carte bancaire', 'Waafi', 'D-Money', 'CAC Pay', 'Espèces'],
        datasets: [{
            data: <?= json_encode(array_values($methodes)) ?>,
            backgroundColor: ['#6366f1', '#0d9488', '#f59e0b', '#1d4ed8', '#64748b'],
            borderWidth: 2,
            borderColor: '#ffffff',
            hoverOffset: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '64%',
        plugins: {
            legend: { position: 'bottom', labels: { usePointStyle: true, padding: 10, boxWidth: 7 } },
            tooltip: { callbacks: { label: c => c.label + ' : ' + fmt(c.parsed) } }
        }
    }
});

// 3. Graphique en aire (Encaissements des 14 derniers jours)
const ctxJours = document.getElementById('gJours').getContext('2d');
const gradJours = ctxJours.createLinearGradient(0, 0, 0, 170);
gradJours.addColorStop(0, 'rgba(13, 148, 136, 0.30)');
gradJours.addColorStop(1, 'rgba(13, 148, 136, 0.0)');

const gJours = new Chart(ctxJours, {
    type: 'line',
    data: {
        labels: <?= json_encode($jours_labels, JSON_UNESCAPED_UNICODE) ?>,
        datasets: [{
            label: 'Encaissements quotidiens',
            data: <?= json_encode($jours_enc) ?>,
            borderColor: '#0d9488',
            backgroundColor: gradJours,
            borderWidth: 2,
            fill: true,
            tension: 0.35,
            pointRadius: 2.5,
            pointHoverRadius: 4,
            pointBackgroundColor: '#0d9488'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { callback: fmtShort } }
        },
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: c => 'Encaissé : ' + fmt(c.parsed.y) } }
        }
    }
});

// 4. Diagramme en barres horizontales / Camembert (Statut des factures)
new Chart(document.getElementById('gFactures'), {
    type: 'polarArea',
    data: {
        labels: ['Factures payées', 'Factures impayées', 'Factures annulées / remboursées'],
        datasets: [{
            data: <?= json_encode(array_values($statuts_fact)) ?>,
            backgroundColor: [
                'rgba(16, 185, 129, 0.78)',
                'rgba(239, 68, 68, 0.78)',
                'rgba(148, 163, 184, 0.78)'
            ],
            borderWidth: 2,
            borderColor: '#ffffff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            r: { ticks: { display: false }, grid: { color: '#f1f5f9' } }
        },
        plugins: {
            legend: { position: 'bottom', labels: { usePointStyle: true, padding: 10, boxWidth: 7 } },
            tooltip: { callbacks: { label: c => c.label + ' : ' + fmt(c.parsed.r) } }
        }
    }
});

// Couleurs qui suivent la couleur du site choisie (pastilles du menu, theme.js)
function colorerGraphiques() {
    const T = window.Theme, p = T.couleur('--primaire'), a = T.couleur('--accent');
    const m = gMois.data.datasets[0];
    m.borderColor = p; m.pointBackgroundColor = p; m.backgroundColor = T.rgba('--primaire', .12);
    gMethodes.data.datasets[0].backgroundColor = [p, a, '#f59e0b', '#8b5cf6', '#94a3b8'];
    const g = ctxJours.createLinearGradient(0, 0, 0, 170);
    g.addColorStop(0, T.rgba('--accent', .30)); g.addColorStop(1, T.rgba('--accent', 0));
    const j = gJours.data.datasets[0];
    j.borderColor = a; j.pointBackgroundColor = a; j.backgroundColor = g;
    [gMois, gMethodes, gJours].forEach(c => c.update());
}
colorerGraphiques();
document.addEventListener('changement-theme', colorerGraphiques);
</script>
<?php bas_fin();
