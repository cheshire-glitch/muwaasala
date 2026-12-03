<?php
// messages_chauffeur.php — Messagerie côté chauffeur (appelé en arrière-plan par chauffeur_dash.php)
//   GET              → nombre de messages non lus par parent
//   GET ?avec=ID     → conversation avec ce parent
//   POST avec, texte → envoie un message à ce parent
require_once 'espace_chauffeur.php';
require_once 'messages_commun.php';
traiter_messagerie($pdo, 'chauffeur', (int) $moi['id']);
