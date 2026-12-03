<?php
// gestion_chauffeurs.php — Liste des chauffeurs
// (ajout, modification, disponibilité, activation du compte, suppression)
require_once 'commun.php';

$flash   = lire_flash();
$page    = max(1, (int) ($_GET['page'] ?? 1));
$parPage = 12;

$total  = (int) $pdo->query("SELECT COUNT(*) FROM chauffeurs c JOIN utilisateurs u ON u.id = c.utilisateur_id")->fetchColumn();
$pages  = max(1, (int) ceil($total / $parPage));
$page   = min($page, $pages);
$offset = ($page - 1) * $parPage;

// Trajets à venir (aujourd'hui ou plus tard, pas encore terminés ni annulés)
$trajetsAVenir = "(SELECT COUNT(*) FROM trajets t WHERE t.chauffeur_id = c.id
                    AND t.date_trajet >= CURRENT_DATE AND t.statut IN ('prevu', 'en_cours'))";
$chauffeurs = $pdo->query("
    SELECT c.id, c.numero_permis, c.date_expiration_permis, c.disponible, c.motif_indisponibilite,
           u.nom, u.prenom, u.email, u.telephone, u.actif,
           $trajetsAVenir AS nb_trajets
    FROM chauffeurs c
    JOIN utilisateurs u ON u.id = c.utilisateur_id
    ORDER BY u.nom, u.prenom
    LIMIT $parPage OFFSET $offset")->fetchAll();

// Compteurs du haut de page
$dispo    = (int) $pdo->query("SELECT COUNT(*) FROM chauffeurs c JOIN utilisateurs u ON u.id = c.utilisateur_id WHERE c.disponible = 1 AND u.actif = 1")->fetchColumn();
$indispo  = (int) $pdo->query("SELECT COUNT(*) FROM chauffeurs WHERE disponible = 0")->fetchColumn();
$permisPb = (int) $pdo->query("SELECT COUNT(*) FROM chauffeurs WHERE date_expiration_permis < CURRENT_DATE + INTERVAL '30' DAY")->fetchColumn();
$aRemplacer = (int) $pdo->query("SELECT COUNT(*) FROM trajets t JOIN chauffeurs c ON c.id = t.chauffeur_id
                                 WHERE c.disponible = 0 AND t.date_trajet >= CURRENT_DATE AND t.statut = 'prevu'")->fetchColumn();
$cartes = [
    ['Chauffeurs au total',         $total,    'chauffeur', 'bleu'],
    ['Disponibles',                 $dispo,    'coche',     'vert'],
    ['Indisponibles (malade, congé…)', $indispo, 'malade',  'gris'],
    ['Permis expiré ou bientôt',    $permisPb, 'permis',    'orange'],
];
$retour = $page > 1 ? 'page=' . $page : '';
$debut  = $total ? $offset + 1 : 0;
$fin    = min($offset + $parPage, $total);
$aujourdhui = new DateTime('today');

haut_page('Chauffeurs', 'gestion_chauffeurs.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / Chauffeurs</div>
                <h1>Gestion des chauffeurs</h1>
                <p>Crée les comptes chauffeurs, suis leurs permis et indique quand un chauffeur est indisponible.</p>
            </div>
            <a class="btn btn-primaire" href="ajouter_chauffeur.php"><?= icone('plus') ?> Ajouter un chauffeur</a>
        </header>

        <?php afficher_flash($flash); ?>

        <?php if ($aRemplacer > 0): ?>
            <div class="alerte avert" role="status">
                <?= icone('attention') ?>
                <span><?= $aRemplacer ?> trajet<?= $aRemplacer > 1 ? 's' : '' ?> à venir <?= $aRemplacer > 1 ? 'sont' : 'est' ?> confié<?= $aRemplacer > 1 ? 's' : '' ?> à un chauffeur indisponible : choisis un remplaçant dans la page Trajets.</span>
                <a class="btn btn-secondaire" style="margin-left:auto;padding:6px 12px" href="gestion_trajets.php?probleme=1">Voir les trajets</a>
            </div>
        <?php endif; ?>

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
            <?php if (!$chauffeurs): ?>
                <div class="vide">
                    <?= icone('vide') ?>
                    <b>Aucun chauffeur pour le moment</b>
                    Clique sur « Ajouter un chauffeur » pour créer le premier compte.
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Chauffeur</th>
                            <th class="col-masquable">Contact</th>
                            <th>Permis</th>
                            <th>Disponibilité</th>
                            <th class="col-masquable">Trajets à venir</th>
                            <th>Compte</th>
                            <th style="text-align:right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($chauffeurs as $c):
                        $nomComplet = trim($c['prenom'] . ' ' . $c['nom']);
                        $exp   = new DateTime($c['date_expiration_permis']);
                        $jours = (int) $aujourdhui->diff($exp)->format('%r%a');
                        $nb    = (int) $c['nb_trajets'];
                    ?>
                    <tr class="<?= $c['actif'] ? '' : 'inactif' ?>">
                        <td>
                            <div class="eleve">
                                <div class="avatar" style="background: <?= couleur_avatar($nomComplet) ?>"><?= h(initiales((string) $c['prenom'], $c['nom'])) ?></div>
                                <div><b><?= h($nomComplet) ?></b><span class="sous"><?= h($c['email']) ?></span></div>
                            </div>
                        </td>
                        <td class="col-masquable" style="white-space:nowrap"><?= h($c['telephone']) ?></td>
                        <td>
                            <?= h($c['numero_permis']) ?>
                            <?php if ($jours < 0): ?>
                                <span class="badge rouge" style="margin-top:4px">Expiré le <?= $exp->format('d/m/Y') ?></span>
                            <?php elseif ($jours <= 30): ?>
                                <span class="badge aucun" style="margin-top:4px">Expire le <?= $exp->format('d/m/Y') ?></span>
                            <?php else: ?>
                                <span class="sous">Valide jusqu'au <?= $exp->format('d/m/Y') ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($c['disponible']): ?>
                                <span class="badge actif">Disponible</span>
                            <?php else: ?>
                                <span class="badge rouge">Indisponible</span>
                                <?php if ($c['motif_indisponibilite']): ?><span class="sous"><?= h($c['motif_indisponibilite']) ?></span><?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="col-masquable"><?= $nb ? '<span class="puce-classe">' . $nb . ' trajet' . ($nb > 1 ? 's' : '') . '</span>' : '<span class="sous">Aucun</span>' ?></td>
                        <td><span class="badge <?= $c['actif'] ? 'actif' : 'inactif' ?>"><?= $c['actif'] ? 'Actif' : 'Désactivé' ?></span></td>
                        <td>
                            <div class="actions">
                                <a class="ib bleu" title="Modifier" aria-label="Modifier <?= h($nomComplet) ?>"
                                   href="modifier_chauffeur.php?id=<?= (int) $c['id'] ?>&amp;retour=<?= urlencode($retour) ?>"><?= icone('crayon') ?></a>
                                <!-- Disponibilité (malade, congé…) -->
                                <?php if ($c['disponible']): ?>
                                    <button class="ib orange btn-indispo" type="button" title="Déclarer indisponible"
                                            data-id="<?= (int) $c['id'] ?>" data-nom="<?= h($nomComplet) ?>" data-trajets="<?= $nb ?>"
                                            aria-label="Déclarer <?= h($nomComplet) ?> indisponible"><?= icone('malade') ?></button>
                                <?php else: ?>
                                    <form method="post" action="disponibilite_chauffeur.php">
                                        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                        <input type="hidden" name="retour" value="<?= h($retour) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                        <input type="hidden" name="disponible" value="1">
                                        <button class="ib vert" title="De nouveau disponible" aria-label="Déclarer <?= h($nomComplet) ?> disponible"><?= icone('coche') ?></button>
                                    </form>
                                <?php endif; ?>
                                <!-- Compte de connexion -->
                                <form method="post" action="activer_chauffeur.php">
                                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                    <input type="hidden" name="retour" value="<?= h($retour) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                    <?php if ($c['actif']): ?>
                                        <button class="ib orange" title="Désactiver le compte" aria-label="Désactiver le compte de <?= h($nomComplet) ?>"><?= icone('pause') ?></button>
                                    <?php else: ?>
                                        <button class="ib vert" title="Activer le compte" aria-label="Activer le compte de <?= h($nomComplet) ?>"><?= icone('lecture') ?></button>
                                    <?php endif; ?>
                                </form>
                                <form method="post" action="supprimer_chauffeur.php" class="form-suppr" data-nom="<?= h($nomComplet) ?>">
                                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                    <input type="hidden" name="retour" value="<?= h($retour) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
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
                <span><?= $total ? "Affichage de $debut à $fin sur $total chauffeur" . ($total > 1 ? 's' : '') : '0 chauffeur' ?></span>
                <?php if ($pages > 1): ?>
                <div class="pages">
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a class="<?= $i === $page ? 'cur' : '' ?>" href="gestion_chauffeurs.php<?= $i > 1 ? '?page=' . $i : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </section>

    <!-- Fenêtre : déclarer un chauffeur indisponible -->
    <div class="modal-fond" id="modalIndispo" role="dialog" aria-modal="true" aria-labelledby="titreIndispo">
        <form class="modal" method="post" action="disponibilite_chauffeur.php">
            <div class="pic orange"><?= icone('malade') ?></div>
            <h2 id="titreIndispo">Déclarer <span id="nomIndispo"></span> indisponible</h2>
            <p>Il ne pourra plus être choisi pour de nouveaux trajets tant qu'il n'est pas de nouveau disponible.</p>
            <p id="avertTrajets" class="avert-modal"></p>
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="hidden" name="retour" value="<?= h($retour) ?>">
            <input type="hidden" name="id" id="idIndispo" value="">
            <input type="hidden" name="disponible" value="0">
            <div class="champ" style="margin-top:14px">
                <label for="fMotif">Motif</label>
                <select id="fMotif" name="motif">
                    <option>Maladie</option>
                    <option>Congé</option>
                    <option>Formation</option>
                    <option>Autre</option>
                </select>
            </div>
            <div class="boutons">
                <button class="btn btn-secondaire" type="button" data-fermer>Annuler</button>
                <button class="btn btn-primaire" type="submit">Confirmer</button>
            </div>
        </form>
    </div>

    <!-- Fenêtre : confirmation de suppression -->
    <div class="modal-fond" id="modalSuppr" role="dialog" aria-modal="true" aria-labelledby="titreSuppr">
        <div class="modal">
            <div class="pic"><?= icone('poubelle') ?></div>
            <h2 id="titreSuppr">Supprimer ce chauffeur ?</h2>
            <p>Le compte de <b id="nomSuppr"></b> sera supprimé définitivement : il ne pourra plus se connecter.</p>
            <div class="boutons">
                <button class="btn btn-secondaire" type="button" data-fermer>Annuler</button>
                <button class="btn btn-danger" type="button" id="validerSuppr">Supprimer</button>
            </div>
        </div>
    </div>

    <script>
        const ouvrir = m => m.classList.add('ouvert');
        const fermerTout = () => document.querySelectorAll('.modal-fond').forEach(m => m.classList.remove('ouvert'));
        document.querySelectorAll('[data-fermer]').forEach(b => b.addEventListener('click', fermerTout));
        document.querySelectorAll('.modal-fond').forEach(m => m.addEventListener('mousedown', ev => { if (ev.target === m) fermerTout(); }));
        document.addEventListener('keydown', ev => { if (ev.key === 'Escape') fermerTout(); });

        // ----- Indisponibilité -----
        const modalIndispo = document.getElementById('modalIndispo');
        document.querySelectorAll('.btn-indispo').forEach(b => b.addEventListener('click', () => {
            document.getElementById('idIndispo').value = b.dataset.id;
            document.getElementById('nomIndispo').textContent = b.dataset.nom;
            const n = parseInt(b.dataset.trajets, 10);
            const av = document.getElementById('avertTrajets');
            av.textContent = n > 0 ? `Attention : il a ${n} trajet${n > 1 ? 's' : ''} à venir. Il faudra choisir un remplaçant dans la page Trajets.` : '';
            av.style.display = n > 0 ? '' : 'none';
            ouvrir(modalIndispo);
            document.getElementById('fMotif').focus();
        }));

        // ----- Suppression -----
        const modalSuppr = document.getElementById('modalSuppr');
        let formAEnvoyer = null;
        document.querySelectorAll('.form-suppr').forEach(f => f.addEventListener('submit', ev => {
            ev.preventDefault();
            formAEnvoyer = f;
            document.getElementById('nomSuppr').textContent = f.dataset.nom;
            ouvrir(modalSuppr);
        }));
        document.getElementById('validerSuppr').addEventListener('click', () => { if (formAEnvoyer) formAEnvoyer.submit(); });

        const alerte = document.querySelector('.alerte.ok');
        if (alerte) setTimeout(() => { alerte.style.opacity = 0; setTimeout(() => alerte.remove(), 400); }, 5000);
    </script>
<?php bas_page(); ?>
