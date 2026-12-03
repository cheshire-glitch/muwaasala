<?php
// gestion_trajets.php — Planning des trajets (par jour) et trajets à remplacer
require_once 'commun.php';
require_once 'trajet_commun.php';

$flash = lire_flash();

// ===== Filtres =====
$probleme = ($_GET['probleme'] ?? '') === '1';          // tous les trajets à venir qui ont un problème
$dateObj  = DateTime::createFromFormat('!Y-m-d', $_GET['date'] ?? '') ?: new DateTime('today');
$date     = $dateObj->format('Y-m-d');
$fstatut  = isset(STATUTS_TRAJET[$_GET['statut'] ?? '']) ? $_GET['statut'] : '';
$fitin    = (int) ($_GET['itineraire'] ?? 0);

// Problèmes calculés pour chaque trajet (chauffeur indisponible, bus en panne, bus trop petit…)
$pbChauffeur = "(u.actif = 0 OR c.disponible = 0 OR c.date_expiration_permis < t.date_trajet)";
$pbVehicule  = "(v.etat IN ('en_maintenance', 'hors_service'))";
$nbEleves    = "(SELECT COUNT(*) FROM affectations_eleves a JOIN eleves e ON e.id = a.eleve_id WHERE a.itineraire_id = t.itineraire_id AND e.actif = 1)";

$where = [];
$p = [];
if ($probleme) {
    $where[] = "t.date_trajet >= CURRENT_DATE AND t.statut = 'prevu' AND ($pbChauffeur OR $pbVehicule OR $nbEleves > v.capacite)";
} else {
    $where[] = 't.date_trajet = ?';
    $p[] = $date;
    if ($fstatut !== '') { $where[] = 't.statut = ?'; $p[] = $fstatut; }
    if ($fitin > 0)      { $where[] = 't.itineraire_id = ?'; $p[] = $fitin; }
}
$st = $pdo->prepare("
    SELECT t.id, t.date_trajet, t.heure_debut, t.heure_fin, t.statut, t.itineraire_id,
           i.nom AS itineraire, $nbEleves AS nb_eleves,
           v.immatriculation, v.capacite, v.etat AS etat_bus,
           CONCAT_WS(' ', u.prenom, u.nom) AS chauffeur, u.actif AS chauffeur_actif,
           c.disponible AS chauffeur_dispo, c.motif_indisponibilite, c.date_expiration_permis
    FROM trajets t
    JOIN itineraires i  ON i.id = t.itineraire_id
    JOIN vehicules v    ON v.id = t.vehicule_id
    JOIN chauffeurs c   ON c.id = t.chauffeur_id
    JOIN utilisateurs u ON u.id = c.utilisateur_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY t.date_trajet, t.heure_debut, i.nom");
$st->execute($p);
$trajets = $st->fetchAll();

// Problèmes de chaque trajet, en clair
foreach ($trajets as &$t) {
    $t['problemes'] = [];
    if (in_array($t['statut'], ['prevu', 'en_cours'], true)) {
        if (!$t['chauffeur_actif'])                           { $t['problemes'][] = 'Compte du chauffeur désactivé'; }
        if (!$t['chauffeur_dispo'])                           { $t['problemes'][] = 'Chauffeur indisponible' . ($t['motif_indisponibilite'] ? ' (' . mb_strtolower($t['motif_indisponibilite']) . ')' : ''); }
        if ($t['date_expiration_permis'] < $t['date_trajet']) { $t['problemes'][] = 'Permis du chauffeur expiré'; }
        if (in_array($t['etat_bus'], ['en_maintenance', 'hors_service'], true)) { $t['problemes'][] = 'Bus ' . ($t['etat_bus'] === 'en_maintenance' ? 'en maintenance' : 'hors service'); }
        if ((int) $t['nb_eleves'] > (int) $t['capacite'])    { $t['problemes'][] = 'Bus trop petit'; }
    }
}
unset($t);

// Compteurs (jour affiché) et nombre total de trajets à remplacer
$st = $pdo->prepare('SELECT statut, COUNT(*) AS n FROM trajets WHERE date_trajet = ? GROUP BY statut');
$st->execute([$date]);
$parStatut = array_fill_keys(array_keys(STATUTS_TRAJET), 0);
foreach ($st as $r) { $parStatut[$r['statut']] = (int) $r['n']; }
$nbAProbleme = (int) $pdo->query("SELECT COUNT(*) FROM trajets t JOIN vehicules v ON v.id = t.vehicule_id
                                  JOIN chauffeurs c ON c.id = t.chauffeur_id JOIN utilisateurs u ON u.id = c.utilisateur_id
                                  WHERE t.date_trajet >= CURRENT_DATE AND t.statut = 'prevu'
                                    AND ($pbChauffeur OR $pbVehicule OR $nbEleves > v.capacite)")->fetchColumn();
$cartes = [
    ['Trajets ce jour',  array_sum($parStatut),  'calendrier', 'bleu'],
    ['Prévus',           $parStatut['prevu'],    'horloge',    'gris'],
    ['En cours',         $parStatut['en_cours'], 'demarrer',   'vert'],
    ['À remplacer (toutes dates)', $nbAProbleme, 'attention',  'orange'],
];
$itineraires = $pdo->query('SELECT id, nom FROM itineraires ORDER BY nom')->fetchAll();
$veille    = (clone $dateObj)->modify('-1 day')->format('Y-m-d');
$lendemain = (clone $dateObj)->modify('+1 day')->format('Y-m-d');
$retour    = $_SERVER['QUERY_STRING'] ?? '';
$estAujourdhui = $date === date('Y-m-d');

haut_page('Trajets', 'gestion_trajets.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / Trajets</div>
                <h1>Planning des trajets</h1>
                <p>Planifie les trajets, remplace un chauffeur malade ou un bus en panne, et suis les trajets du jour.</p>
            </div>
            <a class="btn btn-primaire" href="ajouter_trajet.php?date=<?= h($probleme ? date('Y-m-d') : $date) ?>"><?= icone('plus') ?> Planifier un trajet</a>
        </header>

        <?php afficher_flash($flash); ?>

        <?php if ($nbAProbleme > 0 && !$probleme): ?>
            <div class="alerte avert" role="status">
                <?= icone('attention') ?>
                <span><?= $nbAProbleme ?> trajet<?= $nbAProbleme > 1 ? 's' : '' ?> à venir <?= $nbAProbleme > 1 ? 'ont' : 'a' ?> un chauffeur indisponible, un bus en panne ou un bus trop petit.</span>
                <a class="btn btn-secondaire" style="margin-left:auto;padding:6px 12px" href="gestion_trajets.php?probleme=1">Voir les trajets à remplacer</a>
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
            <?php if ($probleme): ?>
                <div class="filtres">
                    <b style="font-size:15px">Trajets à venir à remplacer</b>
                    <span class="sous" style="margin:0">Ouvre chaque trajet pour choisir un autre chauffeur ou un autre bus.</span>
                    <a class="btn btn-secondaire" style="margin-left:auto" href="gestion_trajets.php"><?= icone('retour') ?> Retour au planning</a>
                </div>
            <?php else: ?>
                <!-- Choix du jour et filtres : la liste se met à jour dès qu'on change un choix -->
                <form class="filtres" method="get" action="gestion_trajets.php" id="formFiltres">
                    <div class="nav-jour">
                        <a class="ib" href="gestion_trajets.php?date=<?= $veille ?>" title="Jour précédent" aria-label="Jour précédent"><?= icone('retour') ?></a>
                        <input type="date" name="date" value="<?= h($date) ?>" aria-label="Date">
                        <a class="ib" href="gestion_trajets.php?date=<?= $lendemain ?>" title="Jour suivant" aria-label="Jour suivant" style="transform:scaleX(-1)"><?= icone('retour') ?></a>
                        <?php if (!$estAujourdhui): ?><a class="lien-reset" href="gestion_trajets.php">Aujourd'hui</a><?php endif; ?>
                    </div>
                    <select name="itineraire" class="<?= $fitin ? 'choisi' : '' ?>" aria-label="Itinéraire">
                        <option value="0">Tous les itinéraires</option>
                        <?php foreach ($itineraires as $it): ?><option value="<?= $it['id'] ?>" <?= $fitin === (int) $it['id'] ? 'selected' : '' ?>><?= h($it['nom']) ?></option><?php endforeach; ?>
                    </select>
                    <select name="statut" class="<?= $fstatut ? 'choisi' : '' ?>" aria-label="Statut">
                        <option value="">Tous les statuts</option>
                        <?php foreach (STATUTS_TRAJET as $code => [$lib]): ?><option value="<?= $code ?>" <?= $fstatut === $code ? 'selected' : '' ?>><?= $lib ?></option><?php endforeach; ?>
                    </select>
                    <span class="titre-jour"><?= h(ucfirst(date_fr($date))) ?><?= $estAujourdhui ? ' · aujourd\'hui' : '' ?></span>
                </form>
            <?php endif; ?>

            <div class="tableau">
            <?php if (!$trajets): ?>
                <div class="vide">
                    <?= icone($probleme ? 'coche' : 'calendrier') ?>
                    <b><?= $probleme ? 'Aucun trajet à remplacer' : 'Aucun trajet ce jour-là' ?></b>
                    <?= $probleme ? 'Tous les trajets à venir ont un chauffeur disponible et un bus en état.' : 'Clique sur « Planifier un trajet » pour en ajouter.' ?>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Horaire</th>
                            <th>Itinéraire</th>
                            <th>Bus</th>
                            <th>Chauffeur</th>
                            <th>Statut</th>
                            <th style="text-align:right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($trajets as $t):
                        [$libS, $coulS] = STATUTS_TRAJET[$t['statut']] ?? [$t['statut'], 'inactif'];
                        $pbChauf = !$t['chauffeur_actif'] || !$t['chauffeur_dispo'] || $t['date_expiration_permis'] < $t['date_trajet'];
                        $pbBus   = in_array($t['etat_bus'], ['en_maintenance', 'hors_service'], true) || (int) $t['nb_eleves'] > (int) $t['capacite'];
                        $actif   = in_array($t['statut'], ['prevu', 'en_cours'], true);
                        $form = function (string $action, string $ico, string $titre, string $classe) use ($t, $csrf, $retour) { ?>
                            <form method="post" action="statut_trajet.php">
                                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                <input type="hidden" name="retour" value="<?= h($retour) ?>">
                                <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                <input type="hidden" name="action" value="<?= $action ?>">
                                <button class="ib <?= $classe ?>" title="<?= $titre ?>" aria-label="<?= $titre ?>"><?= icone($ico) ?></button>
                            </form>
                        <?php };
                    ?>
                    <tr class="<?= in_array($t['statut'], ['termine', 'annule'], true) ? 'inactif' : '' ?><?= $t['problemes'] ? ' a-probleme' : '' ?>">
                        <td>
                            <b class="heure"><?= substr($t['heure_debut'], 0, 5) ?> – <?= substr($t['heure_fin'], 0, 5) ?></b>
                            <?php if ($probleme): ?><span class="sous"><?= h(ucfirst(date_fr($t['date_trajet']))) ?></span><?php endif; ?>
                        </td>
                        <td><?= h($t['itineraire']) ?><span class="sous"><?= (int) $t['nb_eleves'] ?> élève<?= $t['nb_eleves'] > 1 ? 's' : '' ?></span></td>
                        <td>
                            <span class="plaque"><?= h($t['immatriculation']) ?></span><span class="sous"><?= (int) $t['capacite'] ?> places</span>
                            <?php if ($actif && $pbBus): ?><span class="badge rouge" style="margin-top:3px"><?= in_array($t['etat_bus'], ['en_maintenance', 'hors_service'], true) ? 'En panne' : 'Trop petit' ?></span><?php endif; ?>
                        </td>
                        <td>
                            <?= h($t['chauffeur']) ?>
                            <?php if ($actif && $pbChauf): ?><span class="badge rouge" style="margin-top:3px"><?= !$t['chauffeur_dispo'] ? 'Indisponible' : (!$t['chauffeur_actif'] ? 'Compte désactivé' : 'Permis expiré') ?></span><?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= $coulS ?>"><?= h($libS) ?></span>
                            <?php if ($t['problemes']): ?><span class="sous" style="color:var(--rouge)">À remplacer</span><?php endif; ?>
                        </td>
                        <td>
                            <div class="actions">
                                <?php if ($actif): ?>
                                    <a class="ib bleu" title="<?= $t['problemes'] ? 'Remplacer le chauffeur ou le bus' : 'Modifier' ?>" aria-label="Modifier le trajet"
                                       href="modifier_trajet.php?id=<?= (int) $t['id'] ?>&amp;retour=<?= urlencode($retour) ?>"><?= icone('crayon') ?></a>
                                <?php endif; ?>
                                <?php if ($t['statut'] === 'prevu' && $t['date_trajet'] <= date('Y-m-d')) { $form('demarrer', 'demarrer', 'Démarrer le trajet', 'vert'); } ?>
                                <?php if ($t['statut'] === 'en_cours') { $form('terminer', 'arreter', 'Terminer le trajet', 'vert'); } ?>
                                <?php if ($t['statut'] === 'prevu') { $form('annuler', 'annuler', 'Annuler le trajet', 'orange'); } ?>
                                <?php if ($t['statut'] === 'annule' && $t['date_trajet'] >= date('Y-m-d')) { $form('retablir', 'lecture', 'Rétablir le trajet', 'vert'); } ?>
                                <?php if (in_array($t['statut'], ['prevu', 'annule'], true)): ?>
                                    <form method="post" action="supprimer_trajet.php" class="form-suppr" data-nom="<?= h($t['itineraire'] . ' · ' . substr($t['heure_debut'], 0, 5)) ?>">
                                        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                        <input type="hidden" name="retour" value="<?= h($retour) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                        <button class="ib rouge" title="Supprimer" aria-label="Supprimer le trajet"><?= icone('poubelle') ?></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            </div>
            <div class="pagination"><span><?= count($trajets) ?> trajet<?= count($trajets) > 1 ? 's' : '' ?></span></div>
        </section>

    <!-- Fenêtre : confirmation de suppression -->
    <div class="modal-fond" id="modalSuppr" role="dialog" aria-modal="true" aria-labelledby="titreSuppr">
        <div class="modal">
            <div class="pic"><?= icone('poubelle') ?></div>
            <h2 id="titreSuppr">Supprimer ce trajet ?</h2>
            <p>Le trajet <b id="nomSuppr"></b> sera supprimé du planning.</p>
            <div class="boutons">
                <button class="btn btn-secondaire" type="button" id="annulerSuppr">Annuler</button>
                <button class="btn btn-danger" type="button" id="validerSuppr">Supprimer</button>
            </div>
        </div>
    </div>
    <script>
        // Filtres automatiques
        const form = document.getElementById('formFiltres');
        if (form) {
            const envoyer = () => {
                form.querySelectorAll('select').forEach(c => { c.disabled = c.value === '' || c.value === '0'; });
                form.submit();
            };
            form.querySelectorAll('select, input[type=date]').forEach(c => c.addEventListener('change', envoyer));
        }
        // Suppression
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
