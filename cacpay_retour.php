<?php
// cacpay_retour.php — Retour de CAC Pay
//   • GET  ?ref=…  : le parent revient de la page de la banque (on vérifie l'état RÉEL auprès de CAC Pay)
//   • POST         : notification automatique signée envoyée par CAC Pay (en-tête X-Signature)
// Dans les deux cas on ne croit jamais le navigateur : on redemande l'état à CAC Pay.
require_once __DIR__ . '/securite.php';   // session sécurisée + en-têtes
require_once 'config.php';
require_once 'passerelles.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

function verifier_et_clore(PDO $pdo, string $reference): ?array {
    $st = $pdo->prepare("SELECT statut, transaction_id FROM paiements WHERE reference = ? AND methode = 'cacpay'");
    $st->execute([$reference]);
    $p = $st->fetch();
    if (!$p || !$p['transaction_id']) { return null; }
    if ($p['statut'] === 'en_attente') {
        $s = cacpay_statut($p['transaction_id']);
        if ($s['fini']) { finaliser_paiement($pdo, $reference, $s['ok'], $p['transaction_id'], $s['message']); }
        return $s;
    }
    return ['ok' => in_array($p['statut'], ['reussi', 'rembourse', 'rembourse_partiel'], true), 'fini' => true, 'message' => ''];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $brut = (string) file_get_contents('php://input');
    if (!cacpay_signature_valide($brut, (string) ($_SERVER['HTTP_X_SIGNATURE'] ?? ''))) { http_response_code(401); exit('Signature invalide'); }
    $j = json_decode($brut, true);
    if (is_array($j) && !empty($j['reference'])) { verifier_et_clore($pdo, (string) $j['reference']); }
    http_response_code(200);
    echo 'OK';
    exit;
}

$s = verifier_et_clore($pdo, (string) ($_GET['ref'] ?? ''));
if ($s && $s['fini']) { $_SESSION['flash_p'] = $s['ok'] ? ['ok', 'Paiement reçu, merci ! ✅'] : ['err', "Le paiement CAC Pay n'a pas abouti."]; }
else                  { $_SESSION['flash_p'] = ['avert', 'Ton paiement CAC Pay est en cours de vérification. Réactualise dans quelques instants.']; }
header('Location: parent_paiements.php');
exit;
