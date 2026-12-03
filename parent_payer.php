<?php
// parent_payer.php — Enregistre le paiement choisi dans le module (carte · transfert mobile · espèces) pour UNE facture du parent.
// Le montant vient toujours de la base. Le paiement reste « à vérifier » jusqu'à la validation par le financier.
// Jamais enregistrés : le numéro complet de la carte et le CVV (le navigateur ne les envoie même pas).
require_once 'espace_parent.php';
require_once 'passerelles.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: parent_paiements.php'); exit; }
$page_retour = in_array($_POST['retour'] ?? '', ['parent_dash.php', 'parent_paiements.php'], true) ? $_POST['retour'] : 'parent_paiements.php';
$retour = function (string $type, string $texte) use ($page_retour) { $_SESSION['flash_p'] = [$type, $texte]; header('Location: ' . $page_retour); exit; };
if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { $retour('err', 'La page a expiré, réessaie.'); }

$idFacture = (int) ($_POST['facture_id'] ?? 0);
$m = (string) ($_POST['m'] ?? '');
$compte = null; $refClient = null; $libelle = ''; $methode = '';
$portefeuilles = ['waafi' => 'Waafi', 'dmoney' => 'D-Money', 'cacpay' => 'CAC Pay'];

if ($m === 'card') {
    $last4 = (string) ($_POST['last4'] ?? '');
    if (!preg_match('/^\d{4}$/', $last4)) { $retour('err', 'Carte invalide.'); }
    $methode = 'carte'; $libelle = 'Carte bancaire •••• ' . $last4;
} elseif ($m === 'mob') {
    $w = (string) ($_POST['w'] ?? '');
    $num = preg_replace('/\D/', '', (string) ($_POST['num'] ?? ''));
    $ref = trim((string) ($_POST['ref'] ?? ''));
    if (!isset($portefeuilles[$w]))                       { $retour('err', 'Choisis Waafi, D-Money ou CAC Pay.'); }
    if (!preg_match('/^77\d{6}$/', $num))                 { $retour('err', 'Numéro invalide (8 chiffres, ex : 77 12 34 56).'); }
    if (!preg_match('/^[A-Za-z0-9\-_.]{4,40}$/', $ref))   { $retour('err', 'Référence invalide (lettres et chiffres, 4 caractères minimum).'); }
    $methode = $w; $compte = $num; $refClient = $ref; $libelle = $portefeuilles[$w] . ' · ' . $num;
} elseif ($m === 'cash') {
    $methode = 'especes'; $libelle = 'Espèces au bureau';
} else { $retour('err', 'Choisis un mode de paiement.'); }

try {
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT id, montant, statut FROM factures WHERE id = ? AND parent_id = ? FOR UPDATE');
    $st->execute([$idFacture, (int) $moi['id']]);
    $f = $st->fetch();
    if (!$f || $f['statut'] !== 'impayee') { $pdo->rollBack(); $retour('err', "Cette facture n'est plus à payer."); }

    $st = $pdo->prepare("SELECT COUNT(*) FROM paiements WHERE facture_id = ? AND statut = 'en_attente'");
    $st->execute([$idFacture]);
    if ((int) $st->fetchColumn() > 0) { $pdo->rollBack(); $retour('err', 'Un paiement est déjà en cours de vérification pour cette facture.'); }

    if ($refClient !== null) {   // une même référence SMS ne peut pas payer deux factures
        $st = $pdo->prepare("SELECT COUNT(*) FROM paiements WHERE methode = ? AND reference_client = ? AND statut IN ('en_attente', 'reussi')");
        $st->execute([$methode, $refClient]);
        if ((int) $st->fetchColumn() > 0) { $pdo->rollBack(); $retour('err', 'Cette référence a déjà été utilisée.'); }
    }

    $reference = 'TS' . date('ymdHis') . strtoupper(bin2hex(random_bytes(3)));
    $pdo->prepare("INSERT INTO paiements (facture_id, parent_id, montant, devise, methode, reference, reference_client, compte_payeur, libelle, statut, message, date_creation)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'en_attente', 'À vérifier par le service financier', ?)")
        ->execute([$idFacture, (int) $moi['id'], $f['montant'], DEVISE, $methode, $reference, $refClient, $compte, $libelle, date('Y-m-d H:i:s')]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    $retour('err', "Impossible d'enregistrer le paiement. Réessaie dans un instant.");
}
$retour('ok', 'Paiement enregistré ✅ Le service financier va le vérifier, puis ta facture passera en « payée ».');
