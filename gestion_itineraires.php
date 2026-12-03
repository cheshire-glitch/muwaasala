<?php
// gestion_itineraires.php — Liste des itinéraires (lignes de bus)
require_once 'commun.php';

$flash = lire_flash();

$elevesActifs = "(SELECT COUNT(*) FROM affectations_eleves a JOIN eleves e ON e.id = a.eleve_id WHERE a.itineraire_id = i.id AND e.actif = 1)";
$itineraires = $pdo->query("
    SELECT i.id, i.nom, i.description,
           (SELECT COUNT(*) FROM arrets ar WHERE ar.itineraire_id = i.id) AS nb_arrets,
           (SELECT ar.nom FROM arrets ar WHERE ar.itineraire_id = i.id ORDER BY ar.ordre LIMIT 1) AS premier,
           (SELECT ar.nom FROM arrets ar WHERE ar.itineraire_id = i.id ORDER BY ar.ordre DESC LIMIT 1) AS dernier,
           $elevesActifs AS nb_eleves,
           (SELECT COUNT(*) FROM trajets t WHERE t.itineraire_id = i.id AND t.date_trajet >= CURRENT_DATE AND t.statut IN ('prevu', 'en_cours')) AS nb_trajets,
           CONCAT_WS(' ', u.prenom, u.nom) AS titulaire, c.disponible AS titulaire_dispo,
           v.immatriculation, v.capacite, v.etat AS etat_bus
    FROM itineraires i
    LEFT JOIN chauffeurs c   ON c.id = i.chauffeur_id
    LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id
    LEFT JOIN vehicules v    ON v.id = i.vehicule_id
    ORDER BY i.nom")->fetchAll();

// Compteurs du haut de page
$total      = count($itineraires);
$totArrets  = array_sum(array_column($itineraires, 'nb_arrets'));
$totEleves  = array_sum(array_column($itineraires, 'nb_eleves'));
$sansTitul  = count(array_filter($itineraires, fn($i) => !$i['titulaire'] || !$i['immatriculation']));
$cartes = [
    ['Itinéraires',                    $total,     'carte',     'bleu'],
    ['Arrêts au total',                $totArrets, 'pin',       'vert'],
    ['Élèves transportés',             $totEleves, 'eleves',    'gris'],
    ['Sans chauffeur ou bus habituel', $sansTitul, 'attention', 'orange'],
];

haut_page('Itinéraires', 'gestion_itineraires.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / Itinéraires</div>
                <h1>Gestion des itinéraires</h1>
                <p>Crée les lignes de bus, leurs arrêts dans l'ordre, et choisis le chauffeur titulaire et le bus habituel.</p>
            </div>
            <a class="btn btn-primaire" href="ajouter_itineraire.php"><?= icone('plus') ?> Ajouter un itinéraire</a>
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
            <?php if (!$itineraires): ?>
                <div class="vide">
                    <?= icone('vide') ?>
                    <b>Aucun itinéraire pour le moment</b>
                    Clique sur « Ajouter un itinéraire » pour créer la première ligne.
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Itinéraire</th>
                            <th>Arrêts</th>
                            <th class="col-masquable">Chauffeur titulaire</th>
                            <th class="col-masquable">Bus habituel</th>
                            <th>Remplissage</th>
                            <th style="text-align:right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($itineraires as $i):
                        $nbE = (int) $i['nb_eleves'];
                        $cap = (int) $i['capacite'];
                        $pct = $cap ? min(100, round($nbE * 100 / $cap)) : 0;
                        $coul = !$cap ? '#94a3b8' : ($nbE > $cap ? 'var(--rouge)' : ($pct >= 90 ? 'var(--orange)' : 'var(--vert)'));
                    ?>
                    <tr>
                        <td>
                            <div class="eleve">
                                <div class="avatar" style="background: <?= couleur_avatar($i['nom']) ?>"><?= icone('carte') ?></div>
                                <div><b><?= h($i['nom']) ?></b><?php if ($i['description']): ?><span class="sous"><?= h(mb_strimwidth($i['description'], 0, 60, '…')) ?></span><?php endif; ?></div>
                            </div>
                        </td>
                        <td>
                            <?php if ($i['nb_arrets']): ?>
                                <?= (int) $i['nb_arrets'] ?> arrêt<?= $i['nb_arrets'] > 1 ? 's' : '' ?>
                                <span class="sous"><?= h($i['premier']) ?> → <?= h($i['dernier']) ?></span>
                            <?php else: ?>
                                <span class="badge aucun">Aucun arrêt</span>
                            <?php endif; ?>
                        </td>
                        <td class="col-masquable">
                            <?php if ($i['titulaire']): ?>
                                <?= h($i['titulaire']) ?>
                                <?php if (!$i['titulaire_dispo']): ?><span class="badge rouge" style="margin-top:3px">Indisponible</span><?php endif; ?>
                            <?php else: ?><span class="sous">Non défini</span><?php endif; ?>
                        </td>
                        <td class="col-masquable">
                            <?php if ($i['immatriculation']): ?>
                                <span class="plaque"><?= h($i['immatriculation']) ?></span><span class="sous"><?= $cap ?> places</span>
                                <?php if (in_array($i['etat_bus'], ['en_maintenance', 'hors_service'], true)): ?><span class="badge rouge" style="margin-top:3px">En panne</span><?php endif; ?>
                            <?php else: ?><span class="sous">Non défini</span><?php endif; ?>
                        </td>
                        <td style="min-width:150px">
                            <div style="display:flex;justify-content:space-between;font-size:12px"><span><?= $nbE ?> élève<?= $nbE > 1 ? 's' : '' ?></span><span class="sous" style="margin:0"><?= $cap ? $cap . ' places' : '' ?></span></div>
                            <div class="ds-bar"><i style="width:<?= $cap ? $pct : 0 ?>%;background:<?= $coul ?>"></i></div>
                            <?php if ($cap && $nbE > $cap): ?><span class="sous" style="color:var(--rouge)">Bus trop petit</span><?php endif; ?>
                        </td>
                        <td>
                            <div class="actions">
                                <a class="ib bleu" title="Gérer les arrêts" aria-label="Gérer les arrêts de <?= h($i['nom']) ?>"
                                   href="arrets_itineraire.php?id=<?= (int) $i['id'] ?>"><?= icone('pin') ?></a>
                                <a class="ib bleu" title="Modifier" aria-label="Modifier <?= h($i['nom']) ?>"
                                   href="modifier_itineraire.php?id=<?= (int) $i['id'] ?>"><?= icone('crayon') ?></a>
                                <form method="post" action="supprimer_itineraire.php" class="form-suppr" data-nom="<?= h($i['nom']) ?>">
                                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $i['id'] ?>">
                                    <button class="ib rouge" title="Supprimer" aria-label="Supprimer <?= h($i['nom']) ?>"><?= icone('poubelle') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            </div>
            <div class="pagination"><span><?= $total ?> itinéraire<?= $total > 1 ? 's' : '' ?></span></div>
        </section>

    <!-- Fenêtre : confirmation de suppression -->
    <div class="modal-fond" id="modalSuppr" role="dialog" aria-modal="true" aria-labelledby="titreSuppr">
        <div class="modal">
            <div class="pic"><?= icone('poubelle') ?></div>
            <h2 id="titreSuppr">Supprimer cet itinéraire ?</h2>
            <p>L'itinéraire <b id="nomSuppr"></b> et tous ses arrêts seront supprimés définitivement.</p>
            <div class="boutons">
                <button class="btn btn-secondaire" type="button" id="annulerSuppr">Annuler</button>
                <button class="btn btn-danger" type="button" id="validerSuppr">Supprimer</button>
            </div>
        </div>
    </div>
    <script>
        const modal = document.getElementById('modalSuppr');
        let formAEnvoyer = null;
        document.querySelectorAll('.form-suppr').forEach(f => f.addEventListener('submit', ev => {
            ev.preventDefault(); formAEnvoyer = f;
            document.getElementById('nomSuppr').textContent = f.dataset.nom;
            modal.classList.add('ouvert');
        }));
        const fermer = () => { modal.classList.remove('ouvert'); formAEnvoyer = null; };
        document.getElementById('annulerSuppr').addEventListener('click', fermer);
        document.getElementById('validerSuppr').addEventListener('click', () => { if (formAEnvoyer) formAEnvoyer.submit(); });
        modal.addEventListener('mousedown', ev => { if (ev.target === modal) fermer(); });
        document.addEventListener('keydown', ev => { if (ev.key === 'Escape') fermer(); });
        const alerte = document.querySelector('.alerte.ok');
        if (alerte) setTimeout(() => { alerte.style.opacity = 0; setTimeout(() => alerte.remove(), 400); }, 5000);
    </script>
<?php bas_page(); ?>
