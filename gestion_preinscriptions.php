<?php
// gestion_preinscriptions.php — Liste des préinscriptions reçues depuis le site public (admin)
// L'administrateur étudie une demande, puis la valide en saisissant le matricule : l'élève est alors ajouté automatiquement.
require_once 'commun.php';

$flash = lire_flash();
$identifiants = $_SESSION['identifiants_parent'] ?? null;   // affichés UNE seule fois après une validation
unset($_SESSION['identifiants_parent']);

try {
    $pdo->query('SELECT 1 FROM preinscriptions LIMIT 1');
    $tableOk = true;
} catch (PDOException $e) {
    $tableOk = false;
}

$q       = trim($_GET['q'] ?? '');
$statut  = array_key_exists($_GET['statut'] ?? '', STATUTS_PRE) || ($_GET['statut'] ?? '') === 'tous' ? $_GET['statut'] : 'a_traiter';
$page    = max(1, (int) ($_GET['page'] ?? 1));
$parPage = 12;
$lignes = []; $total = 0; $nbs = ['nouvelle' => 0, 'en_cours' => 0, 'validee' => 0, 'refusee' => 0];

if ($tableOk) {
    foreach ($pdo->query('SELECT statut, COUNT(*) n FROM preinscriptions GROUP BY statut') as $r) { $nbs[$r['statut']] = (int) $r['n']; }

    $where = ['1 = 1']; $p = [];
    if ($statut === 'a_traiter')      { $where[] = "pi.statut IN ('nouvelle','en_cours')"; }
    elseif ($statut !== 'tous')       { $where[] = 'pi.statut = ?'; $p[] = $statut; }
    if ($q !== '') {
        $where[] = "(pi.eleve_nom LIKE ? OR pi.eleve_prenom LIKE ? OR pi.parent_nom LIKE ? OR pi.parent_prenom LIKE ? OR pi.parent_email LIKE ? OR pi.reference LIKE ?)";
        $like = '%' . $q . '%';
        array_push($p, $like, $like, $like, $like, $like, $like);
    }
    $cond = implode(' AND ', $where);
    $st = $pdo->prepare("SELECT COUNT(*) FROM preinscriptions pi WHERE $cond");
    $st->execute($p);
    $total  = (int) $st->fetchColumn();
    $pages  = max(1, (int) ceil($total / $parPage));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $parPage;
    $st = $pdo->prepare("SELECT pi.*, c.nom AS classe, i.nom AS itineraire
                         FROM preinscriptions pi
                         LEFT JOIN classes c ON c.id = pi.classe_id
                         LEFT JOIN itineraires i ON i.id = pi.itineraire_id
                         WHERE $cond ORDER BY (pi.statut IN ('nouvelle','en_cours')) DESC, pi.date_creation DESC
                         LIMIT $parPage OFFSET $offset");
    $st->execute($p);
    $lignes = $st->fetchAll();
}
$pages = $pages ?? 1;
$retour = $_SERVER['QUERY_STRING'] ?? '';
$qs = fn(array $extra) => http_build_query(array_filter(array_merge(['q' => $q, 'statut' => $statut, 'page' => $page], $extra), fn($v) => $v !== '' && $v !== null && $v !== 1 && $v !== 'a_traiter'));

$cartes = [
    ['Nouvelles',  $nbs['nouvelle'], 'doc',       'bleu'],
    ['En cours',   $nbs['en_cours'], 'horloge',   'orange'],
    ['Validées',   $nbs['validee'],  'coche',     'vert'],
    ['Refusées',   $nbs['refusee'],  'croix',     'gris'],
];
$onglets = ['a_traiter' => 'À traiter', 'validee' => 'Validées', 'refusee' => 'Refusées', 'tous' => 'Toutes'];

haut_page('Préinscriptions', 'gestion_preinscriptions.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / Préinscriptions</div>
                <h1>Préinscriptions en ligne</h1>
                <p>Demandes reçues depuis le site. En validant avec un matricule, l'élève est ajouté automatiquement à la liste des élèves.</p>
            </div>
        </header>

        <?php afficher_flash($flash); ?>

        <?php if ($identifiants): ?>
        <div class="boite-identifiants" role="status">
            <h3>Compte parent créé — à communiquer au parent</h3>
            <div class="ligne-id"><span>E-mail : <code><?= h($identifiants['email']) ?></code></span><span>Mot de passe provisoire : <code><?= h($identifiants['mdp']) ?></code></span></div>
            <small>Ce mot de passe n'est affiché qu'une seule fois (il est enregistré chiffré). Demande au parent de le changer à sa première connexion.</small>
        </div>
        <?php endif; ?>

        <?php if (!$tableOk): ?>
            <section class="carte"><div class="vide"><?= icone('attention') ?><b>Tables manquantes</b>Exécute d'abord <code>sql/11_site_public.sql</code> et <code>sql/12_matricule_eleves.sql</code> dans phpMyAdmin.</div></section>
        <?php else: ?>

        <section class="kpis">
            <?php foreach ($cartes as [$titre, $val, $ico, $couleur]): ?>
                <div class="kpi"><div class="pic <?= $couleur ?>"><?= icone($ico) ?></div><div><strong><?= $val ?></strong><span><?= h($titre) ?></span></div></div>
            <?php endforeach; ?>
        </section>

        <section class="carte">
            <form class="filtres" method="get" action="gestion_preinscriptions.php">
                <div class="recherche"><?= icone('chercher') ?>
                    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Rechercher : enfant, parent, e-mail, référence"></div>
                <select name="statut" class="<?= $statut !== 'a_traiter' ? 'choisi' : '' ?>" aria-label="Statut">
                    <?php foreach ($onglets as $k => $lib): ?><option value="<?= $k ?>" <?= $statut === $k ? 'selected' : '' ?>><?= h($lib) ?></option><?php endforeach; ?>
                </select>
                <button class="btn btn-secondaire" type="submit"><?= icone('chercher') ?> Filtrer</button>
                <?php if ($q !== '' || $statut !== 'a_traiter'): ?><a class="lien-reset" href="gestion_preinscriptions.php">Effacer les filtres</a><?php endif; ?>
            </form>

            <div class="tableau">
            <?php if (!$lignes): ?>
                <div class="vide"><?= icone('vide') ?><b>Aucune préinscription ici</b>Les demandes envoyées depuis le site apparaîtront dans cette liste.</div>
            <?php else: ?>
                <table>
                    <thead><tr><th>Enfant</th><th>Parent</th><th class="col-masquable">Transport souhaité</th><th>Reçue le</th><th>Statut</th><th style="text-align:right">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($lignes as $r):
                        $nomEleve = trim($r['eleve_prenom'] . ' ' . $r['eleve_nom']);
                        [$lib, $cl] = STATUTS_PRE[$r['statut']] ?? [$r['statut'], 'aucun'];
                        $ouverte = in_array($r['statut'], ['nouvelle', 'en_cours'], true);
                    ?>
                    <tr>
                        <td><div class="eleve"><div class="avatar" style="background: <?= couleur_avatar($nomEleve) ?>"><?= h(initiales((string) $r['eleve_prenom'], $r['eleve_nom'])) ?></div>
                            <div><b><?= h($nomEleve) ?></b><span class="sous"><?= h($r['classe'] ?? '—') ?> · né(e) le <?= h(date('d/m/Y', strtotime($r['date_naissance']))) ?></span>
                            <span class="sous"><?= h($r['reference']) ?></span></div></div></td>
                        <td><b><?= h(trim($r['parent_prenom'] . ' ' . $r['parent_nom'])) ?></b> <span class="sous">(<?= h(libelle_lien($r['parent_lien'])) ?>)</span>
                            <span class="sous"><?= h($r['parent_email']) ?></span><span class="sous"><?= h($r['parent_telephone']) ?></span></td>
                        <td class="col-masquable"><?= $r['itineraire'] ? h($r['itineraire']) : '<span class="sous">Pas de préférence</span>' ?>
                            <?php if ($r['arret_souhaite']): ?><span class="sous">Arrêt : <?= h($r['arret_souhaite']) ?></span><?php endif; ?>
                            <?php if ($r['remarques']): ?><span class="sous">« <?= h($r['remarques']) ?> »</span><?php endif; ?></td>
                        <td class="heure"><?= h(date('d/m/Y H:i', strtotime($r['date_creation']))) ?></td>
                        <td><span class="badge <?= h($cl) ?>"><?= h($lib) ?></span>
                            <?php if ($r['statut'] === 'validee' && $r['matricule_attribue']): ?><span class="sous">Matricule <?= h($r['matricule_attribue']) ?></span><?php endif; ?>
                            <?php if ($r['statut'] === 'refusee' && $r['motif_refus']): ?><span class="sous"><?= h($r['motif_refus']) ?></span><?php endif; ?></td>
                        <td><div class="actions">
                        <?php if ($ouverte): ?>
                            <a class="btn btn-primaire" href="valider_preinscription.php?id=<?= (int) $r['id'] ?>"><?= icone('coche') ?> Valider</a>
                            <?php if ($r['statut'] === 'nouvelle'): ?>
                            <form method="post" action="traiter_preinscription.php">
                                <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="retour" value="<?= h($retour) ?>">
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="action" value="en_cours">
                                <button class="ib orange" title="Marquer « en cours »" aria-label="Marquer en cours : <?= h($nomEleve) ?>"><?= icone('horloge') ?></button>
                            </form>
                            <?php endif; ?>
                            <form method="post" action="traiter_preinscription.php" class="form-refus" data-nom="<?= h($nomEleve) ?>">
                                <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="retour" value="<?= h($retour) ?>">
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="action" value="refuser">
                                <input type="hidden" name="motif" value="">
                                <button class="ib rouge" title="Refuser" aria-label="Refuser : <?= h($nomEleve) ?>"><?= icone('croix') ?></button>
                            </form>
                        <?php elseif ($r['statut'] === 'validee' && $r['eleve_id']): ?>
                            <a class="btn btn-secondaire" href="modifier_eleve.php?id=<?= (int) $r['eleve_id'] ?>"><?= icone('oeil') ?> Voir l'élève</a>
                        <?php endif; ?>
                        </div></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            </div>

            <?php if ($pages > 1): ?>
            <div class="pagination">
                <span>Page <?= $page ?> sur <?= $pages ?> · <?= $total ?> demande<?= $total > 1 ? 's' : '' ?></span>
                <div class="pages"><?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i === $page ? 'cur' : '' ?>" href="gestion_preinscriptions.php?<?= h($qs(['page' => $i])) ?>"><?= $i ?></a><?php endfor; ?></div>
            </div>
            <?php endif; ?>
        </section>
        <?php endif; ?>

    <script>
        // Refuser : on demande un motif (facultatif), puis on envoie
        document.querySelectorAll('.form-refus').forEach(f => f.addEventListener('submit', e => {
            const m = prompt('Refuser la préinscription de « ' + f.dataset.nom + ' » ?\nMotif (facultatif, 255 caractères max) :');
            if (m === null) { e.preventDefault(); return; }
            f.elements.motif.value = m.slice(0, 255);
        }));
    </script>
<?php bas_page();
