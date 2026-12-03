<?php
// vehicule_commun.php — États possibles d'un véhicule (libellé et couleur du badge)
const ETATS_VEHICULE = [
    'disponible'     => ['Disponible',     'actif'],
    'en_service'     => ['En service',     'bleu'],
    'en_maintenance' => ['En maintenance', 'aucun'],
    'hors_service'   => ['Hors service',   'rouge'],
];
// Un véhicule en maintenance ou hors service ne peut pas faire de trajet
const ETATS_BLOQUANTS = ['en_maintenance', 'hors_service'];
