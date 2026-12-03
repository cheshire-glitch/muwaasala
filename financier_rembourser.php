<?php
// financier_rembourser.php — Traite une réclamation : rembourse le parent (calcul automatique) ou la rejette
//   prix par jour = montant du transport ÷ 30   ·   remboursement = prix par jour × jours d'absence du chauffeur
require_once 'financier_commun.php';
require_once 'calcul_remboursement.php';

$cible = !empty($_POST['retour_dash']) ? 'financier_dash.php' : 'financier_reclamations.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: $cible"); exit; }
$retour = function (string $type, string $texte) use ($cible) { flash($type, $texte); header("Location: $cible"); exit; };
if (!verifier_csrf()) { $retour('err', 'Session expirée, recharge la page.'); }

$idRec  = (int) ($_POST['reclamation_id'] ?? 0);
$action = (string) ($_POST['action'] ?? '');
$financier = (int) $_SESSION['id'];

try {
    $pdo->beginTransaction();
    $st = $pdo->prepare("SELECT * FROM reclamations WHERE id = ? FOR UPDATE");
    $st->execute([$idRec]);
    $r = $st->fetch();
    if (!$r || $r['statut'] !== 'en_attente') { $pdo->rollBack(); $retour('err', 'Réclamation introuvable ou déjà traitée.'); }

    if ($action === 'rejeter') {
        $pdo->prepare("UPDATE reclamations SET statut = 'rejetee', date_traitement = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $idRec]);
        $pdo->commit();
        $retour('ok', 'Réclamation rejetée.');
    }
    if ($action !== 'rembourser') { $pdo->rollBack(); $retour('err', 'Action inconnue.'); }

    // La facture payée et le paiement validé sur lesquels on rembourse
    $st = $pdo->prepare('SELECT id, montant, statut FROM factures WHERE id = ?');
    $st->execute([$r['facture_id']]);
    $f = $st->fetch();
    $st = $pdo->prepare("SELECT * FROM paiements WHERE facture_id = ? AND statut IN ('reussi', 'rembourse_partiel') ORDER BY id DESC LIMIT 1 FOR UPDATE");
    $st->execute([$r['facture_id']]);
    $p = $st->fetch();
    if (!$f || !$p) { $pdo->rollBack(); $retour('err', "Aucun paiement validé pour cette facture : valide d'abord le paiement."); }

    // Le calcul automatique (calcul_remboursement.php)
    $calc    = calcul_remboursement((float) $f['montant'], (int) $r['jours_absence']);
    $restant = max(0.0, round((float) $p['montant'] - total_rembourse($pdo, (int) $p['id']), 2));
    $montant = min($calc['montant'], $restant);
    if ($montant <= 0) { $pdo->rollBack(); $retour('err', 'Rien à rembourser : le paiement est déjà remboursé en totalité.'); }

    $st = $pdo->prepare("SELECT CONCAT_WS(' ', u.prenom, u.nom) FROM chauffeurs c JOIN utilisateurs u ON u.id = c.utilisateur_id WHERE c.id = ?");
    $st->execute([$r['chauffeur_id']]);
    $chauffeur = (string) $st->fetchColumn();

    $pdo->prepare("INSERT INTO remboursements (paiement_id, montant, motif, detail_calcul, statut, message, financier_id, date_creation) VALUES (?, ?, ?, ?, 'a_faire_manuellement', ?, ?, ?)")
        ->execute([$p['id'], $montant, mb_substr("Réclamation n°$idRec : chauffeur $chauffeur absent " . (int) $r['jours_absence'] . ' jour(s)', 0, 255),
                   mb_substr($calc['detail'], 0, 500), mb_substr('À envoyer au parent : ' . ($p['libelle'] ?: nom_methode($p['methode'])), 0, 250), $financier, date('Y-m-d H:i:s')]);
    $idRemb = (int) $pdo->lastInsertId();

    $pdo->prepare("UPDATE reclamations SET statut = 'remboursee', remboursement_id = ?, date_traitement = ? WHERE id = ?")->execute([$idRemb, date('Y-m-d H:i:s'), $idRec]);
    $integral = total_rembourse($pdo, (int) $p['id']) >= (float) $p['montant'] - 0.001;
    $pdo->prepare('UPDATE paiements SET statut = ? WHERE id = ?')->execute([$integral ? 'rembourse' : 'rembourse_partiel', $p['id']]);
    if ($integral) { $pdo->prepare("UPDATE factures SET statut = 'annulee' WHERE id = ?")->execute([$f['id']]); }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log(basename(__FILE__) . ' : ' . $e->getMessage());
    $retour('err', 'Erreur pendant le remboursement : vérifie le paiement sur la passerelle avant de réessayer.');
}
$retour('ok', 'Réclamation validée : remboursement de ' . fdj($montant) . ' calculé et enregistré (' . $calc['detail'] . ').');
