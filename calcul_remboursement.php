<?php
// calcul_remboursement.php — LA règle de remboursement (un seul endroit à modifier)
//
//   prix par jour = montant du transport (la facture) ÷ 30
//   remboursement = prix par jour × nombre de jours d'absence du chauffeur
//
// Le remboursement est versé au parent concerné (celui qui a fait la réclamation).
function calcul_remboursement(float $montant_transport, int $jours_absence): array {
    $dec   = DEVISE === 'DJF' ? 0 : 2;
    $jours = max(0, min(30, $jours_absence));
    $prix_jour = $montant_transport / 30;
    $montant   = round($prix_jour * $jours, $dec);
    $f = fn(float $v) => number_format($v, $dec, ',', ' ') . ' ' . (DEVISE === 'DJF' ? 'FDJ' : DEVISE);
    return [
        'prix_jour' => round($prix_jour, $dec),
        'jours'     => $jours,
        'montant'   => $montant,
        'detail'    => $f($montant_transport) . ' ÷ 30 = ' . $f(round($prix_jour, $dec)) . ' par jour × ' . $jours . ' jour' . ($jours > 1 ? 's' : '') . ' = ' . $f($montant),
    ];
}
