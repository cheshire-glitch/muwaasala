<?php
// messages_parent.php — Messagerie côté parent (appelé en arrière-plan par suivi_bus.php)
//   GET              → nombre de messages non lus par chauffeur
//   GET ?avec=ID     → conversation avec ce chauffeur
//   POST avec, texte → envoie un message à ce chauffeur
$_GET['json'] = 1;   // en cas de session expirée : réponse 401 au lieu d'une redirection
require_once 'espace_parent.php';
require_once 'messages_commun.php';
traiter_messagerie($pdo, 'parent', (int) $moi['id']);
