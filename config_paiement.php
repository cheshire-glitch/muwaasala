<?php
// config_paiement.php — Réglages des paiements en ligne (Waafi et CAC Pay)
// ⚠ Ne jamais publier ce fichier (il contient tes clés secrètes). Tu peux aussi mettre les valeurs
//    dans des variables d'environnement (WAAFI_API_KEY, etc.) : elles sont lues en premier.
date_default_timezone_set('Africa/Djibouti');

function reglage(string $nom, string $defaut = ''): string { $v = getenv($nom); return $v !== false && $v !== '' ? $v : $defaut; }

// ----- Général -----
define('DEVISE',   reglage('PAIEMENT_DEVISE', 'DJF'));                       // DJF = franc Djibouti (Waafi accepte aussi USD : à confirmer avec ton contrat)
define('URL_SITE', rtrim(reglage('URL_SITE', 'http://localhost/gestion_transport'), '/'));   // adresse PUBLIQUE de ton site (https en production)

// ----- Waafi (WaafiPay) -----
// Valeurs fournies par Waafi à l'ouverture de ton compte marchand.
define('WAAFI_URL',          reglage('WAAFI_URL', 'https://sandbox.waafipay.net/asm'));   // production : https://api.waafipay.net/asm
define('WAAFI_MERCHANT_UID', reglage('WAAFI_MERCHANT_UID'));   // ex. M0912269
define('WAAFI_API_USER_ID',  reglage('WAAFI_API_USER_ID'));    // ex. 1000297
define('WAAFI_API_KEY',      reglage('WAAFI_API_KEY'));        // ex. API-xxxxxxxx
// Service Waafi utilisé pour renvoyer l'argent au client (« credit account »). À VÉRIFIER dans la doc Waafi de ton compte.
define('WAAFI_SERVICE_REMBOURSEMENT', reglage('WAAFI_SERVICE_REMBOURSEMENT', 'API_CREDITACCOUNT'));

// ----- CAC Pay (CAC International Bank) -----
// L'accès à l'API CAC Pay se demande à la banque (contrat marchand). Remplis ce qu'elle te donne.
define('CACPAY_API_URL',     reglage('CACPAY_API_URL'));       // adresse de base de l'API fournie par CAC Bank
define('CACPAY_MERCHANT_ID', reglage('CACPAY_MERCHANT_ID'));
define('CACPAY_SECRET',      reglage('CACPAY_SECRET'));        // clé secrète (sert aussi à vérifier les notifications)

// ----- Numéros de l'établissement qui REÇOIVENT les transferts mobiles (affichés au parent) — À REMPLACER -----
define('NUM_WAAFI',  reglage('NUM_WAAFI',  '77 00 00 01'));
define('NUM_DMONEY', reglage('NUM_DMONEY', '77 00 00 02'));
define('NUM_CACPAY', reglage('NUM_CACPAY', '77 00 00 03'));
