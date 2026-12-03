<?php
// admin_fonctions.php — Fonctions partagées par les pages d'administration « Préinscriptions » et « Messages »
// (compteurs du menu, règles du matricule, mot de passe provisoire).

// Nombre de préinscriptions à traiter et de messages non lus (0 si les tables n'existent pas encore)
function compteurs_menu(PDO $pdo): array {
    $n = ['pre' => 0, 'msg' => 0];
    try { $n['pre'] = (int) $pdo->query("SELECT COUNT(*) FROM preinscriptions WHERE statut IN ('nouvelle','en_cours')")->fetchColumn(); } catch (Throwable $e) {}
    try { $n['msg'] = (int) $pdo->query('SELECT COUNT(*) FROM messages_contact WHERE lu = 0')->fetchColumn(); } catch (Throwable $e) {}
    return $n;
}

// Un matricule : 2 à 30 caractères (lettres, chiffres, - _ . /), commence par une lettre ou un chiffre
function matricule_valide(string $m): bool {
    return (bool) preg_match('~^[A-Za-z0-9][A-Za-z0-9._/-]{1,29}$~', $m);
}

// Mot de passe provisoire lisible (sans caractères qui se ressemblent : 0/O, 1/l/I)
function mot_de_passe_provisoire(int $longueur = 10): string {
    $c = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $mdp = '';
    for ($i = 0; $i < $longueur; $i++) { $mdp .= $c[random_int(0, strlen($c) - 1)]; }
    return $mdp;
}

const STATUTS_PRE = [
    'nouvelle' => ['Nouvelle', 'bleu'],
    'en_cours' => ['En cours', 'aucun'],
    'validee'  => ['Validée',  'actif'],
    'refusee'  => ['Refusée',  'rouge'],
];
const SUJETS_CONTACT = [
    'information'    => "Demande d'information",
    'preinscription' => 'Préinscription',
    'paiement'       => 'Paiement et factures',
    'compte'         => 'Accès au compte',
    'trajet'         => 'Trajet ou chauffeur',
    'autre'          => 'Autre',
];
