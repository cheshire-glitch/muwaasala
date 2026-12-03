<?php
// passerelles.php — Paiements en ligne : Waafi (portefeuille mobile) et CAC Pay (banque), remboursements
require_once __DIR__ . '/config_paiement.php';

// Montant au format attendu par les passerelles (franc Djibouti = sans décimales)
function fmt_montant(float $m): string { return number_format($m, DEVISE === 'DJF' ? 0 : 2, '.', ''); }

// Numéro Waafi : 253 + 8 chiffres (on accepte « 77 12 34 56 », « +253 77123456 », « 0025377123456 »…)
function normaliser_telephone(string $t): ?string {
    $n = preg_replace('/\D+/', '', $t);
    if (strpos($n, '00253') === 0) { $n = substr($n, 2); }
    if (strlen($n) === 8) { $n = '253' . $n; }
    return preg_match('/^253\d{8}$/', $n) ? $n : null;
}

// Appel HTTP JSON (cURL). Les clés secrètes ne sont jamais écrites dans les journaux.
function appel_json(string $url, ?array $corps, array $entetes = [], int $delai = 120): array {
    $ch = curl_init($url);
    $opts = [
        CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json', 'Accept: application/json'], $entetes),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT        => $delai,
        CURLOPT_SSL_VERIFYPEER => true,
    ];
    if ($corps !== null) { $opts[CURLOPT_POST] = true; $opts[CURLOPT_POSTFIELDS] = json_encode($corps, JSON_UNESCAPED_UNICODE); }
    curl_setopt_array($ch, $opts);
    $brut = curl_exec($ch);
    $err  = curl_error($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($brut === false) { return ['ok' => false, 'http' => 0, 'json' => null, 'erreur' => $err ?: 'Connexion impossible']; }
    $json = json_decode($brut, true);
    return ['ok' => true, 'http' => $http, 'json' => is_array($json) ? $json : null, 'erreur' => null];
}

// ======================= WAAFI =======================
function waafi_configure(): bool { return WAAFI_MERCHANT_UID !== '' && WAAFI_API_USER_ID !== '' && WAAFI_API_KEY !== ''; }

// Envoie une requête Waafi. Retour : ['ok' => bool, 'incertain' => bool, 'transaction_id' => ?string, 'message' => string]
function waafi_appel(string $service, array $params): array {
    if (!waafi_configure()) {
        return ['ok' => false, 'transaction_id' => null, 'message' => "Waafi n'est pas encore configuré (config_paiement.php)."];
    }
    $r = appel_json(WAAFI_URL, [
        'schemaVersion' => '1.0',
        'requestId'     => bin2hex(random_bytes(8)),
        'timestamp'     => date('Y-m-d H:i:s'),
        'channelName'   => 'WEB',
        'serviceName'   => $service,
        'serviceParams' => array_merge(['merchantUid' => WAAFI_MERCHANT_UID, 'apiUserId' => WAAFI_API_USER_ID, 'apiKey' => WAAFI_API_KEY], $params),
    ]);
    // « incertain » = on ne sait pas si Waafi a traité la demande (coupure, délai dépassé) : on ne conclut PAS à un échec
    if (!$r['ok'])        { return ['ok' => false, 'incertain' => true, 'transaction_id' => null, 'message' => 'Waafi injoignable : ' . $r['erreur']]; }
    if (!$r['json'])      { return ['ok' => false, 'incertain' => true, 'transaction_id' => null, 'message' => 'Réponse illisible de Waafi (HTTP ' . $r['http'] . ').']; }
    $j = $r['json'];
    $etat = $j['params']['state'] ?? 'APPROVED';
    return [
        'ok'             => ($j['responseCode'] ?? '') === '2001' && $etat === 'APPROVED',
        'incertain'      => false,
        'transaction_id' => isset($j['params']['transactionId']) ? (string) $j['params']['transactionId'] : null,
        'message'        => mb_substr((string) ($j['responseMsg'] ?? 'Réponse inconnue'), 0, 250),
    ];
}

// Paiement : le client reçoit une demande de confirmation sur son téléphone (code PIN Waafi)
function waafi_payer(string $compte, float $montant, string $reference, string $facture, string $description): array {
    return waafi_appel('API_PURCHASE', [
        'paymentMethod'   => 'MWALLET_ACCOUNT',
        'payerInfo'       => ['accountNo' => $compte],
        'transactionInfo' => ['referenceId' => $reference, 'invoiceId' => $facture, 'amount' => fmt_montant($montant),
                              'currency' => DEVISE, 'description' => $description],
    ]);
}

// Remboursement : on renvoie l'argent sur le portefeuille Waafi du payeur
function waafi_rembourser(string $compte, float $montant, string $reference, string $description): array {
    return waafi_appel(WAAFI_SERVICE_REMBOURSEMENT, [
        'paymentMethod'   => 'MWALLET_ACCOUNT',
        'payerInfo'       => ['accountNo' => $compte],
        'transactionInfo' => ['referenceId' => $reference, 'invoiceId' => $reference, 'amount' => fmt_montant($montant),
                              'currency' => DEVISE, 'description' => $description],
    ]);
}

// ======================= CAC PAY =======================
// ⚠ CAC Bank ne publie pas son API : les 3 fonctions ci-dessous suivent un schéma classique
//   (création d'un paiement → redirection → notification signée). Adapte-les à la documentation
//   que la banque te remettra (adresses, noms des champs, méthode de signature).
function cacpay_configure(): bool { return CACPAY_API_URL !== '' && CACPAY_MERCHANT_ID !== '' && CACPAY_SECRET !== ''; }

// Crée le paiement chez CAC Pay. Retour : ['ok','transaction_id','url','message']
function cacpay_creer(string $reference, float $montant, string $description): array {
    if (!cacpay_configure()) { return ['ok' => false, 'transaction_id' => null, 'url' => null, 'message' => "CAC Pay n'est pas encore configuré (config_paiement.php)."]; }
    $r = appel_json(CACPAY_API_URL . '/payments', [
        'merchant_id' => CACPAY_MERCHANT_ID, 'reference' => $reference, 'amount' => fmt_montant($montant),
        'currency' => DEVISE, 'description' => $description,
        'return_url' => URL_SITE . '/cacpay_retour.php?ref=' . urlencode($reference),
        'callback_url' => URL_SITE . '/cacpay_retour.php',
    ], ['Authorization: Bearer ' . CACPAY_SECRET], 30);
    $j = $r['json'] ?? [];
    $url = $j['payment_url'] ?? null;
    if (!$r['ok'] || $r['http'] >= 300 || !$url) {
        return ['ok' => false, 'transaction_id' => null, 'url' => null, 'message' => 'CAC Pay a refusé la demande' . ($r['erreur'] ? ' : ' . $r['erreur'] : ' (HTTP ' . $r['http'] . ').')];
    }
    return ['ok' => true, 'transaction_id' => isset($j['id']) ? (string) $j['id'] : null, 'url' => $url, 'message' => ''];
}

// Demande à CAC Pay l'état réel d'un paiement (on ne se fie jamais à ce que dit le navigateur)
function cacpay_statut(string $transaction_id): array {
    $r = appel_json(CACPAY_API_URL . '/payments/' . rawurlencode($transaction_id), null, ['Authorization: Bearer ' . CACPAY_SECRET], 30);
    if (!$r['ok'] || !$r['json']) { return ['ok' => false, 'fini' => false, 'message' => 'Statut CAC Pay indisponible.']; }
    $etat = strtolower((string) ($r['json']['status'] ?? ''));
    return ['ok' => in_array($etat, ['paid', 'success', 'succeeded', 'completed'], true),
            'fini' => $etat !== '' && !in_array($etat, ['pending', 'created', 'processing'], true),
            'message' => 'CAC Pay : ' . ($etat ?: 'inconnu')];
}

// Vérifie la signature HMAC-SHA256 d'une notification
function cacpay_signature_valide(string $corps_brut, string $signature): bool {
    return CACPAY_SECRET !== '' && hash_equals(hash_hmac('sha256', $corps_brut, CACPAY_SECRET), strtolower(trim($signature)));
}

// ======================= COMMUN =======================
// Clôture un paiement « en attente » (réussi ou échoué). Idempotent : un paiement déjà clos n'est jamais retouché.
function finaliser_paiement(PDO $pdo, string $reference, bool $ok, ?string $transaction_id, string $message): bool {
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT id, facture_id, statut FROM paiements WHERE reference = ? FOR UPDATE');
        $st->execute([$reference]);
        $p = $st->fetch();
        if (!$p || $p['statut'] !== 'en_attente') { $pdo->commit(); return false; }
        $pdo->prepare('UPDATE paiements SET statut = ?, transaction_id = COALESCE(?, transaction_id), message = ?, date_paiement = ? WHERE id = ?')
            ->execute([$ok ? 'reussi' : 'echoue', $transaction_id, mb_substr($message, 0, 250), $ok ? date('Y-m-d H:i:s') : null, $p['id']]);
        if ($ok) { $pdo->prepare("UPDATE factures SET statut = 'payee' WHERE id = ? AND statut = 'impayee'")->execute([$p['facture_id']]); }
        $pdo->commit();
        return true;
    } catch (Throwable $e) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $e; }
}

// Total déjà remboursé (ou en cours de remboursement) pour un paiement
function total_rembourse(PDO $pdo, int $paiement_id): float {
    $st = $pdo->prepare("SELECT COALESCE(SUM(montant), 0) FROM remboursements WHERE paiement_id = ? AND statut IN ('en_cours', 'effectue', 'a_faire_manuellement')");
    $st->execute([$paiement_id]);
    return (float) $st->fetchColumn();
}
