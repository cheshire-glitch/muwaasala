<?php
// logout.php — Déconnexion, puis retour à la page de connexion
require_once __DIR__ . '/securite.php';   // session sécurisée + en-têtes
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
header('Location: login.php?deconnecte=1');
header('Clear-Site-Data: "cache"');   // vide le cache du navigateur : plus d'ancienne page visible avec « retour »
exit;
