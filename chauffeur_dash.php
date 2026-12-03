<?php
// chauffeur_dash.php — Écran du chauffeur (téléphone), le plus simple possible :
//   ALLER  : arrêt 1 → arrêt 2 → … → école   (✓ quand l'élève monte, puis « Tous descendus » à l'école)
//   RETOUR : école → … → arrêt 2 → arrêt 1   (« Tous montés » à l'école, puis ✓ quand l'élève descend à son arrêt)
// Pendant le trajet, la position du téléphone est envoyée aux parents (automatique).
require_once 'espace_chauffeur.php';

$flash = lire_flash();
$aujourdhui = date('Y-m-d');

// Les trajets du chauffeur aujourd'hui (aller le matin, retour l'après-midi)
$st = $pdo->prepare("SELECT t.id, t.heure_debut, t.statut FROM trajets t
                     WHERE t.chauffeur_id = ? AND t.date_trajet = ? AND t.statut <> 'annule' ORDER BY t.heure_debut");
$st->execute([$moi['id'], $aujourdhui]);
$duJour = $st->fetchAll();

// Trajet affiché : celui choisi, sinon celui en cours, sinon le prochain prévu, sinon le dernier
$idChoisi = (int) ($_GET['trajet'] ?? 0);
if (!$idChoisi) {
    foreach (['en_cours', 'prevu'] as $statut) {
        foreach ($duJour as $t) { if ($t['statut'] === $statut) { $idChoisi = (int) $t['id']; break 2; } }
    }
    if (!$idChoisi && $duJour) { $idChoisi = (int) end($duJour)['id']; }
}
// Pas de trajet aujourd'hui : on montre quand même le PROCHAIN trajet (pour voir ses arrêts et ses élèves)
if (!$idChoisi) {
    $st = $pdo->prepare("SELECT id FROM trajets WHERE chauffeur_id = ? AND date_trajet > ? AND statut = 'prevu' ORDER BY date_trajet, heure_debut LIMIT 1");
    $st->execute([$moi['id'], $aujourdhui]);
    $idChoisi = (int) $st->fetchColumn();
}
$trajet = $idChoisi ? charger_trajet($pdo, $idChoisi, (int) $moi['id']) : null;

if ($trajet) {
    $aller   = $trajet['sens'] === 'aller';
    $eleves  = eleves_du_trajet($pdo, $trajet);
    $arrets  = arrets_itineraire($pdo, (int) $trajet['itineraire_id'], $trajet['sens']);
    $enCours = $trajet['statut'] === 'en_cours';
    $estAujourdhui = $trajet['date_trajet'] === $aujourdhui;
    $modifiable = $enCours || ($trajet['statut'] === 'prevu' && $estAujourdhui);
    $dansBus = count(array_filter($eleves, fn($e) => $e['statut'] === 'monte'));
    $avecGPS = array_values(array_filter($arrets, fn($a) => $a['latitude'] !== null));
}

// Petit formulaire pour un bouton
function bouton(string $action, string $texte, string $classe, int $trajet, string $csrf, string $ancre, array $extra = [], string $titre = ''): string {
    $html = '<form method="post" action="appel_trajet.php">'
          . '<input type="hidden" name="csrf" value="' . h($csrf) . '">'
          . '<input type="hidden" name="trajet_id" value="' . $trajet . '">'
          . '<input type="hidden" name="action" value="' . h($action) . '">'
          . '<input type="hidden" name="ancre" value="' . h($ancre) . '">';
    foreach ($extra as $k => $v) { $html .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">'; }
    return $html . '<button class="' . $classe . '"' . ($titre ? ' aria-label="' . h($titre) . '"' : '') . '>' . $texte . '</button></form>';
}

// « 1er arrêt », « 2e arrêt »…
function rang_arret(int $n): string { return $n === 1 ? '1er arrêt' : $n . 'e arrêt'; }

/**
 * Tableau des élèves d'un arrêt : Élève | Parent (fusionné pour les frères et sœurs) | Présence ✓
 * $action = 'coche_monte' (l'élève monte ici) ou 'descendu' (l'élève descend ici)
 */
function table_eleves(array $liste, string $action, array $ctx): string {
    if (!$liste) { return '<small class="aucun">Aucun élève à cet arrêt</small>'; }
    // Regrouper les élèves qui ont le même parent (les frères et sœurs)
    $groupes = [];
    foreach ($liste as $e) { $groupes[$e['parent_id'] ? 'p' . $e['parent_id'] : 'e' . $e['id']][] = $e; }

    $html = '<table class="tab-eleves"><thead><tr><th>Élève</th><th>Parent</th><th>Présence</th></tr></thead><tbody>';
    foreach ($groupes as $groupe) {
        $n = count($groupe);
        foreach ($groupe as $i => $e) {
            $nom = $e['prenom'] . ' ' . $e['nom'];
            if ($action === 'coche_monte') {
                $coche = in_array($e['statut'], ['monte', 'descendu'], true);
                $actif = $ctx['modifiable'] && $e['statut'] !== 'descendu';
            } else {
                $coche = $e['statut'] === 'descendu';
                $actif = $ctx['enCours'] && in_array($e['statut'], ['monte', 'descendu'], true);
            }
            $html .= '<tr class="' . ($coche ? 'fait' : '') . '">';
            // Colonne 1 : élève (photo + nom)
            $html .= '<td class="col-eleve"><button type="button" class="zoom" data-nom="' . h($nom) . '">' . avatar_eleve($e) . '</button><b>' . h($e['prenom']) . '<br><small>' . h($e['nom']) . '</small></b></td>';
            // Colonne 2 : parent (une seule case pour tous ses enfants de cet arrêt)
            if ($i === 0) {
                $html .= '<td class="col-parent" rowspan="' . $n . '">' . case_parent($groupe, $action, $ctx) . '</td>';
            }
            // Colonne 3 : présence (une case ✓ par élève)
            $html .= '<td class="col-presence">' . ($actif
                ? bouton($action, '✓', 'case' . ($coche ? ' cochee' : ''), $ctx['trajet'], $ctx['csrf'], $ctx['ancre'], ['eleve_id' => $e['id']], ($action === 'coche_monte' ? 'Présent : ' : 'Descendu : ') . $nom)
                : '<span class="case' . ($coche ? ' cochee' : '') . '">✓</span>') . '</td></tr>';
        }
    }
    return $html . '</tbody></table>';
}

// Case « parent » : son nom et le bouton 💬 Message (messagerie du site, sans numéro de téléphone)
function case_parent(array $groupe, string $action, array $ctx): string {
    $e = $groupe[0];
    if (!$e['parent_id']) { return '<small class="aucun">Pas de parent enregistré</small>'; }
    $prenoms = array_map(fn($x) => $x['prenom'], $groupe);
    $plusieurs = count($prenoms) > 1;
    $noms = $plusieurs ? implode(', ', array_slice($prenoms, 0, -1)) . ' et ' . end($prenoms) : $prenoms[0];
    $arret = $ctx['arret'];
    // Messages tout prêts (un seul appui, le chauffeur n'a pas à écrire en conduisant)
    if ($ctx['aller']) {
        $rapides = [
            "Le bus arrive à l'arrêt « $arret ». Merci de préparer $noms.",
            "Je suis à l'arrêt « $arret », j'attends $noms.",
            "$noms " . ($plusieurs ? 'sont bien montés' : 'est bien monté(e)') . ' dans le bus.',
            "$noms " . ($plusieurs ? 'sont bien arrivés' : 'est bien arrivé(e)') . " à l'école.",
            "Le bus a environ 10 minutes de retard.",
        ];
    } else {
        $rapides = [
            "$noms " . ($plusieurs ? 'sont bien montés' : 'est bien monté(e)') . " dans le bus du retour.",
            "Le bus arrive bientôt à « $arret ». Merci d'être à l'arrêt.",
            "$noms " . ($plusieurs ? 'sont bien descendus' : 'est bien descendu(e)') . " à « $arret ».",
            "Le bus a environ 10 minutes de retard.",
        ];
    }
    return '<b class="nom-parent">' . h($e['nom_parent'] ?: 'Parent') . '</b>'
         . '<button type="button" class="btn-msg" data-avec="' . (int) $e['parent_id'] . '"'
         . ' data-titre="' . h(($e['nom_parent'] ?: 'Parent') . ' · parent de ' . $noms) . '"'
         . ' data-rapides="' . h(json_encode($rapides, JSON_UNESCAPED_UNICODE)) . '">'
         . '💬 Message <span class="badge" data-badge="' . (int) $e['parent_id'] . '" hidden>0</span></button>';
}

haut_page('Mon trajet', '', $trajet && $avecGPS);
?>
        <?php afficher_flash($flash); ?>

        <?php if (!$moi['disponible']): ?>
            <div class="alerte err">Tu es déclaré indisponible. Contacte l'administration si ce n'est plus le cas.</div>
        <?php endif; ?>

        <?php if (!$trajet): ?>
            <section class="tete-app">
                <span class="tete-ico"><?= ico_app('volant') ?></span>
                <div><h1>Bonjour <?= h($moi['prenom']) ?></h1><p>Aucun trajet ne t'est encore confié. L'administration doit créer un trajet (page Trajets) avec ton nom.</p></div>
            </section>
        <?php else: ?>

        <!-- 1. Choisir : Aller ou Retour -->
        <?php if (count($duJour) > 1): ?>
            <nav class="choix-sens">
                <?php foreach ($duJour as $t): $s = sens_trajet($t); ?>
                    <a class="<?= (int) $t['id'] === (int) $trajet['id'] ? 'actif' : '' ?>" href="chauffeur_dash.php?trajet=<?= (int) $t['id'] ?>">
                        <?= $s === 'aller' ? '☀️ Aller' : '🌙 Retour' ?> <small><?= hm($t['heure_debut']) ?><?= $t['statut'] === 'termine' ? ' ✔' : '' ?></small>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <!-- 2. Le trajet en une ligne + le gros bouton -->
        <section class="entete-trajet">
            <h1><?= $aller ? '☀️ ALLER' : '🌙 RETOUR' ?> · <?= hm($trajet['heure_debut']) ?></h1>
            <p><?= $aller ? h($arrets[0]['nom'] ?? '') . ' ➜ 🏫 ' . h(end($arrets)['nom'] ?? 'École') : '🏫 ' . h($arrets[0]['nom'] ?? 'École') . ' ➜ ' . h(end($arrets)['nom'] ?? '') ?></p>
            <?php if (!$estAujourdhui): ?>
                <p class="note">📅 Pas de trajet aujourd'hui. Voici ton prochain trajet : <b><?= h(date_fr($trajet['date_trajet'])) ?></b>. Tu pourras cocher les élèves ce jour-là.</p>
            <?php elseif ($trajet['statut'] === 'prevu'): ?>
                <?= bouton('demarrer', '▶ DÉMARRER', 'btn btn-principal', (int) $trajet['id'], $csrf, '') ?>
            <?php elseif ($enCours): ?>
                <p class="gps" id="partage" data-trajet="<?= (int) $trajet['id'] ?>"><span class="point" id="partagePoint"></span> <span id="partageTitre">Recherche du GPS…</span> <small id="partageInfo"></small> <button type="button" class="btn-lien" id="partageBouton" hidden></button></p>
            <?php else: ?>
                <p class="note">✔ Trajet terminé.</p>
            <?php endif; ?>
        </section>

        <?php if (!$arrets): ?><p class="vide">Cet itinéraire n'a pas encore d'arrêts.</p><?php endif; ?>

        <!-- 3. Les arrêts, dans l'ordre, avec les élèves de chaque arrêt -->
        <ol class="arrets">
        <?php foreach ($arrets as $k => $ar):
            $idA = (int) $ar['id'];
            $ancre = 'arret-' . $idA;
            $ecole = $aller ? $k === count($arrets) - 1 : $k === 0;
            // Les élèves concernés par cet arrêt
            $montent    = array_filter($eleves, fn($e) => $e['monte_ici'] === $idA);
            $descendent = array_filter($eleves, fn($e) => $e['descend_ici'] === $idA);
            $numero = $ecole ? '🏫' : ($aller ? $k + 1 : $k);
            $ctx = ['trajet' => (int) $trajet['id'], 'csrf' => $csrf, 'ancre' => $ancre, 'modifiable' => $modifiable, 'enCours' => $enCours,
                    'aller' => $aller, 'arret' => $ar['nom'], 'chauffeur' => $moi['nom_complet']];
        ?>
            <li class="arret <?= $ecole ? 'ecole' : '' ?>" id="<?= $ancre ?>">
                <div class="arret-titre">
                    <span class="num"><?= $numero ?></span>
                    <b><?= h($ar['nom']) ?> <span class="rang"><?= $ecole ? ($aller ? 'Destination' : 'Départ') : rang_arret($aller ? $k + 1 : $k) ?></span></b>
                    <?php if ($aller): ?><small><?= hm($ar['heure_passage']) ?></small><?php endif; ?>
                    <?php if ($ar['latitude'] !== null): ?>
                        <a class="y-aller" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= h($ar['latitude'] . ',' . $ar['longitude']) ?>&amp;travelmode=driving">🧭</a>
                    <?php endif; ?>
                </div>

                <?php if ($aller && !$ecole): // ALLER : les élèves de cet arrêt montent ?>
                    <?= table_eleves($montent, 'coche_monte', $ctx) ?>

                <?php elseif ($aller && $ecole): // ALLER : arrivée à l'école ?>
                    <?php $aDescendre = array_filter($descendent, fn($e) => $e['statut'] === 'monte');
                          $arrives = count(array_filter($descendent, fn($e) => $e['statut'] === 'descendu')); ?>
                    <p class="info-ecole"><?= $arrives ?> élève<?= $arrives > 1 ? 's' : '' ?> arrivé<?= $arrives > 1 ? 's' : '' ?> · <?= count($aDescendre) ?> dans le bus</p>
                    <?php if ($enCours && $aDescendre): ?>
                        <?= bouton('tous_descendus', '✓ Tous descendus à l\'école', 'btn btn-bleu', (int) $trajet['id'], $csrf, $ancre, ['arret_id' => $idA]) ?>
                    <?php endif; ?>

                <?php elseif (!$aller && $ecole): // RETOUR : tout le monde monte à l'école ?>
                    <?= table_eleves($montent, 'coche_monte', $ctx) ?>
                    <?php $pasMontes = array_filter($montent, fn($e) => !$e['statut']); ?>
                    <?php if ($modifiable && count($pasMontes) > 1): ?>
                        <?= bouton('tous_montes', '✓ Tous montés (' . count($pasMontes) . ')', 'btn btn-bleu', (int) $trajet['id'], $csrf, $ancre, ['arret_id' => $idA]) ?>
                    <?php endif; ?>

                <?php else: // RETOUR : les élèves de cet arrêt descendent ?>
                    <?= table_eleves($descendent, 'descendu', $ctx) ?>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
        </ol>

        <!-- 4. Terminer -->
        <?php if ($enCours): ?>
            <section class="fin">
                <?php if ($dansBus): ?><p>Encore <?= $dansBus ?> élève<?= $dansBus > 1 ? 's' : '' ?> dans le bus.</p><?php endif; ?>
                <?= bouton('terminer', '■ TERMINER LE TRAJET', 'btn btn-principal' . ($dansBus ? ' desactive' : ''), (int) $trajet['id'], $csrf, '') ?>
            </section>
        <?php endif; ?>

        <!-- Carte (cachée, s'ouvre si besoin) -->
        <?php if ($avecGPS): ?>
            <details class="voir-carte">
                <summary>🗺 Voir la carte</summary>
                <div class="carte-bus" id="carteChauffeur"
                     data-arrets='<?= h(json_encode(array_map(fn($a) => ['nom' => $a['nom'], 'lat' => (float) $a['latitude'], 'lng' => (float) $a['longitude']], $avecGPS), JSON_UNESCAPED_UNICODE)) ?>'></div>
            </details>
        <?php endif; ?>
        <?php endif; ?>

    <?php js_messagerie(); ?>
    <script>demarrerMessagerie({ url: 'messages_chauffeur.php', csrf: <?= json_encode($csrf) ?>, role: 'chauffeur', trajet: <?= $trajet ? (int) $trajet['id'] : 0 ?> });</script>

    <!-- Photo en grand pour reconnaître l'élève -->
    <div class="zoom-fond" id="zoomFond" role="dialog" aria-modal="true" aria-label="Photo de l'élève">
        <div class="zoom-boite"><div id="zoomImage"></div><b id="zoomNom"></b><small>Touche pour fermer</small></div>
    </div>
    <script>
        const fond = document.getElementById('zoomFond');
        document.querySelectorAll('.zoom').forEach(b => b.addEventListener('click', () => {
            document.getElementById('zoomImage').replaceChildren(b.firstElementChild.cloneNode(true));
            document.getElementById('zoomNom').textContent = b.dataset.nom;
            fond.classList.add('ouvert');
        }));
        fond.addEventListener('click', () => fond.classList.remove('ouvert'));
    </script>
    <?php if ($trajet && $avecGPS): ?>
    <script>
        // ----- Carte limitée à Djibouti (s'affiche quand on ouvre « Voir la carte ») -----
        window.carteChauffeur = null;
        (function () {
            const div = document.getElementById('carteChauffeur');
            if (typeof L === 'undefined') { div.classList.add('sans-carte'); div.textContent = 'Carte indisponible (pas de connexion Internet).'; return; }
            const DJIBOUTI = L.latLngBounds([10.9, 41.7], [12.8, 43.5]);
            const arrets = JSON.parse(div.dataset.arrets);
            const carte = L.map(div, { maxBounds: DJIBOUTI.pad(0.1), maxBoundsViscosity: 1, minZoom: 9 });
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(carte);
            const points = arrets.map(a => [a.lat, a.lng]);
            arrets.forEach((a, i) => L.circleMarker([a.lat, a.lng], { radius: 8, color: window.Theme.couleur('--primaire'), fillOpacity: .9, weight: 3 }).addTo(carte).bindTooltip(a.nom));
            if (points.length > 1) L.polyline(points, { color: window.Theme.couleur('--primaire'), weight: 4, opacity: .6 }).addTo(carte);
            const cadrer = () => points.length > 1 ? carte.fitBounds(points, { padding: [30, 30], maxZoom: 16 }) : carte.setView(points[0], 15);
            cadrer();
            div.closest('details').addEventListener('toggle', () => { carte.invalidateSize(); cadrer(); });
            let bus = null;
            window.carteChauffeur = { placer(lat, lng) {
                if (lat < 10.9 || lat > 12.8 || lng < 41.7 || lng > 43.5) return;   // hors Djibouti : ignoré
                const icone = L.divIcon({ className: 'icone-bus', html: '🚌', iconSize: [40, 40], iconAnchor: [20, 20] });
                if (bus) bus.setLatLng([lat, lng]); else bus = L.marker([lat, lng], { icon: icone, zIndexOffset: 1000 }).addTo(carte);
            } };
        })();
    </script>
    <?php endif; ?>
    <?php if ($trajet && $enCours): ?>
    <script>
        // ----- Partage de la position en direct (pendant le trajet seulement) -----
        (function () {
            const zone = document.getElementById('partage');
            const trajet = zone.dataset.trajet;
            const titre = document.getElementById('partageTitre'), info = document.getElementById('partageInfo');
            const point = document.getElementById('partagePoint'), bouton = document.getElementById('partageBouton');
            const CLE_PAUSE = 'partage_pause_' + trajet;
            const INTERVALLE = 10000;      // au plus une position toutes les 10 secondes
            let suivi = null, dernierEnvoi = 0, dernierePos = null, verrou = null;

            const etat = (classe, t, i) => { point.className = 'point ' + classe; titre.textContent = t; if (i !== undefined) info.textContent = i; };
            const enPause = () => { try { return localStorage.getItem(CLE_PAUSE) === '1'; } catch (e) { return false; } };
            const memoriserPause = v => { try { v ? localStorage.setItem(CLE_PAUSE, '1') : localStorage.removeItem(CLE_PAUSE); } catch (e) {} };

            // Distance en mètres entre deux positions
            const distance = (a, b) => {
                const R = 6371000, r = x => x * Math.PI / 180;
                const dLat = r(b.lat - a.lat), dLng = r(b.lng - a.lng);
                const h = Math.sin(dLat / 2) ** 2 + Math.cos(r(a.lat)) * Math.cos(r(b.lat)) * Math.sin(dLng / 2) ** 2;
                return 2 * R * Math.asin(Math.sqrt(h));
            };

            async function envoyer(pos) {
                const p = { lat: pos.coords.latitude, lng: pos.coords.longitude, precision: Math.round(pos.coords.accuracy || 0) };
                if (window.carteChauffeur) window.carteChauffeur.placer(p.lat, p.lng);   // le chauffeur se voit sur sa carte
                const maintenant = Date.now();
                // On n'envoie pas plus souvent que nécessaire (économise la batterie et la base)
                if (dernierePos && maintenant - dernierEnvoi < INTERVALLE && distance(dernierePos, p) < 25) return;
                dernierEnvoi = maintenant; dernierePos = p;
                const donnees = new FormData();
                donnees.append('csrf', <?= json_encode($csrf) ?>);
                donnees.append('trajet_id', trajet);
                donnees.append('latitude', p.lat);
                donnees.append('longitude', p.lng);
                donnees.append('precision', p.precision);
                try {
                    const rep = await fetch('envoyer_position.php', { method: 'POST', body: donnees, credentials: 'same-origin' });
                    const res = await rep.json();
                    if (!res.ok) throw new Error(res.message || 'Refusé');
                    etat('vert', 'Les parents voient le bus', `(${res.heure})`);
                } catch (e) {
                    etat('orange', 'Pas de connexion', 'Nouvel essai automatique.');
                    dernierEnvoi = 0;
                }
            }

            function demarrer() {
                if (!('geolocation' in navigator)) { etat('rouge', 'Localisation impossible', "Ce téléphone ne permet pas la localisation."); bouton.hidden = true; return; }
                if (!window.isSecureContext) { etat('rouge', 'Localisation bloquée', "Le navigateur exige une adresse https (ou localhost) pour partager la position."); bouton.hidden = true; return; }
                etat('orange', 'Recherche du GPS…', 'Autorise la localisation.');
                suivi = navigator.geolocation.watchPosition(envoyer, err => {
                    const msg = err.code === 1 ? 'Tu as refusé la localisation : autorise-la dans les réglages du navigateur.'
                              : err.code === 3 ? 'Le GPS met du temps à répondre…' : 'Position introuvable pour le moment.';
                    etat(err.code === 1 ? 'rouge' : 'orange', 'Position non partagée', msg);
                }, { enableHighAccuracy: true, maximumAge: 5000, timeout: 20000 });
                // Garde l'écran allumé pendant le trajet (sinon le partage s'arrête)
                if ('wakeLock' in navigator) navigator.wakeLock.request('screen').then(v => verrou = v).catch(() => {});
                bouton.textContent = 'Pause'; bouton.hidden = false;
            }
            function arreter() {
                if (suivi !== null) navigator.geolocation.clearWatch(suivi);
                suivi = null; dernierePos = null;
                if (verrou) { verrou.release().catch(() => {}); verrou = null; }
                etat('gris', 'GPS en pause', '');
                bouton.textContent = 'Reprendre'; bouton.hidden = false;
            }
            bouton.addEventListener('click', () => {
                if (suivi === null) { memoriserPause(false); demarrer(); } else { memoriserPause(true); arreter(); }
            });
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible' && suivi !== null && 'wakeLock' in navigator) navigator.wakeLock.request('screen').then(v => verrou = v).catch(() => {});
            });
            if (enPause()) { arreter(); } else { demarrer(); }
        })();
    </script>
    <?php endif; ?>
<?php bas_page(); ?>
