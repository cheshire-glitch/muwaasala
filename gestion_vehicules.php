<?php
// gestion_vehicules.php — Liste des véhicules (ajout, modification, changement d'état, suppression)
require_once 'commun.php';
require_once 'vehicule_commun.php';

$flash   = lire_flash();
$page    = max(1, (int) ($_GET['page'] ?? 1));
$parPage = 12;

$total  = (int) $pdo->query('SELECT COUNT(*) FROM vehicules')->fetchColumn();
$pages  = max(1, (int) ceil($total / $parPage));
$page   = min($page, $pages);
$offset = ($page - 1) * $parPage;

$vehicules = $pdo->query("
    SELECT v.id, v.immatriculation, v.marque, v.capacite, v.etat,
           (SELECT COUNT(*) FROM trajets t WHERE t.vehicule_id = v.id
              AND t.date_trajet >= CURRENT_DATE AND t.statut IN ('prevu', 'en_cours')) AS nb_trajets
    FROM vehicules v
    ORDER BY v.immatriculation
    LIMIT $parPage OFFSET $offset")->fetchAll();

// Compteurs du haut de page
$parEtat = array_fill_keys(array_keys(ETATS_VEHICULE), 0);
foreach ($pdo->query('SELECT etat, COUNT(*) AS n FROM vehicules GROUP BY etat') as $r) { $parEtat[$r['etat']] = (int) $r['n']; }
$places = (int) $pdo->query("SELECT COALESCE(SUM(capacite), 0) FROM vehicules WHERE etat IN ('disponible', 'en_service')")->fetchColumn();
$aRemplacer = (int) $pdo->query("SELECT COUNT(*) FROM trajets t JOIN vehicules v ON v.id = t.vehicule_id
                                 WHERE v.etat IN ('en_maintenance', 'hors_service') AND t.date_trajet >= CURRENT_DATE AND t.statut = 'prevu'")->fetchColumn();
$cartes = [
    ['Véhicules au total',            $total, 'bus', 'bleu'],
    ['Disponibles ou en service',     $parEtat['disponible'] + $parEtat['en_service'], 'coche', 'vert'],
    ['En maintenance ou hors service', $parEtat['en_maintenance'] + $parEtat['hors_service'], 'attention', 'orange'],
    ['Places utilisables',            $places, 'eleves', 'gris'],
];
$retour = $page > 1 ? 'page=' . $page : '';
$debut  = $total ? $offset + 1 : 0;
$fin    = min($offset + $parPage, $total);

haut_page('Véhicules', 'gestion_vehicules.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / Véhicules</div>
                <h1>Gestion des véhicules</h1>
                <p>Enregistre les bus, leur capacité, et indique quand un bus est en panne ou en maintenance.</p>
            </div>
            <a class="btn btn-primaire" href="ajouter_vehicule.php"><?= icone('plus') ?> Ajouter un véhicule</a>
        </header>

        <?php afficher_flash($flash); ?>

        <?php if ($aRemplacer > 0): ?>
            <div class="alerte avert" role="status">
                <?= icone('attention') ?>
                <span><?= $aRemplacer ?> trajet<?= $aRemplacer > 1 ? 's' : '' ?> à venir utilise<?= $aRemplacer > 1 ? 'nt' : '' ?> un bus en panne ou en maintenance : choisis un autre bus dans la page Trajets.</span>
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
            <?php if (!$vehicules): ?>
                <div class="vide">
                    <?= icone('vide') ?>
                    <b>Aucun véhicule pour le moment</b>
                    Clique sur « Ajouter un véhicule » pour enregistrer le premier bus.
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Véhicule</th>
                            <th>Capacité</th>
                            <th>État</th>
                            <th class="col-masquable">Trajets à venir</th>
                            <th style="text-align:right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($vehicules as $v):
                        [$libEtat, $coulEtat] = ETATS_VEHICULE[$v['etat']] ?? [$v['etat'], 'inactif'];
                        $nb = (int) $v['nb_trajets'];
                        $bloque = in_array($v['etat'], ETATS_BLOQUANTS, true);
                    ?>
                    <tr class="<?= $bloque ? 'inactif' : '' ?>">
                        <td>
                            <div class="eleve">
                                <div class="avatar" style="background: <?= $bloque ? '#94a3b8' : 'var(--accent)' ?>"><?= icone('bus') ?></div>
                                <div><b class="plaque"><?= h($v['immatriculation']) ?></b><span class="sous"><?= h($v['marque'] ?: '—') ?></span></div>
                            </div>
                        </td>
                        <td><?= (int) $v['capacite'] ?> places</td>
                        <td>
                            <span class="badge <?= $coulEtat ?>"><?= h($libEtat) ?></span>
                            <?php if ($bloque && $nb): ?><span class="sous" style="color:var(--rouge)">Trajets à réattribuer</span><?php endif; ?>
                        </td>
                        <td class="col-masquable"><?= $nb ? '<span class="puce-classe">' . $nb . ' trajet' . ($nb > 1 ? 's' : '') . '</span>' : '<span class="sous">Aucun</span>' ?></td>
                        <td>
                            <div class="actions">
                                <a class="ib bleu" title="Modifier" aria-label="Modifier <?= h($v['immatriculation']) ?>"
                                   href="modifier_vehicule.php?id=<?= (int) $v['id'] ?>&amp;retour=<?= urlencode($retour) ?>"><?= icone('crayon') ?></a>
                                <button class="ib orange btn-etat" type="button" title="Changer l'état"
                                        data-id="<?= (int) $v['id'] ?>" data-nom="<?= h($v['immatriculation']) ?>"
                                        data-etat="<?= h($v['etat']) ?>" data-trajets="<?= $nb ?>"
                                        aria-label="Changer l'état de <?= h($v['immatriculation']) ?>"><?= icone('attention') ?></button>
                                <form method="post" action="supprimer_vehicule.php" class="form-suppr" data-nom="<?= h($v['immatriculation']) ?>">
                                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                    <input type="hidden" name="retour" value="<?= h($retour) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
                                    <button class="ib rouge" title="Supprimer" aria-label="Supprimer <?= h($v['immatriculation']) ?>"><?= icone('poubelle') ?></button>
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
                <span><?= $total ? "Affichage de $debut à $fin sur $total véhicule" . ($total > 1 ? 's' : '') : '0 véhicule' ?></span>
                <?php if ($pages > 1): ?>
                <div class="pages">
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a class="<?= $i === $page ? 'cur' : '' ?>" href="gestion_vehicules.php<?= $i > 1 ? '?page=' . $i : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </section>

    <!-- Fenêtre : changer l'état du véhicule -->
    <div class="modal-fond" id="modalEtat" role="dialog" aria-modal="true" aria-labelledby="titreEtat">
        <form class="modal" method="post" action="etat_vehicule.php">
            <div class="pic orange"><?= icone('bus') ?></div>
            <h2 id="titreEtat">État du véhicule <span id="nomEtat"></span></h2>
            <p>Un bus en maintenance ou hors service ne peut plus être choisi pour un trajet.</p>
            <p id="avertEtat" class="avert-modal"></p>
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="hidden" name="retour" value="<?= h($retour) ?>">
            <input type="hidden" name="id" id="idEtat" value="">
            <div class="champ" style="margin-top:14px">
                <label for="fEtat">Nouvel état</label>
                <select id="fEtat" name="etat">
                    <?php foreach (ETATS_VEHICULE as $code => [$lib]): ?><option value="<?= $code ?>"><?= $lib ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="boutons">
                <button class="btn btn-secondaire" type="button" data-fermer>Annuler</button>
                <button class="btn btn-primaire" type="submit">Enregistrer</button>
            </div>
        </form>
    </div>

    <!-- Fenêtre : confirmation de suppression -->
    <div class="modal-fond" id="modalSuppr" role="dialog" aria-modal="true" aria-labelledby="titreSuppr">
        <div class="modal">
            <div class="pic"><?= icone('poubelle') ?></div>
            <h2 id="titreSuppr">Supprimer ce véhicule ?</h2>
            <p>Le véhicule <b id="nomSuppr"></b> sera supprimé définitivement.</p>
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

        // ----- Changement d'état -----
        const fEtat = document.getElementById('fEtat'), avert = document.getElementById('avertEtat');
        let nbTrajets = 0;
        const majAvert = () => {
            const bloque = ['en_maintenance', 'hors_service'].includes(fEtat.value);
            avert.textContent = bloque && nbTrajets > 0 ? `Attention : ce bus a ${nbTrajets} trajet${nbTrajets > 1 ? 's' : ''} à venir. Il faudra choisir un autre bus dans la page Trajets.` : '';
            avert.style.display = avert.textContent ? '' : 'none';
        };
        fEtat.addEventListener('change', majAvert);
        document.querySelectorAll('.btn-etat').forEach(b => b.addEventListener('click', () => {
            document.getElementById('idEtat').value = b.dataset.id;
            document.getElementById('nomEtat').textContent = b.dataset.nom;
            fEtat.value = b.dataset.etat;
            nbTrajets = parseInt(b.dataset.trajets, 10);
            majAvert();
            ouvrir(document.getElementById('modalEtat'));
            fEtat.focus();
        }));

        // ----- Suppression -----
        let formAEnvoyer = null;
        document.querySelectorAll('.form-suppr').forEach(f => f.addEventListener('submit', ev => {
            ev.preventDefault();
            formAEnvoyer = f;
            document.getElementById('nomSuppr').textContent = f.dataset.nom;
            ouvrir(document.getElementById('modalSuppr'));
        }));
        document.getElementById('validerSuppr').addEventListener('click', () => { if (formAEnvoyer) formAEnvoyer.submit(); });

        const alerte = document.querySelector('.alerte.ok');
        if (alerte) setTimeout(() => { alerte.style.opacity = 0; setTimeout(() => alerte.remove(), 400); }, 5000);
    </script>
<?php bas_page(); ?>
