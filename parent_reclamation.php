<?php
// parent_reclamation.php — Espace parent : « Se plaindre » (chauffeur absent) + suivi des réclamations.
// Le parent choisit le chauffeur de son enfant et le nombre de jours d'absence. Le financier calcule le remboursement.
require_once 'espace_parent.php';
require_once 'parent_paiement_bloc.php';   // mnt(), mois_p()

// Couples (enfant, chauffeur) autorisés : chauffeur titulaire de la ligne de l'enfant + chauffeurs ayant conduit cette ligne ces 90 derniers jours
function chauffeurs_de_mes_enfants(PDO $pdo, int $idParent): array {
    $base = "SELECT e.id AS eleve_id, CONCAT_WS(' ', e.prenom, e.nom) AS eleve, c.id AS chauffeur_id, CONCAT_WS(' ', u.prenom, u.nom) AS chauffeur
             FROM parent_eleve pe JOIN eleves e ON e.id = pe.eleve_id AND e.actif = 1
             JOIN affectations_eleves a ON a.eleve_id = e.id";
    $st = $pdo->prepare("$base JOIN itineraires i ON i.id = a.itineraire_id JOIN chauffeurs c ON c.id = i.chauffeur_id JOIN utilisateurs u ON u.id = c.utilisateur_id WHERE pe.parent_id = ?
        UNION
        $base JOIN trajets t ON t.itineraire_id = a.itineraire_id AND t.date_trajet >= ? JOIN chauffeurs c ON c.id = t.chauffeur_id JOIN utilisateurs u ON u.id = c.utilisateur_id WHERE pe.parent_id = ?
        ORDER BY eleve, chauffeur");
    $st->execute([$idParent, date('Y-m-d', strtotime('-90 days')), $idParent]);
    return $st->fetchAll();
}

$retour = function (string $type, string $texte) { $_SESSION['flash_p'] = [$type, $texte]; header('Location: parent_reclamation.php'); exit; };

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) { $retour('err', 'La page a expiré, réessaie.'); }
    $jours = (int) ($_POST['jours'] ?? 0);
    [$idEleve, $idChauffeur] = array_map('intval', array_pad(explode(':', (string) ($_POST['choix'] ?? '')), 2, 0));
    if ($jours < 1 || $jours > 30) { $retour('err', "Le nombre de jours d'absence doit être entre 1 et 30."); }
    $permis = array_filter(chauffeurs_de_mes_enfants($pdo, (int) $moi['id']), fn($c) => (int) $c['eleve_id'] === $idEleve && (int) $c['chauffeur_id'] === $idChauffeur);
    if (!$permis) { $retour('err', "Choisis le chauffeur de ton enfant dans la liste."); }

    // Base du calcul : la dernière facture PAYÉE de cet enfant
    $st = $pdo->prepare("SELECT id FROM factures WHERE eleve_id = ? AND parent_id = ? AND statut = 'payee' ORDER BY periode DESC, id DESC LIMIT 1");
    $st->execute([$idEleve, (int) $moi['id']]);
    $idFacture = (int) $st->fetchColumn();
    if (!$idFacture) { $retour('err', "Aucune facture payée pour cet enfant : la réclamation n'est possible qu'après un paiement validé."); }

    $st = $pdo->prepare("SELECT COUNT(*) FROM reclamations WHERE facture_id = ? AND parent_id = ? AND statut = 'en_attente'");
    $st->execute([$idFacture, (int) $moi['id']]);
    if ((int) $st->fetchColumn() > 0) { $retour('err', 'Tu as déjà une réclamation en attente pour cet enfant.'); }

    $pdo->prepare("INSERT INTO reclamations (parent_id, eleve_id, chauffeur_id, facture_id, jours_absence, statut, date_creation) VALUES (?, ?, ?, ?, ?, 'en_attente', ?)")
        ->execute([(int) $moi['id'], $idEleve, $idChauffeur, $idFacture, $jours, date('Y-m-d H:i:s')]);
    $retour('ok', 'Réclamation envoyée ✅ Le service financier calcule ton remboursement.');
}

$flash = $_SESSION['flash_p'] ?? null; unset($_SESSION['flash_p']);
$choix = chauffeurs_de_mes_enfants($pdo, (int) $moi['id']);
$st = $pdo->prepare("SELECT r.*, CONCAT_WS(' ', e.prenom, e.nom) AS eleve, CONCAT_WS(' ', u.prenom, u.nom) AS chauffeur, rb.montant AS rembourse
    FROM reclamations r JOIN eleves e ON e.id = r.eleve_id JOIN chauffeurs c ON c.id = r.chauffeur_id JOIN utilisateurs u ON u.id = c.utilisateur_id
    LEFT JOIN remboursements rb ON rb.id = r.remboursement_id
    WHERE r.parent_id = ? ORDER BY r.id DESC LIMIT 30");
$st->execute([(int) $moi['id']]);
$mes = $st->fetchAll();
$lib = ['en_attente' => ['En cours de traitement', 'gris'], 'remboursee' => ['Remboursée', 'vert'], 'rejetee' => ['Refusée', 'gris']];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php css_theme(); ?>
    <?php js_theme(); ?>
    <meta name="theme-color" content="#0b1b3f">
    <title>Réclamation · Espace parent</title>
    <?php css_app(); ?>
    <style>
        .carte-f { background: #fff; border: 1px solid var(--bord); border-radius: 14px; padding: 16px; margin-bottom: 14px; }
        .carte-f label { display: block; font-weight: 700; margin: 12px 0 6px; }
        .carte-f select, .carte-f input[type=number] { width: 100%; box-sizing: border-box; font: inherit; font-size: 16px; padding: 12px; border: 1px solid #cbd5e1; border-radius: 10px; background: #fff; }
        .carte-f .aide { font-size: 13px; color: var(--texte-2); margin-top: 6px; }
        .envoyer { width: 100%; margin-top: 16px; padding: 14px; border: 0; border-radius: 12px; font: inherit; font-weight: 700; font-size: 16px; color: #fff; background: #dc2626; cursor: pointer; }
        .hist { display: flex; justify-content: space-between; gap: 10px; padding: 12px 0; border-bottom: 1px solid var(--bord); }
        .hist:last-child { border-bottom: 0; } .hist small { display: block; color: var(--texte-2); }
    </style>
</head>
<body>
    <?php barre_parent('parent_reclamation.php', ''); ?>
    <main class="contenu app-large">
        <?php tete_app('Réclamation', "Le chauffeur n'est pas venu ? Déclarez les jours d'absence : vous serez remboursé.", 'alerte', 'rouge'); ?>
        <?php if ($flash): ?><div class="alerte <?= h($flash[0]) ?>"><?= h($flash[1]) ?></div><?php endif; ?>

        <div class="app-deux">
            <div class="panneau">

        <h2>Le chauffeur a été absent ?</h2>
        <?php if (!$choix): ?>
            <p class="vide">Aucun chauffeur trouvé : ton enfant n'est pas encore affecté à un itinéraire.</p>
        <?php else: ?>
        <form class="carte-f" method="post">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <label for="choix">Chauffeur de mon enfant</label>
            <select id="choix" name="choix" required>
                <option value="">Choisir…</option>
                <?php foreach ($choix as $c): ?>
                    <option value="<?= (int) $c['eleve_id'] ?>:<?= (int) $c['chauffeur_id'] ?>"><?= h($c['chauffeur']) ?> — chauffeur de <?= h($c['eleve']) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="jours">Nombre de jours où il était absent</label>
            <input id="jours" name="jours" type="number" min="1" max="30" inputmode="numeric" required placeholder="Ex. : 3">
            <div class="aide">Le remboursement est calculé par le service financier : montant du transport ÷ 30 jours × nombre de jours d'absence.</div>
            <button class="envoyer" type="submit">Valider ma réclamation</button>
        </form>
        <?php endif; ?>

            </div>
            <div class="panneau">
        <h2>Mes réclamations</h2>
        <?php if (!$mes): ?><p class="vide">Aucune réclamation.</p><?php endif; ?>
        <div class="liste-hist" <?= $mes ? '' : 'hidden' ?>>
            <?php foreach ($mes as $r): [$t, $coul] = $lib[$r['statut']] ?? [$r['statut'], 'gris']; ?>
                <div class="hist">
                    <div><b><?= h($r['eleve']) ?></b>
                        <small>Chauffeur : <?= h($r['chauffeur']) ?> · <?= (int) $r['jours_absence'] ?> jour<?= $r['jours_absence'] > 1 ? 's' : '' ?> d'absence</small>
                        <small><?= h(date('d/m/Y', strtotime($r['date_creation']))) ?></small></div>
                    <div style="text-align:right"><span class="pastille <?= $coul ?>"><?= h($t) ?></span>
                        <?php if ($r['rembourse'] !== null): ?><br><b>+ <?= h(mnt($r['rembourse'])) ?></b><?php endif; ?></div>
                </div>
            <?php endforeach; ?>
        </div>
            </div>
        </div>
    </main>
</body>
</html>
