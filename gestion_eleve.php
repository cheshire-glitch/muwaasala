<?php
// gestion_eleve.php — Liste des élèves (recherche, filtres, actions)
require_once 'commun_eleve.php';
require_once 'matricule_outils.php';

$flash = lire_flash();

// ===== Filtres =====
$q       = trim($_GET['q'] ?? '');
$fclasse = (int) ($_GET['classe'] ?? 0);
$fitin   = (int) ($_GET['itineraire'] ?? 0);   // -1 = sans itinéraire
$fstatut = in_array($_GET['statut'] ?? '', ['actif', 'inactif'], true) ? $_GET['statut'] : '';
$page    = max(1, (int) ($_GET['page'] ?? 1));
$parPage = 12;

$where = ['1 = 1'];
$p = [];
if ($q !== '') {
    $where[] = "(e.nom LIKE ? OR e.prenom LIKE ? OR CONCAT(e.prenom, ' ', e.nom) LIKE ? OR e.matricule LIKE ?)";
    $like = '%' . $q . '%';
    array_push($p, $like, $like, $like, $like);
}
if ($fclasse > 0)           { $where[] = 'e.classe_id = ?'; $p[] = $fclasse; }
if ($fstatut === 'actif')   { $where[] = 'e.actif = 1'; }
if ($fstatut === 'inactif') { $where[] = 'e.actif = 0'; }
if ($fitin > 0) {
    $where[] = 'EXISTS (SELECT 1 FROM affectations_eleves a WHERE a.eleve_id = e.id AND a.itineraire_id = ?)';
    $p[] = $fitin;
} elseif ($fitin === -1) {
    $where[] = 'NOT EXISTS (SELECT 1 FROM affectations_eleves a WHERE a.eleve_id = e.id)';
}
$cond = implode(' AND ', $where);

$st = $pdo->prepare("SELECT COUNT(*) FROM eleves e WHERE $cond");
$st->execute($p);
$total  = (int) $st->fetchColumn();
$pages  = max(1, (int) ceil($total / $parPage));
$page   = min($page, $pages);
$offset = ($page - 1) * $parPage;

$selParent = $aParents
    ? "(SELECT pe.lien FROM parent_eleve pe WHERE pe.eleve_id = e.id ORDER BY pe.id LIMIT 1) AS lien,
       (SELECT CONCAT(u.nom, ' ', u.prenom) FROM parent_eleve pe JOIN parents pa ON pa.id = pe.parent_id JOIN utilisateurs u ON u.id = pa.utilisateur_id WHERE pe.eleve_id = e.id ORDER BY pe.id LIMIT 1) AS parent"
    : "NULL AS lien, NULL AS parent";
$st = $pdo->prepare("
    SELECT e.id, e.nom, e.prenom, e.matricule, e.date_naissance, e.adresse, e.actif, e.photo, c.nom AS classe,
           i.nom AS itineraire, am.nom AS montee, ad.nom AS descente,
           $selParent
    FROM eleves e
    LEFT JOIN classes c              ON c.id = e.classe_id
    LEFT JOIN affectations_eleves a  ON a.eleve_id = e.id
    LEFT JOIN itineraires i          ON i.id = a.itineraire_id
    LEFT JOIN arrets am              ON am.id = a.arret_montee_id
    LEFT JOIN arrets ad              ON ad.id = a.arret_descente_id
    WHERE $cond
    ORDER BY e.nom, e.prenom
    LIMIT $parPage OFFSET $offset");
$st->execute($p);
$eleves = $st->fetchAll();

$prochainMatricule = generer_matricule($pdo);
$classes     = $pdo->query('SELECT id, nom FROM classes ORDER BY id')->fetchAll();
$itineraires = $pdo->query('SELECT id, nom FROM itineraires ORDER BY nom')->fetchAll();

// Compteurs du haut de page
$tot  = (int) $pdo->query('SELECT COUNT(*) FROM eleves')->fetchColumn();
$act  = (int) $pdo->query('SELECT COUNT(*) FROM eleves WHERE actif = 1')->fetchColumn();
$sans = (int) $pdo->query('SELECT COUNT(*) FROM eleves e WHERE e.actif = 1 AND NOT EXISTS (SELECT 1 FROM affectations_eleves a WHERE a.eleve_id = e.id)')->fetchColumn();
$cartes = [
    ['Élèves au total',  $tot,        'eleves',    'bleu'],
    ['Élèves actifs',    $act,        'coche',     'vert'],
    ['Élèves inactifs',  $tot - $act, 'pause',     'gris'],
    ['Actifs sans itinéraire', $sans, 'attention', 'orange'],
];
// Lien de pagination qui garde les filtres
$qs = fn(array $extra) => http_build_query(array_filter(
    array_merge(['q' => $q, 'classe' => $fclasse, 'itineraire' => $fitin, 'statut' => $fstatut], $extra),
    fn($v) => $v !== '' && $v !== 0 && $v !== null
));
$retour   = $_SERVER['QUERY_STRING'] ?? '';
$filtre   = $q !== '' || $fclasse || $fitin || $fstatut !== '';
$debut    = $total ? $offset + 1 : 0;
$fin      = min($offset + $parPage, $total);

haut_page('Élèves');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / Élèves</div>
                <h1>Gestion des élèves</h1>
                <p>Inscris les élèves au transport, affecte-les à un itinéraire et gère leur statut.</p>
            </div>
            <a class="btn btn-primaire" href="ajouter_eleve.php"><?= icone('plus') ?> Ajouter un élève</a>
        </header>

        <?php afficher_flash($flash); ?>

        <section class="kpis">
            <?php foreach ($cartes as [$titre, $val, $ico, $couleur]): ?>
                <div class="kpi">
                    <div class="pic <?= $couleur ?>"><?= icone($ico) ?></div>
                    <div><strong><?= $val ?></strong><span><?= h($titre) ?></span></div>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="carte">
            <!-- Filtres : la liste se met à jour dès qu'on change un choix -->
            <form class="filtres" method="get" action="gestion_eleve.php" id="formFiltres">
                <div class="recherche">
                    <?= icone('chercher') ?>
                    <input type="search" name="q" id="champRecherche" value="<?= h($q) ?>" placeholder="Rechercher par nom, prénom ou matricule" <?= $q !== '' ? 'autofocus' : '' ?>>
                </div>
                <select name="classe" class="<?= $fclasse ? 'choisi' : '' ?>" aria-label="Classe">
                    <option value="0">Toutes les classes</option>
                    <?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>" <?= $fclasse === (int) $c['id'] ? 'selected' : '' ?>><?= h($c['nom']) ?></option><?php endforeach; ?>
                </select>
                <select name="itineraire" class="<?= $fitin ? 'choisi' : '' ?>" aria-label="Itinéraire">
                    <option value="0">Tous les itinéraires</option>
                    <option value="-1" <?= $fitin === -1 ? 'selected' : '' ?>>Sans itinéraire</option>
                    <?php foreach ($itineraires as $it): ?><option value="<?= $it['id'] ?>" <?= $fitin === (int) $it['id'] ? 'selected' : '' ?>><?= h($it['nom']) ?></option><?php endforeach; ?>
                </select>
                <select name="statut" class="<?= $fstatut !== '' ? 'choisi' : '' ?>" aria-label="Statut">
                    <option value="">Tous les statuts</option>
                    <option value="actif" <?= $fstatut === 'actif' ? 'selected' : '' ?>>Actifs</option>
                    <option value="inactif" <?= $fstatut === 'inactif' ? 'selected' : '' ?>>Inactifs</option>
                </select>
                <button class="btn btn-secondaire" type="submit"><?= icone('chercher') ?> Filtrer</button>
                <?php if ($filtre): ?><a class="lien-reset" href="gestion_eleve.php">Effacer les filtres</a><?php endif; ?>
            </form>

            <div class="tableau">
            <?php if (!$eleves): ?>
                <div class="vide">
                    <?= icone('vide') ?>
                    <b><?= $filtre ? 'Aucun élève ne correspond à ces filtres' : 'Aucun élève pour le moment' ?></b>
                    <?= $filtre ? 'Essaie d\'autres critères ou efface les filtres.' : 'Clique sur « Ajouter un élève » pour commencer.' ?>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Élève</th>
                            <th>Classe</th>
                            <?php if ($aParents): ?><th class="col-masquable">Parent</th><?php endif; ?>
                            <th>Itinéraire</th>
                            <th>Statut</th>
                            <th style="text-align:right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($eleves as $e):
                        $age = (new DateTime($e['date_naissance']))->diff(new DateTime())->y;
                        $nomComplet = $e['prenom'] . ' ' . $e['nom'];
                    ?>
                    <tr class="<?= $e['actif'] ? '' : 'inactif' ?>">
                        <td>
                            <div class="eleve">
                                <?php if (!empty($e['photo'])): ?>
                                    <img class="avatar photo" src="<?= h($e['photo']) ?>" alt="Photo de <?= h($nomComplet) ?>">
                                <?php else: ?>
                                    <div class="avatar" style="background: <?= couleur_avatar($nomComplet) ?>"><?= h(initiales($e['prenom'], $e['nom'])) ?></div>
                                <?php endif; ?>
                                <div><b><?= h($nomComplet) ?></b><span class="sous"><?= $e['matricule'] ? h($e['matricule']) . ' · ' : '' ?><?= $age ?> ans<?= $e['adresse'] ? ' · ' . h($e['adresse']) : '' ?></span></div>
                            </div>
                        </td>
                        <td><?= $e['classe'] ? '<span class="puce-classe">' . h($e['classe']) . '</span>' : '—' ?></td>
                        <?php if ($aParents): ?>
                        <td class="col-masquable"><?= $e['parent'] ? h($e['parent']) . '<span class="sous">' . ($e['lien'] === 'pere' ? 'Père' : 'Mère') . '</span>' : '<span class="sous">—</span>' ?></td>
                        <?php endif; ?>
                        <td>
                            <?php if ($e['itineraire']): ?>
                                <?= h($e['itineraire']) ?><span class="sous">Montée : <?= h($e['montee']) ?> · Descente : <?= h($e['descente']) ?></span>
                            <?php else: ?>
                                <span class="badge aucun">Non affecté</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge <?= $e['actif'] ? 'actif' : 'inactif' ?>"><?= $e['actif'] ? 'Actif' : 'Inactif' ?></span></td>
                        <td>
                            <div class="actions">
                                <a class="ib bleu" title="Modifier" aria-label="Modifier <?= h($nomComplet) ?>"
                                   href="modifier_eleve.php?id=<?= (int) $e['id'] ?>&amp;retour=<?= urlencode($retour) ?>"><?= icone('crayon') ?></a>
                                <form method="post" action="activer_eleve.php">
                                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                    <input type="hidden" name="retour" value="<?= h($retour) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $e['id'] ?>">
                                    <?php if ($e['actif']): ?>
                                        <button class="ib orange" title="Désactiver" aria-label="Désactiver <?= h($nomComplet) ?>"><?= icone('pause') ?></button>
                                    <?php else: ?>
                                        <button class="ib vert bouton-activer" type="button" title="Activer" aria-label="Activer <?= h($nomComplet) ?>"
                                                data-matricule="<?= h($e['matricule'] ?: $prochainMatricule) ?>"><?= icone('lecture') ?></button>
                                    <?php endif; ?>
                                </form>
                                <form method="post" action="supprimer_eleve.php" class="form-suppr" data-nom="<?= h($nomComplet) ?>">
                                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                    <input type="hidden" name="retour" value="<?= h($retour) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $e['id'] ?>">
                                    <button class="ib rouge" title="Supprimer" aria-label="Supprimer <?= h($nomComplet) ?>"><?= icone('poubelle') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            </div>

            <div class="pagination">
                <span><?= $total ? "Affichage de $debut à $fin sur $total élève" . ($total > 1 ? 's' : '') : '0 élève' ?></span>
                <?php if ($pages > 1): ?>
                <div class="pages">
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a class="<?= $i === $page ? 'cur' : '' ?>" href="gestion_eleve.php?<?= h($qs(['page' => $i > 1 ? $i : ''])) ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </section>

    <!-- Fenêtre d'activation : saisie du matricule -->
    <div class="modal-fond" id="modalActiver" role="dialog" aria-modal="true" aria-labelledby="titreActiver">
        <div class="modal">
            <div class="pic orange" style="background:var(--vert-fond);color:var(--vert)"><?= icone('coche') ?></div>
            <h2 id="titreActiver">Activer cet élève ?</h2>
            <p><b id="nomActiver"></b> sera de nouveau transporté. Vérifie son matricule (modifiable) :</p>
            <div class="champ" style="margin-top:14px">
                <input id="champMatricule" maxlength="30" autocomplete="off" style="text-transform:uppercase;width:100%;padding:10px 12px;border:1px solid var(--bord);border-radius:8px;font:inherit">
                <span class="sous">3 à 30 caractères : lettres, chiffres, - _ / . (sans espace). Vide = généré automatiquement.</span>
            </div>
            <div class="boutons">
                <button class="btn btn-secondaire" type="button" id="annulerActiver">Annuler</button>
                <button class="btn btn-primaire" type="button" id="validerActiver">Activer</button>
            </div>
        </div>
    </div>

    <!-- Fenêtre de confirmation de suppression -->
    <div class="modal-fond" id="modalSuppr" role="dialog" aria-modal="true" aria-labelledby="titreSuppr">
        <div class="modal">
            <div class="pic"><?= icone('poubelle') ?></div>
            <h2 id="titreSuppr">Supprimer cet élève ?</h2>
            <p><b id="nomSuppr"></b> sera supprimé définitivement, avec son affectation à l'itinéraire. Cette action est irréversible.</p>
            <div class="boutons">
                <button class="btn btn-secondaire" type="button" id="annulerSuppr">Annuler</button>
                <button class="btn btn-danger" type="button" id="validerSuppr">Supprimer</button>
            </div>
        </div>
    </div>

    <script>
        // ----- Filtres automatiques -----
        const form = document.getElementById('formFiltres');
        // N'envoie que les filtres choisis (adresse plus propre)
        const envoyer = () => {
            form.querySelectorAll('input, select').forEach(c => { c.disabled = c.value === '' || c.value === '0'; });
            form.submit();
        };
        form.addEventListener('submit', ev => { ev.preventDefault(); envoyer(); });
        form.querySelectorAll('select').forEach(s => s.addEventListener('change', envoyer));
        const recherche = document.getElementById('champRecherche');
        let minuterie;
        recherche.addEventListener('input', () => {
            clearTimeout(minuterie);
            minuterie = setTimeout(envoyer, 500);   // recherche pendant la frappe
        });
        if (recherche.value) { const n = recherche.value.length; recherche.setSelectionRange(n, n); }

        // ----- Activation avec matricule -----
        const modalAct = document.getElementById('modalActiver');
        const champMat = document.getElementById('champMatricule');
        let formAct = null;
        document.querySelectorAll('.bouton-activer').forEach(b => b.addEventListener('click', () => {
            formAct = b.closest('form');
            document.getElementById('nomActiver').textContent = b.getAttribute('aria-label').replace('Activer ', '');
            champMat.value = b.dataset.matricule || '';
            modalAct.classList.add('ouvert');
            champMat.focus(); champMat.select();
        }));
        const fermerAct = () => { modalAct.classList.remove('ouvert'); formAct = null; };
        document.getElementById('annulerActiver').addEventListener('click', fermerAct);
        modalAct.addEventListener('click', ev => { if (ev.target === modalAct) fermerAct(); });
        const validerAct = () => {
            if (!formAct) return;
            const m = champMat.value.replace(/\s+/g, '').toUpperCase();
            if (m !== '' && !/^[A-Z0-9][A-Z0-9\-_\/.]{2,29}$/.test(m)) { champMat.style.borderColor = '#dc2626'; champMat.focus(); return; }
            const h = document.createElement('input'); h.type = 'hidden'; h.name = 'matricule'; h.value = m;
            formAct.appendChild(h);
            formAct.submit();
        };
        document.getElementById('validerActiver').addEventListener('click', validerAct);
        champMat.addEventListener('keydown', ev => { if (ev.key === 'Enter') { ev.preventDefault(); validerAct(); } });
        champMat.addEventListener('input', () => { champMat.style.borderColor = ''; });

        // ----- Confirmation de suppression -----
        const modal = document.getElementById('modalSuppr');
        let formAEnvoyer = null;
        document.querySelectorAll('.form-suppr').forEach(f => f.addEventListener('submit', ev => {
            ev.preventDefault();
            formAEnvoyer = f;
            document.getElementById('nomSuppr').textContent = f.dataset.nom;
            modal.classList.add('ouvert');
            document.getElementById('annulerSuppr').focus();
        }));
        const fermer = () => { modal.classList.remove('ouvert'); formAEnvoyer = null; };
        document.getElementById('annulerSuppr').addEventListener('click', fermer);
        document.getElementById('validerSuppr').addEventListener('click', () => { if (formAEnvoyer) formAEnvoyer.submit(); });
        modal.addEventListener('mousedown', ev => { if (ev.target === modal) fermer(); });
        document.addEventListener('keydown', ev => { if (ev.key === 'Escape') fermer(); });

        // ----- Le message disparaît tout seul -----
        const alerte = document.querySelector('.alerte.ok');
        if (alerte) setTimeout(() => { alerte.style.opacity = 0; setTimeout(() => alerte.remove(), 400); }, 5000);
    </script>
<?php bas_page(); ?>
