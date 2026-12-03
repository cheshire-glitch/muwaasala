<?php
// trajet_commun.php — Règles et fonctions partagées par les pages « Trajets »
const STATUTS_TRAJET = [
    'prevu'    => ['Prévu',    'bleu'],
    'en_cours' => ['En cours', 'actif'],
    'termine'  => ['Terminé',  'inactif'],
    'annule'   => ['Annulé',   'rouge'],
];
const JOURS_SEMAINE = [0 => 'Dim', 1 => 'Lun', 2 => 'Mar', 3 => 'Mer', 4 => 'Jeu', 5 => 'Ven', 6 => 'Sam'];

// Nombre d'élèves actifs affectés à un itinéraire
function nb_eleves_itineraire(PDO $pdo, int $itin): int {
    $st = $pdo->prepare('SELECT COUNT(*) FROM affectations_eleves a JOIN eleves e ON e.id = a.eleve_id WHERE a.itineraire_id = ? AND e.actif = 1');
    $st->execute([$itin]);
    return (int) $st->fetchColumn();
}

/**
 * Vérifie qu'un trajet peut avoir lieu ce jour-là avec ce chauffeur et ce bus.
 * Renvoie la liste des problèmes (vide = tout va bien).
 * $sauf = id du trajet en cours de modification (pour ne pas le comparer avec lui-même).
 */
function verifier_trajet(PDO $pdo, int $itin, int $vehicule, int $chauffeur, string $date, string $debut, string $fin, int $sauf = 0): array {
    $pb = [];
    // Chauffeur : compte actif, disponible, permis valable le jour du trajet
    $st = $pdo->prepare("SELECT CONCAT_WS(' ', u.prenom, u.nom) AS nom, u.actif, c.disponible, c.motif_indisponibilite, c.date_expiration_permis
                         FROM chauffeurs c JOIN utilisateurs u ON u.id = c.utilisateur_id WHERE c.id = ?");
    $st->execute([$chauffeur]);
    $c = $st->fetch();
    if (!$c) {
        $pb[] = 'Choisis un chauffeur.';
    } else {
        if (!$c['actif'])                          { $pb[] = "Le compte de {$c['nom']} est désactivé."; }
        if (!$c['disponible'])                     { $pb[] = "{$c['nom']} est indisponible" . ($c['motif_indisponibilite'] ? ' (' . mb_strtolower($c['motif_indisponibilite']) . ')' : '') . '.'; }
        if ($c['date_expiration_permis'] < $date)  { $pb[] = "Le permis de {$c['nom']} est expiré à cette date."; }
    }
    // Véhicule : pas en panne, assez de places
    $st = $pdo->prepare('SELECT immatriculation, capacite, etat FROM vehicules WHERE id = ?');
    $st->execute([$vehicule]);
    $v = $st->fetch();
    if (!$v) {
        $pb[] = 'Choisis un véhicule.';
    } else {
        if (in_array($v['etat'], ['en_maintenance', 'hors_service'], true)) {
            $pb[] = "Le bus {$v['immatriculation']} est " . ($v['etat'] === 'en_maintenance' ? 'en maintenance' : 'hors service') . '.';
        }
        $nb = nb_eleves_itineraire($pdo, $itin);
        if ($nb > (int) $v['capacite']) {
            $pb[] = "Le bus {$v['immatriculation']} a {$v['capacite']} places, mais l'itinéraire compte $nb élèves.";
        }
    }
    // Pas deux trajets en même temps pour le même chauffeur ou le même bus
    $chevauche = "SELECT i.nom, t.heure_debut, t.heure_fin FROM trajets t JOIN itineraires i ON i.id = t.itineraire_id
                  WHERE t.%s = ? AND t.date_trajet = ? AND t.statut <> 'annule' AND t.id <> ?
                    AND t.heure_debut < ? AND t.heure_fin > ? LIMIT 1";
    foreach (['chauffeur_id' => [$chauffeur, $c['nom'] ?? 'Ce chauffeur', 'a déjà'], 'vehicule_id' => [$vehicule, 'Le bus ' . ($v['immatriculation'] ?? ''), 'a déjà']] as $col => [$val, $qui, $verbe]) {
        if (!$val) { continue; }
        $st = $pdo->prepare(sprintf($chevauche, $col));
        $st->execute([$val, $date, $sauf, $fin, $debut]);
        if ($o = $st->fetch()) {
            $pb[] = "$qui $verbe un trajet de " . substr($o['heure_debut'], 0, 5) . ' à ' . substr($o['heure_fin'], 0, 5) . " (« {$o['nom']} »).";
        }
    }
    return $pb;
}

// Listes pour le formulaire de trajet
function listes_trajet(PDO $pdo): array {
    $itineraires = $pdo->query("SELECT i.id, i.nom, i.chauffeur_id, i.vehicule_id,
                                       (SELECT COUNT(*) FROM arrets ar WHERE ar.itineraire_id = i.id) AS nb_arrets,
                                       (SELECT COUNT(*) FROM affectations_eleves a JOIN eleves e ON e.id = a.eleve_id WHERE a.itineraire_id = i.id AND e.actif = 1) AS nb_eleves
                                FROM itineraires i ORDER BY i.nom")->fetchAll();
    $chauffeurs = [];
    foreach ($pdo->query("SELECT c.id, CONCAT_WS(' ', u.prenom, u.nom) AS nom, c.disponible, c.motif_indisponibilite, c.date_expiration_permis, u.actif
                          FROM chauffeurs c JOIN utilisateurs u ON u.id = c.utilisateur_id ORDER BY u.nom, u.prenom") as $c) {
        $c['probleme'] = !$c['actif'] ? 'compte désactivé'
                       : (!$c['disponible'] ? 'indisponible' . ($c['motif_indisponibilite'] ? ' : ' . mb_strtolower($c['motif_indisponibilite']) : '')
                       : ($c['date_expiration_permis'] < date('Y-m-d') ? 'permis expiré' : ''));
        $chauffeurs[] = $c;
    }
    $vehicules = [];
    foreach ($pdo->query('SELECT id, immatriculation, marque, capacite, etat FROM vehicules ORDER BY immatriculation') as $v) {
        $v['probleme'] = $v['etat'] === 'en_maintenance' ? 'en maintenance' : ($v['etat'] === 'hors_service' ? 'hors service' : '');
        $vehicules[] = $v;
    }
    return [$itineraires, $chauffeurs, $vehicules];
}

// Date en français : « dimanche 8 novembre 2026 »
function date_fr(string $date): string {
    $jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    $mois  = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $t = strtotime($date);
    return $jours[(int) date('w', $t)] . ' ' . (int) date('j', $t) . ' ' . $mois[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}
