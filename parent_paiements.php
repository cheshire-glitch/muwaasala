<?php
// parent_paiements.php — Espace parent : factures à payer (Waafi ou CAC Pay) et historique des paiements
require_once 'espace_parent.php';
require_once 'passerelles.php';

require_once 'parent_paiement_bloc.php';
$flash = $_SESSION['flash_p'] ?? null; unset($_SESSION['flash_p']);

$a_payer = factures_a_payer($pdo, (int) $moi['id']);

$st = $pdo->prepare("SELECT p.montant, p.methode, p.statut, p.date_creation, p.date_paiement, p.reference, p.libelle, f.periode, CONCAT_WS(' ', e.prenom, e.nom) AS eleve
    FROM paiements p JOIN factures f ON f.id = p.facture_id JOIN eleves e ON e.id = f.eleve_id
    WHERE p.parent_id = ? ORDER BY p.id DESC LIMIT 30");
$st->execute([(int) $moi['id']]);
$historique = $st->fetchAll();
$libStatut = ['en_attente' => ['À vérifier', 'gris'], 'reussi' => ['Payé', 'vert'], 'echoue' => ['Échoué', 'gris'],
              'rembourse_partiel' => ['Remboursé en partie', 'bleu'], 'rembourse' => ['Remboursé', 'bleu']];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php css_theme(); ?>
    <?php js_theme(); ?>
    <meta name="theme-color" content="#0b1b3f">
    <title>Mes paiements · Espace parent</title>
    <?php css_app(); ?>
    <style>
        .fact { background: #fff; border: 1px solid var(--bord); border-radius: 14px; padding: 14px; margin-bottom: 10px; }
        .hist { display: flex; justify-content: space-between; gap: 10px; padding: 12px 0; border-bottom: 1px solid var(--bord); }
        .hist:last-child { border-bottom: 0; } .hist small { display: block; color: var(--texte-2); }
    </style>
</head>
<body>
    <?php barre_parent('parent_paiements.php', ''); ?>
    <main class="contenu app-large">
        <?php tete_app('Mes paiements', 'Réglez vos factures de transport et retrouvez tous vos paiements.', 'piece'); ?>
        <?php if ($flash): ?><div class="alerte <?= h($flash[0]) ?>"><?= h($flash[1]) ?></div><?php endif; ?>

        <div class="app-deux">
            <div class="panneau">
                <?php bloc_a_payer($a_payer, $csrf, 'parent_paiements.php'); ?>
            </div>
            <div class="panneau">
                <h2>Historique</h2>
                <?php if (!$historique): ?><p class="vide">Aucun paiement pour l'instant.</p><?php endif; ?>
                <div class="liste-hist" <?= $historique ? '' : 'hidden' ?>>
                    <?php foreach ($historique as $p): [$lib, $coul] = $libStatut[$p['statut']] ?? [$p['statut'], 'gris']; ?>
                        <div class="hist">
                            <div><b><?= h($p['eleve']) ?> · <?= h(mois_p($p['periode'])) ?></b>
                                <small><?= h($p['libelle'] ?: $p['methode']) ?> · <?= h(date('d/m/Y H:i', strtotime($p['date_paiement'] ?: $p['date_creation']))) ?> · <?= h($p['reference']) ?></small></div>
                            <div style="text-align:right"><b><?= h(mnt($p['montant'])) ?></b><br><span class="pastille <?= $coul ?>"><?= h($lib) ?></span></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
