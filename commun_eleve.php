<?php
// commun_eleve.php — Code partagé par toutes les pages « Élèves »
// (sécurité, connexion, fonctions utiles, menu)
require_once __DIR__ . '/securite.php';   // session sécurisée (même session que login.php) + en-têtes
require_once 'config.php';   // doit créer la variable $pdo (connexion PDO)
require_once __DIR__ . '/admin_fonctions.php';   // statuts des préinscriptions, matricule, compteurs du menu

// Réservé aux administrateurs
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// Affiche un texte sans risque (protection XSS)
function h($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }

// Jeton anti-falsification (CSRF) pour tous les formulaires
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$csrf = $_SESSION['csrf'];
function verifier_csrf(): bool {
    return hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '');
}

// Message affiché une fois sur la page suivante
function flash(string $type, string $texte): void { $_SESSION['flash'] = [$type, $texte]; }
function lire_flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }

// Retour à la liste en gardant les filtres
function retour_liste(): void {
    parse_str($_POST['retour'] ?? '', $r);
    $r = array_intersect_key($r, array_flip(['q', 'classe', 'itineraire', 'statut', 'page']));
    header('Location: gestion_eleve.php' . ($r ? '?' . http_build_query($r) : ''));
    exit;
}

// La gestion des parents est activée seulement si les tables existent
try {
    $pdo->query('SELECT utilisateur_id FROM parents WHERE 1 = 0');
    $pdo->query('SELECT parent_id FROM parent_eleve WHERE 1 = 0');
    $aParents = true;
} catch (PDOException $e) {
    $aParents = false;
}

// Affecte un élève à un itinéraire (0 = aucun) avec ses arrêts de montée et de descente.
// Par défaut : premier arrêt pour la montée, dernier arrêt (l'école) pour la descente.
function affecter(PDO $pdo, int $eleve, int $itin, int $montee, int $descente): void {
    $pdo->prepare('DELETE FROM affectations_eleves WHERE eleve_id = ?')->execute([$eleve]);
    if ($itin <= 0) { return; }
    $q = $pdo->prepare('SELECT id FROM arrets WHERE itineraire_id = ? ORDER BY ordre');
    $q->execute([$itin]);
    $ids = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
    if (!$ids) { throw new RuntimeException('Cet itinéraire n\'a aucun arrêt.'); }
    if (!in_array($montee, $ids, true))   { $montee = $ids[0]; }
    if (!in_array($descente, $ids, true)) { $descente = end($ids); }
    $pdo->prepare('INSERT INTO affectations_eleves (eleve_id, itineraire_id, arret_montee_id, arret_descente_id) VALUES (?, ?, ?, ?)')
        ->execute([$eleve, $itin, $montee, $descente]);
}

// Lie un élève à un parent (0 = aucun)
function lier_parent(PDO $pdo, int $eleve, int $parent, string $lien): void {
    $pdo->prepare('DELETE FROM parent_eleve WHERE eleve_id = ?')->execute([$eleve]);
    if ($parent > 0) {
        $pdo->prepare('INSERT INTO parent_eleve (parent_id, eleve_id, lien) VALUES (?, ?, ?)')->execute([$parent, $eleve, $lien]);
    }
}

// Listes pour les formulaires
function listes_formulaire(PDO $pdo, bool $aParents): array {
    $classes     = $pdo->query('SELECT id, nom FROM classes ORDER BY id')->fetchAll();
    $itineraires = $pdo->query('SELECT id, nom FROM itineraires ORDER BY nom')->fetchAll();
    $arrets = array_map(fn($a) => ['id' => (int) $a['id'], 'itineraire_id' => (int) $a['itineraire_id'], 'nom' => $a['nom']],
        $pdo->query('SELECT id, itineraire_id, nom FROM arrets ORDER BY itineraire_id, ordre')->fetchAll());
    $parents = $aParents
        ? $pdo->query("SELECT p.id, CONCAT(u.nom, ' ', u.prenom) AS nom FROM parents p JOIN utilisateurs u ON u.id = p.utilisateur_id ORDER BY u.nom, u.prenom")->fetchAll()
        : [];
    return [$classes, $itineraires, $arrets, $parents];
}

// Icônes (dessins vectoriels, aucun fichier externe nécessaire)
function icone(string $nom): string {
    $d = [
        'bus'       => '<rect x="4" y="3" width="16" height="15" rx="3"/><path d="M4 11h16M8 18v2M16 18v2"/><circle cx="8" cy="14.5" r="1"/><circle cx="16" cy="14.5" r="1"/>',
        'tableau'   => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'eleves'    => '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/>',
        'parents'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.4-5.5 6.5-5.5s5.7 2 6.5 5.5"/><circle cx="17" cy="9" r="2.5"/><path d="M17 14.5c2.4 0 4 1.6 4.5 4.5"/>',
        'chauffeur' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.5"/><path d="M12 3v6.5M4.5 15l5.3-1.7M19.5 15l-5.3-1.7"/>',
        'carte'     => '<path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2Z"/><path d="M9 4v14M15 6v14"/>',
        'enveloppe' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'horloge'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'sortie'    => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l-5-5 5-5M5 12h11"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'chercher'  => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'crayon'    => '<path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/>',
        'pause'     => '<rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/>',
        'lecture'   => '<path d="M7 5v14l12-7L7 5Z"/>',
        'poubelle'  => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'coche'     => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'attention' => '<path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4M12 17h.01"/>',
        'retour'    => '<path d="M15 6l-6 6 6 6"/>',
        'disque'    => '<path d="M5 4h11l3 3v13H5V4Z"/><path d="M8 4v5h7V4M8 20v-6h8v6"/>',
        'vide'      => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M8.5 11h5"/>',
    ][$nom] ?? '';
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

// Initiales et couleur d'avatar pour un nom
function initiales(string $prenom, string $nom): string {
    return mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
}
function couleur_avatar(string $texte): string {
    $c = ['#2563eb', '#0d9488', '#7c3aed', '#db2777', '#ea580c', '#0891b2', '#4f46e5', '#16a34a'];
    return $c[abs(crc32($texte)) % count($c)];
}

// Début de page HTML + menu latéral
function haut_page(string $titre, string $actif = 'gestion_eleve.php'): void {
    $nomAdmin = trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')) ?: 'Administrateur';
    $liens = [
        ['admin_dash.php',          'tableau',   'Tableau de bord'],
        ['gestion_eleve.php',       'eleves',    'Élèves'],
        ['gestion_parents.php',     'parents',   'Parents'],
        ['gestion_chauffeurs.php',  'chauffeur', 'Chauffeurs'],
        ['gestion_vehicules.php',   'bus',       'Véhicules'],
        ['gestion_itineraires.php', 'carte',     'Itinéraires'],
        ['gestion_trajets.php',     'horloge',   'Trajets'],
        ['gestion_preinscriptions.php', 'coche', 'Préinscriptions'],
        ['admin_messages.php',      'enveloppe', 'Messages'],
    ];
    // Nombre de messages « Contact us » non lus (0 si la table n'existe pas encore)
    global $pdo;
    try { $nbMsg = (int) $pdo->query('SELECT COUNT(*) FROM messages_contact WHERE lu = 0')->fetchColumn(); } catch (Throwable $e) { $nbMsg = 0; }
    $nbPre = compteurs_menu($pdo)['pre'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php css_theme(); ?>
    <?php js_theme(); ?>
    <title><?= h($titre) ?> · Transport scolaire</title>
    <?php css_transport(); ?>
</head>
<body class="admin">
    <div class="voile-menu" id="voileMenu"></div>
    <nav class="menu" id="menuAdmin">
        <div class="marque">
            <div class="pastille"><?= icone('bus') ?></div>
            <div><b>Transport scolaire</b><small>Administration</small></div>
        </div>
        <div class="titre-nav">Navigation</div>
        <?php foreach ($liens as [$url, $ico, $texte]): ?>
            <a href="<?= $url ?>" class="lien<?= $url === $actif ? ' actif' : '' ?>"><?= icone($ico) ?> <?= $texte ?><?php if ($url === 'admin_messages.php' && $nbMsg > 0): ?> <span class="badge rouge" style="margin-left:auto"><?= $nbMsg ?></span><?php endif; ?><?php if ($url === 'gestion_preinscriptions.php' && $nbPre > 0): ?> <span class="badge rouge" style="margin-left:auto"><?= $nbPre ?></span><?php endif; ?></a>
        <?php endforeach; ?>
        <div data-zone-theme></div>   <!-- pastilles de couleur (theme.js) -->
    </nav>
    <div class="zone-principale">
        <header class="topbar">
            <button type="button" class="burger-admin" id="burgerAdmin" aria-label="Ouvrir le menu" aria-controls="menuAdmin" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
            <div class="tb-titre"><small>Administration</small><b><?= h($titre) ?></b></div>
            <span class="tb-date"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg> <?php $j = ['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi']; $m = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre']; echo ucfirst($j[(int) date('w')]) . ' ' . (int) date('j') . ' ' . $m[(int) date('n') - 1]; ?></span>
            <a class="tb-icone" href="admin_messages.php" title="À traiter"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/></svg><?php if (($nbMsg + $nbPre) > 0): ?><span class="tb-pastille"><?= ($nbMsg + $nbPre) ?></span><?php endif; ?></a>
            <div class="tb-profil">
                <div class="av"><?= h(initiales($_SESSION['prenom'] ?? 'A', $_SESSION['nom'] ?? '')) ?></div>
                <div class="tb-qui"><b><?= h($nomAdmin) ?></b><small>Administrateur</small></div>
                <a href="logout.php" class="tb-sortie" title="Se déconnecter" aria-label="Se déconnecter"><?= icone('sortie') ?></a>
            </div>
        </header>
    <main class="principal">
<?php }

// Message de succès / d'erreur
function afficher_flash(?array $flash): void {
    if (!$flash) { return; } ?>
    <div class="alerte <?= h($flash[0]) ?>" role="status">
        <?= icone($flash[0] === 'ok' ? 'coche' : 'attention') ?>
        <span><?= h($flash[1]) ?></span>
        <button class="fermer" type="button" onclick="this.parentElement.remove()" aria-label="Fermer">×</button>
    </div>
<?php }

function bas_page(): void { ?>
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
