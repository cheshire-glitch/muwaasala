<?php
// suivi_bus.php — Espace parent : suivre UN enfant (bus en direct, arrêts, message au chauffeur)
// Ouvert depuis parent_dash.php avec ?eleve=ID. La position n'est visible que pendant le trajet.
// suivi_bus.php?json=1 renvoie l'état de tous les enfants du parent (utilisé pour la mise à jour automatique).
require_once 'espace_parent.php';

$enfants = suivi_enfants($pdo, (int) $moi['id']);

// Mise à jour automatique : la page redemande les données toutes les 10 secondes
if (isset($_GET['json'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(array_map(fn($e) => [
        'id' => (int) $e['id'], 'phrase' => phrase_enfant($e),
        'statut_trajet' => $e['trajet']['statut'] ?? null,
        'statut_enfant' => $e['trajet']['statut_enfant'] ?? null,
        'position' => $e['trajet']['position'] ?? null,
        'arrets'   => $e['trajet']['arrets'] ?? [],
        'prochain' => $e['trajet']['prochain'] ?? null,
        'etat'     => etat_court($e),
    ], $enfants), JSON_UNESCAPED_UNICODE);
    exit;
}

// Seulement l'enfant choisi (et seulement s'il est bien à ce parent)
$idEleve = (int) ($_GET['eleve'] ?? 0);
$enfants = array_values(array_filter($enfants, fn($e) => (int) $e['id'] === $idEleve));
if (!$enfants) { header('Location: parent_dash.php'); exit; }

$libelles = ['prevu' => ['Prévu', 'bleu'], 'en_cours' => ['En route', 'vert'], 'termine' => ['Terminé', 'gris']];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php css_theme(); ?>
    <?php js_theme(); ?>
    <meta name="theme-color" content="#0b1b3f">
    <title>Suivi du bus · Espace parent</title>
    <?php css_app(); ?>
    <!-- Carte : Leaflet + OpenStreetMap (nécessite Internet) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
</head>
<body>
    <?php barre_parent('', 'parent_dash.php'); ?>
    <main class="contenu">
        <?php foreach ($enfants as $e): $t = $e['trajet']; $nom = trim($e['prenom'] . ' ' . $e['nom']); ?>
            <section class="resume enfant" data-eleve="<?= (int) $e['id'] ?>">
                <div class="resume-haut">
                    <div style="display:flex;align-items:center;gap:12px">
                        <?= avatar_enfant($e) ?>
                        <div><b style="font-size:18px"><?= h($nom) ?></b>
                            <span class="details"><?= $e['arret_montee'] ? 'Monte à ' . h($e['arret_montee']) . ' → ' . h($e['arret_descente']) : "Pas encore affecté à un itinéraire" ?></span></div>
                    </div>
                    <?php if ($t): [$lib, $coul] = $libelles[$t['statut']] ?? [$t['statut'], 'gris']; ?>
                        <span class="pastille <?= $coul ?>" data-role="pastille"><?= $lib ?></span>
                    <?php endif; ?>
                </div>

                <p class="phrase-enfant statut-<?= h($t['statut_enfant'] ?? 'attente') ?>" data-role="phrase"><?= h(phrase_enfant($e)) ?></p>

                <?php if ($t): ?>
                    <div class="infos-trajet">
                        <span>🕒 <?= hm($t['heure_debut']) ?> – <?= hm($t['heure_fin']) ?> · <?= h($t['itineraire']) ?></span>
                        <span>🚌 <?= h($t['immatriculation']) ?> · Chauffeur : <?= h($t['chauffeur']) ?></span>
                    </div>
                    <button type="button" class="btn-msg large" data-avec="<?= (int) $t['chauffeur_id'] ?>"
                            data-titre="<?= h($t['chauffeur']) ?> · chauffeur de <?= h($e['prenom']) ?>"
                            data-rapides='<?= h(json_encode([
                                'Merci !',
                                "{$e['prenom']} ne prend pas le bus aujourd'hui.",
                                "J'arrive dans 2 minutes, merci d'attendre.",
                                "Quelqu'un d'autre viendra chercher {$e['prenom']} à l'arrêt.",
                            ], JSON_UNESCAPED_UNICODE)) ?>'>
                        💬 Écrire au chauffeur <span class="badge" data-badge="<?= (int) $t['chauffeur_id'] ?>" hidden>0</span>
                    </button>

                    <!-- Le parcours du bus, arrêt par arrêt -->
                    <h3 class="titre-parcours"><?= $t['sens'] === 'aller' ? '☀️ Aller : tous les arrêts du bus jusqu\'à l\'école' : '🌙 Retour : de l\'école à tous les arrêts' ?></h3>
                    <ol class="suivi-arrets" data-role="etapes" data-sens="<?= h($t['sens']) ?>" data-mon-arret="<?= (int) $e['arret_montee_id'] ?>"
                        data-arrets='<?= h(json_encode($t['arrets'], JSON_UNESCAPED_UNICODE)) ?>'
                        data-prochain="<?= $t['prochain'] === null ? '' : (int) $t['prochain'] ?>" data-statut="<?= h($t['statut']) ?>"></ol>

                    <!-- Carte (limitée à Djibouti) -->
                    <div class="carte-bus" id="carte-<?= (int) $e['id'] ?>" data-statut="<?= h($t['statut']) ?>"
                         data-position='<?= h(json_encode($t['position'])) ?>'></div>
                    <?php if ($t['statut'] === 'en_cours'): ?>
                        <div class="position-texte" data-role="position">
                            <?= $t['position'] ? 'Position du bus à ' . h($t['position']['heure']) : 'En attente de la position du bus…' ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
        <p class="petit" style="text-align:center">La position du bus est visible seulement pendant le trajet. ⭐ = l'arrêt de votre enfant. Mise à jour automatique toutes les 10 secondes.</p>
    </main>

<?php js_messagerie(); ?>
<script>demarrerMessagerie({ url: 'messages_parent.php', csrf: <?= json_encode($csrf) ?>, role: 'parent', trajet: 0 });</script>
<script>
window.addEventListener('load', () => {
    // ===== Carte limitée à Djibouti =====
    const CENTRE = [11.5886, 43.1456];                      // Djibouti-Ville
    const dansDjibouti = (lat, lng) => lat !== null && lng !== null && lat >= 10.9 && lat <= 12.8 && lng >= 41.7 && lng <= 43.5;
    const lienOSM = p => `https://www.openstreetmap.org/?mlat=${p.lat}&mlon=${p.lng}#map=16/${p.lat}/${p.lng}`;
    const ilYa = s => s < 60 ? `il y a ${s} s` : `il y a ${Math.round(s / 60)} min`;
    const cartes = {};
    const icone = typeof L !== 'undefined' ? L.divIcon({ className: 'icone-bus', html: '🚌', iconSize: [40, 40], iconAnchor: [20, 20] }) : null;

    // ===== Liste des arrêts : ✓ passé (avec l'heure), 🚌 prochain, ⭐ arrêt de l'enfant, 🏫 école =====
    function dessinerEtapes(ol, arrets, prochain, statut) {
        const aller = ol.dataset.sens === 'aller', monArret = parseInt(ol.dataset.monArret, 10);
        ol.replaceChildren(...arrets.map((a, i) => {
            const ecole = aller ? i === arrets.length - 1 : i === 0;
            const moi = a.id === monArret;
            const li = document.createElement('li');
            li.className = [a.passe ? 'passe' : '', i === prochain ? 'prochain' : '', moi ? 'moi' : '', ecole ? 'ecole' : ''].join(' ');
            const rond = document.createElement('span');
            rond.className = 'rond';
            rond.textContent = a.passe ? '✓' : (i === prochain ? '🚌' : (ecole ? '🏫' : (moi ? '⭐' : (aller ? i + 1 : arrets.length - i))));
            const texte = document.createElement('div');
            const nom = document.createElement('b');
            nom.textContent = a.nom + (moi ? ' ⭐' : '');
            const info = document.createElement('small');
            info.textContent = a.passe ? (a.heure_reelle ? `Bus passé à ${a.heure_reelle}` : 'Bus passé')
                             : i === prochain ? 'Prochain arrêt du bus'
                             : statut === 'en_cours' ? 'Pas encore'
                             : (aller && a.heure ? `Prévu à ${a.heure}` : '');
            if (moi) info.textContent += ' · arrêt de votre enfant';
            texte.append(nom, info);
            li.append(rond, texte);
            return li;
        }));
    }

    document.querySelectorAll('[data-role=etapes]').forEach(ol => {
        const arrets = JSON.parse(ol.dataset.arrets);
        const prochain = ol.dataset.prochain === '' ? null : parseInt(ol.dataset.prochain, 10);
        dessinerEtapes(ol, arrets, prochain, ol.dataset.statut);
        const div = ol.parentElement.querySelector('.carte-bus');
        const id = div.id.replace('carte-', '');
        const pos = JSON.parse(div.dataset.position);
        const avecGPS = arrets.filter(a => dansDjibouti(a.lat, a.lng));
        if (typeof L === 'undefined') {
            div.classList.add('sans-carte');
            div.textContent = 'Carte indisponible (pas de connexion Internet).';
            cartes[id] = { sansCarte: true, statut: div.dataset.statut };
            return;
        }
        if (!avecGPS.length && !pos) { div.remove(); cartes[id] = { statut: div.dataset.statut }; return; }   // aucun arrêt n'a de GPS
        const carte = L.map(div, { maxBounds: L.latLngBounds([10.9, 41.7], [12.8, 43.5]).pad(0.1), maxBoundsViscosity: 1, minZoom: 9 });
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(carte);
        const aller = ol.dataset.sens === 'aller', monArret = parseInt(ol.dataset.monArret, 10);
        const ronds = {};
        avecGPS.forEach(a => {
            const i = arrets.indexOf(a), moi = a.id === monArret, ecole = aller ? i === arrets.length - 1 : i === 0;
            ronds[a.id] = L.circleMarker([a.lat, a.lng], { radius: moi ? 11 : 7, weight: 3, fillOpacity: .9 })
                .addTo(carte).bindTooltip(`${ecole ? '🏫 ' : ''}${a.nom}${moi ? ' ⭐ votre enfant' : ''}`, { permanent: moi, direction: 'top' });
        });
        const ligneFaite = L.polyline([], { color: '#059669', weight: 6 }).addTo(carte);          // partie déjà faite (vert)
        const ligneReste = L.polyline([], { color: window.Theme.couleur('--primaire'), weight: 4, opacity: .6, dashArray: '8 8' }).addTo(carte);
        const bus = pos && dansDjibouti(pos.lat, pos.lng) ? L.marker([pos.lat, pos.lng], { icon: icone, zIndexOffset: 1000 }).addTo(carte) : null;
        // Cadrage : seulement sur les points à Djibouti ; sinon Djibouti-Ville
        const points = avecGPS.map(a => [a.lat, a.lng]).concat(bus ? [[pos.lat, pos.lng]] : []);
        if (points.length > 1) carte.fitBounds(points, { padding: [30, 30], maxZoom: 16 });
        else carte.setView(points[0] || CENTRE, points.length ? 15 : 13);
        cartes[id] = { carte, bus, ronds, ligneFaite, ligneReste, statut: div.dataset.statut, monArret };
        colorer(cartes[id], arrets);
    });

    // Couleurs de la carte : vert = déjà passé, orange = arrêt de l'enfant, bleu = à venir
    function colorer(c, arrets) {
        if (!c.carte) return;
        const gps = arrets.filter(a => dansDjibouti(a.lat, a.lng));
        gps.forEach(a => c.ronds[a.id] && c.ronds[a.id].setStyle({ color: a.id === c.monArret ? '#ea580c' : (a.passe ? '#059669' : window.Theme.couleur('--primaire')) }));
        const faits = gps.filter(a => a.passe).map(a => [a.lat, a.lng]);
        const reste = gps.filter(a => !a.passe).map(a => [a.lat, a.lng]);
        if (faits.length && c.bus) faits.push([c.bus.getLatLng().lat, c.bus.getLatLng().lng]);
        c.ligneFaite.setLatLngs(faits);
        c.ligneReste.setLatLngs((faits.length ? [faits[faits.length - 1]] : []).concat(reste));
    }

    // Met la page à jour avec les données reçues
    function appliquer(donnees) {
        donnees.forEach(d => {
            const bloc = document.querySelector(`.enfant[data-eleve="${d.id}"]`);
            if (!bloc) return;
            const c = cartes[d.id];
            if (c && d.statut_trajet !== c.statut) { location.reload(); return; }      // le trajet a démarré ou s'est terminé
            const phrase = bloc.querySelector('[data-role=phrase]');
            if (phrase) { phrase.textContent = d.phrase; phrase.className = 'phrase-enfant statut-' + (d.statut_enfant || 'attente'); }
            const ol = bloc.querySelector('[data-role=etapes]');
            if (ol) dessinerEtapes(ol, d.arrets, d.prochain, d.statut_trajet);
            const texte = bloc.querySelector('[data-role=position]');
            if (d.position && texte) {
                texte.innerHTML = '';
                texte.append(`${d.position.il_y_a > 120 ? '⚠ Dernière position connue' : '📡 Position du bus'} à ${d.position.heure} (${ilYa(d.position.il_y_a)})`);
                if (c && c.sansCarte) {
                    const a = document.createElement('a');
                    a.href = lienOSM(d.position); a.target = '_blank'; a.rel = 'noopener'; a.textContent = ' · Voir sur la carte';
                    texte.append(a);
                }
            }
            if (c && c.carte) {
                if (d.position && dansDjibouti(d.position.lat, d.position.lng)) {
                    if (c.bus) c.bus.setLatLng([d.position.lat, d.position.lng]);
                    else c.bus = L.marker([d.position.lat, d.position.lng], { icon: icone, zIndexOffset: 1000 }).addTo(c.carte);
                    if (!c.carte.getBounds().contains(c.bus.getLatLng())) c.carte.panTo(c.bus.getLatLng());
                }
                colorer(c, d.arrets);
            }
        });
    }

    async function rafraichir() {
        if (document.hidden) return;
        try {
            const rep = await fetch('suivi_bus.php?json=1', { cache: 'no-store', credentials: 'same-origin' });
            if (rep.status === 401) { location.href = 'login.php'; return; }
            const donnees = await rep.json();
            appliquer(donnees);
            surveillerEnfants(donnees);   // son + notification : le bus arrive, l'enfant est monté, arrivé
        } catch (e) { /* réseau coupé : on réessaie au prochain tour */ }
    }
    rafraichir();
    setInterval(rafraichir, 10000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) rafraichir(); });
});
</script>
</body>
</html>
