<?php
// financier_commun.php — Code partagé par les pages de l'espace financier
// (sécurité, fonctions utiles, menu). Réservé au rôle « financier ».
require_once __DIR__ . '/securite.php';   // session sécurisée + en-têtes
require_once 'config.php';        // crée $pdo
require_once 'passerelles.php';   // paiements en ligne + fuseau horaire + DEVISE

if (($_SESSION['role'] ?? '') !== 'financier') {
    if (isset($_GET['json'])) { http_response_code(401); exit; }
    header('Location: login.php');
    exit;
}
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
exiger_compte_actif($pdo, 'financier');

function h($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }

if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$csrf = $_SESSION['csrf'];
function verifier_csrf(): bool { return hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? ''); }

function flash(string $type, string $texte): void { $_SESSION['flash'] = [$type, $texte]; }
function lire_flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }

// Montant lisible : 12 500 FDJ
function fdj($m): string { return number_format((float) $m, DEVISE === 'DJF' ? 0 : 2, ',', ' ') . ' ' . (DEVISE === 'DJF' ? 'FDJ' : DEVISE); }
function mois_fr(string $ym): string {
    $m = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
    return $m[(int) substr($ym, 5, 2) - 1] . ' ' . substr($ym, 0, 4);
}
function date_fr(?string $d): string { return $d ? date('d/m/Y H:i', strtotime($d)) : '—'; }
// Une valeur unique lue dans la base
function val(PDO $pdo, string $sql, array $args = []) { $st = $pdo->prepare($sql); $st->execute($args); return $st->fetchColumn(); }

// Badges de statut : [texte, classe CSS]
function badge_paiement(string $s): string {
    $t = ['en_attente' => ['À vérifier', 'aucun'], 'reussi' => ['Validé', 'actif'], 'echoue' => ['Échoué', 'rouge'],
          'rembourse_partiel' => ['Remboursé en partie', 'bleu'], 'rembourse' => ['Remboursé', 'inactif']][$s] ?? [$s, 'inactif'];
    return '<span class="badge ' . $t[1] . '">' . h($t[0]) . '</span>';
}
function badge_facture(string $s): string {
    $t = ['impayee' => ['Impayée', 'aucun'], 'payee' => ['Payée', 'actif'], 'annulee' => ['Annulée', 'inactif']][$s] ?? [$s, 'inactif'];
    return '<span class="badge ' . $t[1] . '">' . h($t[0]) . '</span>';
}
function badge_remboursement(string $s): string {
    $t = ['en_cours' => ['En cours', 'aucun'], 'effectue' => ['Effectué', 'actif'], 'a_faire_manuellement' => ['À envoyer', 'aucun'], 'echoue' => ['Échoué', 'rouge']][$s] ?? [$s, 'inactif'];
    return '<span class="badge ' . $t[1] . '">' . h($t[0]) . '</span>';
}
function nom_methode(string $m): string { return ['carte' => 'Carte bancaire', 'waafi' => 'Waafi', 'dmoney' => 'D-Money', 'cacpay' => 'CAC Pay', 'especes' => 'Espèces'][$m] ?? $m; }
function badge_reclamation(string $s): string {
    $t = ['en_attente' => ['À traiter', 'aucun'], 'remboursee' => ['Remboursée', 'actif'], 'rejetee' => ['Rejetée', 'inactif']][$s] ?? [$s, 'inactif'];
    return '<span class="badge ' . $t[1] . '">' . h($t[0]) . '</span>';
}

function ico(string $nom): string {
    $d = [
        'tableau' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'facture' => '<path d="M6 3h9l4 4v14H6V3Z"/><path d="M14 3v5h5M9 13h7M9 17h7"/>',
        'carte'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h3"/>',
        'retour'  => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>',
        'sortie'  => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l-5-5 5-5M5 12h11"/>',
        'chercher'=> '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'plus'    => '<path d="M12 5v14M5 12h14"/>',
        'coche'   => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'attention'=> '<path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4M12 17h.01"/>',
        'piece'   => '<circle cx="12" cy="12" r="9"/><path d="M14.5 9.2c-.6-.8-1.5-1.2-2.6-1.2-1.6 0-2.7.9-2.7 2s.9 1.7 2.8 2 2.8.9 2.8 2-1.1 2-2.8 2c-1.2 0-2.2-.5-2.8-1.3M12 6v2M12 16v2"/>',
        'annuler' => '<circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/>',
        'plainte' => '<path d="M4 5h16v11H9l-5 4V5Z"/><path d="M9 9h6M9 12h4"/>',
        'vide'    => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M8.5 11h5"/>',
    ][$nom] ?? '';
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

function initiales(string $prenom, string $nom): string { return mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1)); }

// Début de page HTML + menu latéral
function haut_fin(string $titre, string $actif): void {
    global $pdo;
    try { $nbRec = (int) $pdo->query("SELECT COUNT(*) FROM reclamations WHERE statut = 'en_attente'")->fetchColumn(); } catch (Throwable $e) { $nbRec = 0; }
    $nom = trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')) ?: 'Financier';
    $liens = [
        ['financier_dash.php',          'tableau', 'Tableau de bord'],
        ['financier_factures.php',      'facture', 'Factures'],
        ['financier_paiements.php',     'carte',   'Paiements'],
        ['financier_reclamations.php',  'plainte', 'Réclamations'],
        ['financier_remboursements.php','retour',  'Remboursements'],
    ];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php css_theme(); ?>
    <?php js_theme(); ?>
    <title><?= h($titre) ?> · Espace financier</title>
    <?php css_transport(); ?>
</head>
<body class="admin">
    <div class="voile-menu" id="voileMenu"></div>
    <nav class="menu" id="menuAdmin">
        <div class="marque">
            <div class="pastille"><?= ico('piece') ?></div>
            <div><b>Transport scolaire</b><small>Finances</small></div>
        </div>
        <div class="titre-nav">Navigation</div>
        <?php foreach ($liens as [$url, $i, $texte]): ?>
            <a href="<?= $url ?>" class="lien<?= $url === $actif ? ' actif' : '' ?>"><?= ico($i) ?> <?= $texte ?><?php if ($url === 'financier_reclamations.php' && $nbRec > 0): ?> <span class="badge rouge" style="margin-left:auto"><?= $nbRec ?></span><?php endif; ?></a>
        <?php endforeach; ?>
        <div data-zone-theme></div>   <!-- pastilles de couleur (theme.js) -->
    </nav>
    <div class="zone-principale">
        <header class="topbar">
            <button type="button" class="burger-admin" id="burgerAdmin" aria-label="Ouvrir le menu" aria-controls="menuAdmin" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
            <div class="tb-titre"><small>Finances</small><b><?= h($titre) ?></b></div>
            <span class="tb-date"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg> <?php $j = ['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi']; $m = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre']; echo ucfirst($j[(int) date('w')]) . ' ' . (int) date('j') . ' ' . $m[(int) date('n') - 1]; ?></span>
            <a class="tb-icone" href="financier_reclamations.php" title="À traiter"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/></svg><?php if (($nbRec) > 0): ?><span class="tb-pastille"><?= ($nbRec) ?></span><?php endif; ?></a>
            <div class="tb-profil">
                <div class="av"><?= h(initiales($_SESSION['prenom'] ?? 'F', $_SESSION['nom'] ?? '')) ?></div>
                <div class="tb-qui"><b><?= h($nom) ?></b><small>Financier</small></div>
                <a href="logout.php" class="tb-sortie" title="Se déconnecter" aria-label="Se déconnecter"><?= ico('sortie') ?></a>
            </div>
        </header>
    <main class="principal">
<?php }

function afficher_flash(?array $flash): void {
    if (!$flash) { return; } ?>
    <div class="alerte <?= h($flash[0]) ?>" role="status">
        <?= ico($flash[0] === 'ok' ? 'coche' : 'attention') ?>
        <span><?= h($flash[1]) ?></span>
        <button class="fermer" type="button" onclick="this.parentElement.remove()" aria-label="Fermer">×</button>
    </div>
<?php }

function bas_fin(): void { ?>
    </main>
    </div>
    <script>
        // Menu latéral en « tiroir » sur téléphone
        (function () {
            const b = document.getElementById('burgerAdmin'), m = document.getElementById('menuAdmin'), v = document.getElementById('voileMenu');
            const basculer = (o) => { document.body.classList.toggle('menu-ouvert', o); b.setAttribute('aria-expanded', o ? 'true' : 'false'); };
            b.addEventListener('click', () => basculer(!document.body.classList.contains('menu-ouvert')));
            v.addEventListener('click', () => basculer(false));
            document.addEventListener('keydown', e => { if (e.key === 'Escape') basculer(false); });
        })();
    </script>
</body>
</html>
<?php }

// Pagination simple : $params = filtres à garder dans les liens
function pager(int $total, int $page, int $parPage, array $params, string $page_url): void {
    $pages = max(1, (int) ceil($total / $parPage));
    if ($total === 0) { return; }
    $lien = fn(int $p) => $page_url . '?' . http_build_query(array_merge($params, ['page' => $p])); ?>
    <div class="pagination">
        <span><?= $total ?> résultat<?= $total > 1 ? 's' : '' ?> · page <?= $page ?> sur <?= $pages ?></span>
        <div class="pages">
            <?php if ($page > 1): ?><a href="<?= h($lien($page - 1)) ?>">‹</a><?php endif; ?>
            <?php for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++): ?>
                <a href="<?= h($lien($p)) ?>" class="<?= $p === $page ? 'cur' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <?php if ($page < $pages): ?><a href="<?= h($lien($page + 1)) ?>">›</a><?php endif; ?>
        </div>
    </div>
<?php }
