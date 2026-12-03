<?php
// config.php — Connexion à la base de données (crée la variable $pdo)
// En local (Wamp/XAMPP sur localhost) : base locale. En ligne (InfinityFree) : base InfinityFree.
// Les variables d'environnement (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS) restent prioritaires.
$local = in_array($_SERVER['SERVER_NAME'] ?? 'localhost', ['localhost', '127.0.0.1', '::1'], true);

$dbHost = getenv('DB_HOST') ?: ($local ? 'localhost' : 'sql210.infinityfree.com');
$dbPort = getenv('DB_PORT') ?: '3308';
$dbName = getenv('DB_NAME') ?: ($local ? 'gestion_transport' : 'if0_43573926_gestion_transport');
$dbUser = getenv('DB_USER') ?: ($local ? 'root' : 'if0_43573926');
$dbPass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($local ? '' : 'NOUVEAU_MOT_DE_PASSE');

try {
    $pdo = new PDO(
        "mysql:host=$dbHost;dbname=$dbName;port=$dbPort;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    error_log('Connexion BD impossible : ' . $e->getMessage());   // le détail va dans le journal du serveur
    http_response_code(500);
    exit('erreur db:' .$e->getMessage());
}
