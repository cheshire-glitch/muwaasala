<?php
// arrets_itineraire.php — Arrêts d'un itinéraire : ajouter, modifier, changer l'ordre, supprimer
require_once 'commun.php';

$id  = (int) ($_GET['id'] ?? $_POST['itineraire_id'] ?? 0);
$ici = 'arrets_itineraire.php?id=' . $id;

$st = $pdo->prepare('SELECT id, nom FROM itineraires WHERE id = ?');
$st->execute([$id]);
$itin = $st->fetch();
if (!$itin) {
    flash('err', 'Itinéraire introuvable.');
    header('Location: gestion_itineraires.php');
    exit;
}

// Lit et vérifie les champs d'un arrêt (renvoie [données, message d'erreur])
function lire_arret(): array {
    $nom   = trim(preg_replace('/\s+/', ' ', $_POST['nom'] ?? ''));
    $heure = trim($_POST['heure_passage'] ?? '');
    $lat   = trim(str_replace(',', '.', $_POST['latitude'] ?? ''));
    $lng   = trim(str_replace(',', '.', $_POST['longitude'] ?? ''));
    if ($nom === '' || mb_strlen($nom) > 100)          { return [null, "Le nom de l'arrêt est obligatoire (100 caractères maximum)."]; }
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $heure)) { return [null, "L'heure de passage est obligatoire (format HH:MM)."]; }
    if (($lat === '') !== ($lng === ''))                 { return [null, 'Indique la latitude ET la longitude, ou aucune des deux.']; }
    if ($lat !== '' && (!is_numeric($lat) || abs((float) $lat) > 90))  { return [null, 'Latitude invalide (entre -90 et 90, ex. : 11.5721).']; }
    if ($lng !== '' && (!is_numeric($lng) || abs((float) $lng) > 180)) { return [null, 'Longitude invalide (entre -180 et 180, ex. : 43.1456).']; }
    return [[
        'nom' => $nom, 'heure' => $heure . ':00',
        'lat' => $lat !== '' ? round((float) $lat, 6) : null,
        'lng' => $lng !== '' ? round((float) $lng, 6) : null,
    ], null];
}

// ===== Actions =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $idArret = (int) ($_POST['arret_id'] ?? 0);
    // L'arrêt concerné doit appartenir à cet itinéraire
    $arret = null;
    if ($idArret) {
        $st = $pdo->prepare('SELECT id, nom, ordre FROM arrets WHERE id = ? AND itineraire_id = ?');
        $st->execute([$idArret, $id]);
        $arret = $st->fetch();
    }
    try {
        if (!verifier_csrf()) {
            flash('err', 'Session expirée, recharge la page.');
        } elseif ($action === 'ajouter') {
            [$d, $err] = lire_arret();
            if ($err) {
                flash('err', $err);
                $_SESSION['saisie_arret'] = $_POST;
            } else {
                $st = $pdo->prepare('SELECT COALESCE(MAX(ordre), 0) + 1 FROM arrets WHERE itineraire_id = ?');
                $st->execute([$id]);
                $ordre = (int) $st->fetchColumn();
                $pdo->prepare('INSERT INTO arrets (itineraire_id, nom, latitude, longitude, ordre, heure_passage) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$id, $d['nom'], $d['lat'], $d['lng'], $ordre, $d['heure']]);
                flash('ok', "Arrêt « {$d['nom']} » ajouté en position $ordre.");
            }
        } elseif (!$arret) {
            flash('err', 'Arrêt introuvable.');
        } elseif ($action === 'modifier') {
            [$d, $err] = lire_arret();
            if ($err) {
                flash('err', $err);
            } else {
                $pdo->prepare('UPDATE arrets SET nom = ?, latitude = ?, longitude = ?, heure_passage = ? WHERE id = ?')
                    ->execute([$d['nom'], $d['lat'], $d['lng'], $d['heure'], $idArret]);
                flash('ok', "Arrêt « {$d['nom']} » modifié.");
            }
        } elseif ($action === 'monter' || $action === 'descendre') {
            // Échange la position avec l'arrêt voisin
            $sql = $action === 'monter'
                ? 'SELECT id, ordre FROM arrets WHERE itineraire_id = ? AND ordre < ? ORDER BY ordre DESC LIMIT 1'
                : 'SELECT id, ordre FROM arrets WHERE itineraire_id = ? AND ordre > ? ORDER BY ordre LIMIT 1';
            $st = $pdo->prepare($sql);
            $st->execute([$id, $arret['ordre']]);
            $voisin = $st->fetch();
            if ($voisin) {
                $st = $pdo->prepare('SELECT COALESCE(MAX(ordre), 0) + 1 FROM arrets WHERE itineraire_id = ?');
                $st->execute([$id]);
                $temp = (int) $st->fetchColumn();            // position provisoire libre
                $pdo->beginTransaction();
                $maj = $pdo->prepare('UPDATE arrets SET ordre = ? WHERE id = ?');
                $maj->execute([$temp, $arret['id']]);
                $maj->execute([$arret['ordre'], $voisin['id']]);
                $maj->execute([$voisin['ordre'], $arret['id']]);
                $pdo->commit();
                flash('ok', "Arrêt « {$arret['nom']} » déplacé.");
            }
        } elseif ($action === 'supprimer') {
            // Interdit si des élèves montent ou descendent à cet arrêt
            $st = $pdo->prepare('SELECT COUNT(*) FROM affectations_eleves WHERE arret_montee_id = ? OR arret_descente_id = ?');
            $st->execute([$idArret, $idArret]);
            $n = (int) $st->fetchColumn();
            if ($n > 0) {
                flash('err', "Suppression impossible : $n élève" . ($n > 1 ? 's montent ou descendent' : ' monte ou descend') . " à « {$arret['nom']} ». Change d'abord leurs arrêts dans la page Élèves.");
            } else {
                $pdo->beginTransaction();
                $pdo->prepare('DELETE FROM arrets WHERE id = ?')->execute([$idArret]);
                // Renumérote les arrêts suivants (1, 2, 3… sans trou)
                $st = $pdo->prepare('SELECT id FROM arrets WHERE itineraire_id = ? AND ordre > ? ORDER BY ordre');
                $st->execute([$id, $arret['ordre']]);
                $maj = $pdo->prepare('UPDATE arrets SET ordre = ordre - 1 WHERE id = ?');
                foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $suivant) { $maj->execute([$suivant]); }
                $pdo->commit();
                flash('ok', "Arrêt « {$arret['nom']} » supprimé.");
            }
        }
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log(basename(__FILE__) . ' : ' . $ex->getMessage());
        flash('err', "Erreur de base de données : l'opération n'a pas été enregistrée.");
    }
    header('Location: ' . $ici);
    exit;
}

$flash  = lire_flash();
$saisie = $_SESSION['saisie_arret'] ?? [];
unset($_SESSION['saisie_arret']);

$st = $pdo->prepare('
    SELECT ar.id, ar.nom, ar.latitude, ar.longitude, ar.ordre, ar.heure_passage,
           (SELECT COUNT(*) FROM affectations_eleves a WHERE a.arret_montee_id = ar.id)   AS nb_montee,
           (SELECT COUNT(*) FROM affectations_eleves a WHERE a.arret_descente_id = ar.id) AS nb_descente
    FROM arrets ar WHERE ar.itineraire_id = ? ORDER BY ar.ordre');
$st->execute([$id]);
$arrets = $st->fetchAll();
$hm = fn($t) => $t ? substr($t, 0, 5) : '';

haut_page('Arrêts : ' . $itin['nom'], 'gestion_itineraires.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / <a href="gestion_itineraires.php">Itinéraires</a> / Arrêts</div>
                <h1>Arrêts de « <?= h($itin['nom']) ?> »</h1>
                <p>Les arrêts sont parcourus dans l'ordre. Le dernier arrêt est en général l'école (ou le quartier, pour un retour).</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <a class="btn btn-secondaire" href="modifier_itineraire.php?id=<?= (int) $id ?>"><?= icone('crayon') ?> Modifier l'itinéraire</a>
                <a class="btn btn-secondaire" href="gestion_itineraires.php"><?= icone('retour') ?> Retour à la liste</a>
            </div>
        </header>

        <?php afficher_flash($flash); ?>

        <section class="carte">
            <!-- Ajouter un arrêt (il se place à la fin) -->
            <form class="filtres" method="post" action="arrets_itineraire.php" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                <input type="hidden" name="itineraire_id" value="<?= (int) $id ?>">
                <input type="hidden" name="action" value="ajouter">
                <input name="nom" required maxlength="100" placeholder="Nom de l'arrêt (ex. : Marché de Balbala)" style="flex:2 1 220px" value="<?= h($saisie['nom'] ?? '') ?>" aria-label="Nom de l'arrêt" <?= $arrets ? '' : 'autofocus' ?>>
                <input name="heure_passage" type="time" required title="Heure de passage" aria-label="Heure de passage" value="<?= h($saisie['heure_passage'] ?? '') ?>">
                <input name="latitude" inputmode="decimal" placeholder="Latitude (facultatif)" style="flex:1 1 130px" value="<?= h($saisie['latitude'] ?? '') ?>" aria-label="Latitude">
                <input name="longitude" inputmode="decimal" placeholder="Longitude (facultatif)" style="flex:1 1 130px" value="<?= h($saisie['longitude'] ?? '') ?>" aria-label="Longitude">
                <button class="btn btn-primaire" type="submit"><?= icone('plus') ?> Ajouter l'arrêt</button>
            </form>

            <div class="tableau">
            <?php if (!$arrets): ?>
                <div class="vide">
                    <?= icone('pin') ?>
                    <b>Aucun arrêt pour cet itinéraire</b>
                    Ajoute le premier arrêt ci-dessus. Les suivants se placeront à la suite.
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr><th>Ordre</th><th>Arrêt</th><th>Passage</th><th class="col-masquable">Position GPS</th><th>Élèves</th><th style="text-align:right">Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($arrets as $k => $a):
                        $precedent = $k > 0 ? $arrets[$k - 1]['heure_passage'] : null;
                        $incoherent = $precedent && $a['heure_passage'] < $precedent;
                        $donnees = ['id' => (int) $a['id'], 'nom' => $a['nom'], 'heure' => $hm($a['heure_passage']),
                                    'lat' => $a['latitude'] !== null ? rtrim(rtrim((string) $a['latitude'], '0'), '.') : '',
                                    'lng' => $a['longitude'] !== null ? rtrim(rtrim((string) $a['longitude'], '0'), '.') : ''];
                    ?>
                    <tr>
                        <td><span class="num-ordre"><?= $k + 1 ?></span></td>
                        <td><b><?= h($a['nom']) ?></b><?php if ($k === 0): ?><span class="sous">Départ</span><?php elseif ($k === count($arrets) - 1): ?><span class="sous">Arrivée</span><?php endif; ?></td>
                        <td>
                            <?= h($hm($a['heure_passage'])) ?>
                            <?php if ($incoherent): ?><span class="badge aucun" style="margin-top:3px">Avant l'arrêt précédent</span><?php endif; ?>
                        </td>
                        <td class="col-masquable">
                            <?php if ($a['latitude'] !== null && $a['longitude'] !== null): ?>
                                <a class="lien-carte" target="_blank" rel="noopener"
                                   href="https://www.openstreetmap.org/?mlat=<?= h($a['latitude']) ?>&amp;mlon=<?= h($a['longitude']) ?>#map=17/<?= h($a['latitude']) ?>/<?= h($a['longitude']) ?>"><?= icone('pin') ?> Voir sur la carte</a>
                            <?php else: ?><span class="sous">—</span><?php endif; ?>
                        </td>
                        <td><span class="sous" style="margin:0">↑ <?= (int) $a['nb_montee'] ?> montent · ↓ <?= (int) $a['nb_descente'] ?> descendent</span></td>
                        <td>
                            <div class="actions">
                                <?php foreach (['monter' => ['haut', 'Monter', $k === 0], 'descendre' => ['bas', 'Descendre', $k === count($arrets) - 1]] as $act => [$ico, $titre, $off]): ?>
                                <form method="post" action="arrets_itineraire.php">
                                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                    <input type="hidden" name="itineraire_id" value="<?= (int) $id ?>">
                                    <input type="hidden" name="action" value="<?= $act ?>">
                                    <input type="hidden" name="arret_id" value="<?= (int) $a['id'] ?>">
                                    <button class="ib" title="<?= $titre ?>" aria-label="<?= $titre ?> « <?= h($a['nom']) ?> »" <?= $off ? 'disabled' : '' ?>><?= icone($ico) ?></button>
                                </form>
                                <?php endforeach; ?>
                                <button class="ib bleu btn-modif" type="button" title="Modifier" aria-label="Modifier « <?= h($a['nom']) ?> »"
                                        data-arret='<?= h(json_encode($donnees, JSON_UNESCAPED_UNICODE)) ?>'><?= icone('crayon') ?></button>
                                <form method="post" action="arrets_itineraire.php" class="form-suppr" data-nom="<?= h($a['nom']) ?>">
                                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                    <input type="hidden" name="itineraire_id" value="<?= (int) $id ?>">
                                    <input type="hidden" name="action" value="supprimer">
                                    <input type="hidden" name="arret_id" value="<?= (int) $a['id'] ?>">
                                    <button class="ib rouge" title="Supprimer" aria-label="Supprimer « <?= h($a['nom']) ?> »"><?= icone('poubelle') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            </div>
            <div class="pagination"><span><?= count($arrets) ?> arrêt<?= count($arrets) > 1 ? 's' : '' ?></span></div>
        </section>

    <!-- Fenêtre : modifier un arrêt -->
    <div class="modal-fond" id="modalModif" role="dialog" aria-modal="true" aria-labelledby="titreModif">
        <form class="modal" method="post" action="arrets_itineraire.php" autocomplete="off">
            <h2 id="titreModif">Modifier l'arrêt</h2>
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="hidden" name="itineraire_id" value="<?= (int) $id ?>">
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="arret_id" id="mId">
            <div class="grille-form" style="margin-top:12px">
                <div class="champ large"><label for="mNom">Nom <span class="req">*</span></label><input id="mNom" name="nom" required maxlength="100"></div>
                <div class="champ large"><label for="mHeure">Heure de passage <span class="req">*</span></label><input id="mHeure" name="heure_passage" type="time" required></div>
                <div class="champ"><label for="mLat">Latitude</label><input id="mLat" name="latitude" inputmode="decimal" placeholder="11.5721"></div>
                <div class="champ"><label for="mLng">Longitude</label><input id="mLng" name="longitude" inputmode="decimal" placeholder="43.1456"></div>
            </div>
            <div class="boutons">
                <button class="btn btn-secondaire" type="button" data-fermer>Annuler</button>
                <button class="btn btn-primaire" type="submit"><?= icone('disque') ?> Enregistrer</button>
            </div>
        </form>
    </div>

    <!-- Fenêtre : confirmation de suppression -->
    <div class="modal-fond" id="modalSuppr" role="dialog" aria-modal="true" aria-labelledby="titreSuppr">
        <div class="modal">
            <div class="pic"><?= icone('poubelle') ?></div>
            <h2 id="titreSuppr">Supprimer cet arrêt ?</h2>
            <p>L'arrêt <b id="nomSuppr"></b> sera retiré de l'itinéraire. Les arrêts suivants avancent d'une place.</p>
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

        document.querySelectorAll('.btn-modif').forEach(b => b.addEventListener('click', () => {
            const a = JSON.parse(b.dataset.arret);
            document.getElementById('mId').value = a.id;
            document.getElementById('mNom').value = a.nom;
            document.getElementById('mHeure').value = a.heure;
            document.getElementById('mLat').value = a.lat;
            document.getElementById('mLng').value = a.lng;
            ouvrir(document.getElementById('modalModif'));
            document.getElementById('mNom').focus();
        }));

        let formAEnvoyer = null;
        document.querySelectorAll('.form-suppr').forEach(f => f.addEventListener('submit', ev => {
            ev.preventDefault(); formAEnvoyer = f;
            document.getElementById('nomSuppr').textContent = f.dataset.nom;
            ouvrir(document.getElementById('modalSuppr'));
        }));
        document.getElementById('validerSuppr').addEventListener('click', () => { if (formAEnvoyer) formAEnvoyer.submit(); });

        const alerte = document.querySelector('.alerte.ok');
        if (alerte) setTimeout(() => { alerte.style.opacity = 0; setTimeout(() => alerte.remove(), 400); }, 5000);
    </script>
<?php bas_page(); ?>
