<?php
// envoyer_position.php — Reçoit la position GPS du téléphone du chauffeur (appelé par chauffeur_dash.php)
// Seulement pour un trajet EN COURS confié à ce chauffeur.
require_once 'espace_chauffeur.php';
header('Content-Type: application/json; charset=utf-8');

$reponse = function (bool $ok, string $message = '', array $extra = []) {
    echo json_encode(['ok' => $ok, 'message' => $message] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); $reponse(false, 'Méthode non autorisée.'); }
if (!verifier_csrf())                      { http_response_code(403); $reponse(false, 'Session expirée, recharge la page.'); }

$trajet = charger_trajet($pdo, (int) ($_POST['trajet_id'] ?? 0), (int) $moi['id']);
if (!$trajet)                              { http_response_code(404); $reponse(false, 'Trajet introuvable.'); }
if ($trajet['statut'] !== 'en_cours')      { http_response_code(409); $reponse(false, "Le trajet n'est pas en cours : la position n'est plus partagée."); }

$lat  = filter_var($_POST['latitude'] ?? '', FILTER_VALIDATE_FLOAT);
$lng  = filter_var($_POST['longitude'] ?? '', FILTER_VALIDATE_FLOAT);
$prec = filter_var($_POST['precision'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
if ($lat === false || $lng === false || abs($lat) > 90 || abs($lng) > 180) {
    http_response_code(422);
    $reponse(false, 'Position invalide.');
}

$maintenant = date('Y-m-d H:i:s');
// Pas plus d'une position toutes les 5 secondes par trajet (évite de remplir la base)
$st = $pdo->prepare('SELECT MAX(date_heure) FROM positions_bus WHERE trajet_id = ?');
$st->execute([$trajet['id']]);
$derniere = $st->fetchColumn();
if ($derniere && strtotime($maintenant) - strtotime($derniere) < 5) {
    $reponse(true, '', ['heure' => date('H:i:s')]);
}
$pdo->prepare('INSERT INTO positions_bus (trajet_id, latitude, longitude, precision_m, date_heure) VALUES (?, ?, ?, ?, ?)')
    ->execute([$trajet['id'], round($lat, 6), round($lng, 6), $prec === false ? null : min($prec, 65535), $maintenant]);

$reponse(true, '', ['heure' => date('H:i:s')]);
