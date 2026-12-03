<?php
// itineraire_commun.php — Listes de chauffeurs et de véhicules pour le formulaire d'itinéraire
function listes_equipe(PDO $pdo): array {
    $chauffeurs = [];
    foreach ($pdo->query("SELECT c.id, CONCAT_WS(' ', u.prenom, u.nom) AS nom, c.disponible, c.date_expiration_permis, u.actif
                          FROM chauffeurs c JOIN utilisateurs u ON u.id = c.utilisateur_id ORDER BY u.nom, u.prenom") as $c) {
        $c['probleme'] = !$c['actif'] ? 'compte désactivé'
                       : (!$c['disponible'] ? 'indisponible'
                       : ($c['date_expiration_permis'] < date('Y-m-d') ? 'permis expiré' : ''));
        $chauffeurs[] = $c;
    }
    $vehicules = [];
    foreach ($pdo->query('SELECT id, immatriculation, capacite, etat FROM vehicules ORDER BY immatriculation') as $v) {
        $v['probleme'] = $v['etat'] === 'en_maintenance' ? 'en maintenance' : ($v['etat'] === 'hors_service' ? 'hors service' : '');
        $vehicules[] = $v;
    }
    return [$chauffeurs, $vehicules];
}
