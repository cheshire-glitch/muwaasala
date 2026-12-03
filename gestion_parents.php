<?php
// gestion_parents.php — Liste des parents (ajout, modification, activation, suppression, affectation d'élèves)
require_once 'commun.php';

$flash   = lire_flash();
$page    = max(1, (int) ($_GET['page'] ?? 1));
$parPage = 12;

$total  = (int) $pdo->query("SELECT COUNT(*) FROM parents p JOIN utilisateurs u ON u.id = p.utilisateur_id")->fetchColumn();
$pages  = max(1, (int) ceil($total / $parPage));
$page   = min($page, $pages);
$offset = ($page - 1) * $parPage;

$parents = $pdo->query("
    SELECT p.id, p.adresse, u.nom, u.prenom, u.email, u.telephone, u.actif, u.date_creation,
           (SELECT COUNT(*) FROM parent_eleve pe WHERE pe.parent_id = p.id) AS nb_eleves
    FROM parents p
    JOIN utilisateurs u ON u.id = p.utilisateur_id
    ORDER BY u.nom, u.prenom
    LIMIT $parPage OFFSET $offset")->fetchAll();

// Compteurs du haut de page
$act       = (int) $pdo->query("SELECT COUNT(*) FROM parents p JOIN utilisateurs u ON u.id = p.utilisateur_id WHERE u.actif = 1")->fetchColumn();
$sansEnf   = (int) $pdo->query("SELECT COUNT(*) FROM parents p WHERE NOT EXISTS (SELECT 1 FROM parent_eleve pe WHERE pe.parent_id = p.id)")->fetchColumn();
$elSansPar = (int) $pdo->query("SELECT COUNT(*) FROM eleves e WHERE e.actif = 1 AND NOT EXISTS (SELECT 1 FROM parent_eleve pe WHERE pe.eleve_id = e.id)")->fetchColumn();
$cartes = [
    ['Parents au total',         $total,        'parents',   'bleu'],
    ['Comptes actifs',           $act,          'coche',     'vert'],
    ['Comptes désactivés',       $total - $act, 'pause',     'gris'],
    ['Élèves actifs sans parent', $elSansPar,   'attention', 'orange'],
];
$retour = $page > 1 ? 'page=' . $page : '';
$debut  = $total ? $offset + 1 : 0;
$fin    = min($offset + $parPage, $total);

haut_page('Parents', 'gestion_parents.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / Parents</div>
                <h1>Gestion des parents</h1>
                <p>Crée les comptes parents, gère leur accès et affecte-leur leurs enfants (un seul parent par élève).</p>
            </div>
            <a class="btn btn-primaire" href="ajouter_parent.php"><?= icone('plus') ?> Ajouter un parent</a>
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
            <div class="tableau">
            <?php if (!$parents): ?>
                <div class="vide">
                    <?= icone('vide') ?>
                    <b>Aucun parent pour le moment</b>
                    Clique sur « Ajouter un parent » pour créer le premier compte.
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Parent</th>
                            <th>Contact</th>
                            <th class="col-masquable">Adresse</th>
                            <th>Élèves</th>
                            <th>Statut</th>
                            <th style="text-align:right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($parents as $p):
                        $nomComplet = trim($p['prenom'] . ' ' . $p['nom']);
                        $nb = (int) $p['nb_eleves'];
                    ?>
                    <tr class="<?= $p['actif'] ? '' : 'inactif' ?>">
                        <td>
                            <div class="eleve">
                                <div class="avatar" style="background: <?= couleur_avatar($nomComplet) ?>"><?= h(initiales((string) $p['prenom'], $p['nom'])) ?></div>
                                <div><b><?= h($nomComplet) ?></b><span class="sous">Inscrit le <?= h(date('d/m/Y', strtotime($p['date_creation']))) ?></span></div>
                            </div>
                        </td>
                        <td>
                            <?= h($p['email']) ?>
                            <span class="sous"><?= h($p['telephone']) ?></span>
                        </td>
                        <td class="col-masquable"><?= $p['adresse'] ? h($p['adresse']) : '<span class="sous">—</span>' ?></td>
                        <td>
                            <?php if ($nb): ?>
                                <span class="puce-classe"><?= $nb ?> élève<?= $nb > 1 ? 's' : '' ?></span>
                            <?php else: ?>
                                <span class="badge aucun">Aucun</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge <?= $p['actif'] ? 'actif' : 'inactif' ?>"><?= $p['actif'] ? 'Actif' : 'Désactivé' ?></span></td>
                        <td>
                            <div class="actions">
                                <a class="ib bleu" title="Affecter un élève" aria-label="Affecter un élève à <?= h($nomComplet) ?>"
                                   href="affecter_eleve.php?parent=<?= (int) $p['id'] ?>&amp;retour=<?= urlencode($retour) ?>"><?= icone('lien') ?></a>
                                <a class="ib bleu" title="Modifier" aria-label="Modifier <?= h($nomComplet) ?>"
                                   href="modifier_parent.php?id=<?= (int) $p['id'] ?>&amp;retour=<?= urlencode($retour) ?>"><?= icone('crayon') ?></a>
                                <form method="post" action="activer_parent.php">
                                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                    <input type="hidden" name="retour" value="<?= h($retour) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                    <?php if ($p['actif']): ?>
                                        <button class="ib orange" title="Désactiver" aria-label="Désactiver <?= h($nomComplet) ?>"><?= icone('pause') ?></button>
                                    <?php else: ?>
                                        <button class="ib vert" title="Activer" aria-label="Activer <?= h($nomComplet) ?>"><?= icone('lecture') ?></button>
                                    <?php endif; ?>
                                </form>
                                <form method="post" action="supprimer_parent.php" class="form-suppr" data-nom="<?= h($nomComplet) ?>">
                                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                    <input type="hidden" name="retour" value="<?= h($retour) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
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
                <span><?= $total ? "Affichage de $debut à $fin sur $total parent" . ($total > 1 ? 's' : '') : '0 parent' ?></span>
                <?php if ($pages > 1): ?>
                <div class="pages">
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a class="<?= $i === $page ? 'cur' : '' ?>" href="gestion_parents.php<?= $i > 1 ? '?page=' . $i : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </section>

    <!-- Fenêtre de confirmation de suppression -->
    <div class="modal-fond" id="modalSuppr" role="dialog" aria-modal="true" aria-labelledby="titreSuppr">
        <div class="modal">
            <div class="pic"><?= icone('poubelle') ?></div>
            <h2 id="titreSuppr">Supprimer ce parent ?</h2>
            <p>Le compte de <b id="nomSuppr"></b> sera supprimé définitivement : il ne pourra plus se connecter.</p>
            <div class="boutons">
                <button class="btn btn-secondaire" type="button" id="annulerSuppr">Annuler</button>
                <button class="btn btn-danger" type="button" id="validerSuppr">Supprimer</button>
            </div>
        </div>
    </div>

    <script>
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
