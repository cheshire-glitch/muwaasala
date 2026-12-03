<?php
// matricule_outils.php — Tout ce qui concerne le matricule d'un élève (colonne eleves.matricule : varchar(30), UNIQUE, NULL autorisé)
//
// Pourquoi l'ancienne version donnait « erreur » :
//  - un matricule vide était enregistré comme '' (texte vide) et non comme NULL : le 2e élève sans matricule
//    entrait en doublon avec le 1er (index unique uq_eleves_matricule) ;
//  - un matricule déjà pris par un autre élève provoquait une erreur SQL brute au lieu d'un message clair.
// Ici : vide = NULL, format vérifié, doublon détecté AVANT l'enregistrement avec un message lisible.

// Nettoie ce que l'utilisateur a tapé : espaces enlevés, majuscules. Renvoie '' si vide.
function normaliser_matricule(string $m): string {
    return mb_strtoupper(preg_replace('/\s+/', '', trim($m)));
}

// Renvoie un message d'erreur, ou null si le matricule est correct.
function verifier_matricule(PDO $pdo, string $m, int $idEleve = 0): ?string {
    if ($m === '') { return null; }   // vide autorisé (il sera généré)
    if (!preg_match('/^[A-Z0-9][A-Z0-9\-_\/.]{2,29}$/', $m)) {
        return 'Matricule invalide : 3 à 30 caractères (lettres, chiffres, - _ / .), sans espace. Exemple : ELV-2026-0001.';
    }
    $st = $pdo->prepare('SELECT id, prenom, nom FROM eleves WHERE matricule = ? AND id <> ? LIMIT 1');
    $st->execute([$m, $idEleve]);
    if ($autre = $st->fetch()) {
        return 'Le matricule « ' . $m . ' » est déjà utilisé par ' . $autre['prenom'] . ' ' . $autre['nom'] . '. Choisis-en un autre.';
    }
    return null;
}

// Prochain matricule libre : ELV-2026-0001, ELV-2026-0002, ...
function generer_matricule(PDO $pdo): string {
    $annee = date('Y');
    $st = $pdo->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(matricule, '-', -1) AS UNSIGNED)), 0)
                         FROM eleves WHERE matricule REGEXP ?");
    $st->execute(['^ELV-' . $annee . '-[0-9]+$']);
    $n = (int) $st->fetchColumn();
    do {
        $n++;
        $m = sprintf('ELV-%s-%04d', $annee, $n);
        $e = $pdo->prepare('SELECT COUNT(*) FROM eleves WHERE matricule = ?');
        $e->execute([$m]);
    } while ((int) $e->fetchColumn() > 0);
    return $m;
}

// Vrai si l'erreur SQL est un doublon (code 23000 / 1062)
function est_doublon(Throwable $ex): bool {
    return $ex instanceof PDOException && ((string) $ex->getCode() === '23000' || strpos($ex->getMessage(), '1062') !== false);
}
