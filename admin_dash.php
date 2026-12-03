<?php
// admin_dash.php — Tableau de bord de l'administration
// Même menu latéral et même design que toutes les autres pages d'administration (commun.php + css_transport()).
require_once __DIR__ . '/securite.php';   // session sécurisée (même session que login.php) + en-têtes
// Rafraîchissement automatique (JSON) alors que la session a expiré : on répond 401 (le script renvoie vers la connexion)
if (isset($_GET['json']) && ($_SESSION['role'] ?? '') !== 'admin') { http_response_code(401); exit; }
require_once 'commun.php';   // réservé aux admins + $pdo, h(), icone(), haut_page(), bas_page()

// Rassemble toutes les données du tableau de bord (lues dans la base à chaque appel)
function collecter(PDO $pdo): array {
    $n = fn($sql) => (int) $pdo->query($sql)->fetchColumn();
    $libelles = ['prevu' => 'Prévu', 'en_cours' => 'En cours', 'termine' => 'Terminé', 'annule' => 'Annulé'];
    $stats = [
        'eleves'      => $n("SELECT COUNT(*) FROM eleves WHERE actif = 1"),
        'parents'     => $n("SELECT COUNT(*) FROM parents"),
        'chauffeurs'  => $n("SELECT COUNT(*) FROM chauffeurs"),
        'vehicules'   => $n("SELECT COUNT(*) FROM vehicules"),
        'itineraires' => $n("SELECT COUNT(*) FROM itineraires"),
        'en_cours'    => $n("SELECT COUNT(*) FROM trajets WHERE statut = 'en_cours' AND date_trajet = CURDATE()"),
    ];
    // Messages du formulaire « Contact us » (0 / liste vide si la table n'existe pas encore)
    $stats['messages'] = 0; $messages = [];
    try {
        $stats['messages'] = $n("SELECT COUNT(*) FROM messages_contact WHERE lu = 0");
        foreach ($pdo->query("SELECT id, nom, email, sujet, message, lu, date_envoi FROM messages_contact ORDER BY date_envoi DESC, id DESC LIMIT 5") as $r) {
            $messages[] = [
                'id'      => (int) $r['id'],
                'date'    => date('d/m H:i', strtotime($r['date_envoi'])),
                'nom'     => $r['nom'],
                'email'   => $r['email'],
                'sujet'   => $r['sujet'] ?: '(Sans sujet)',
                'extrait' => mb_strimwidth(preg_replace('/\s+/', ' ', $r['message']), 0, 90, '…'),
                'lu'      => (int) $r['lu'],
            ];
        }
    } catch (PDOException $e) { /* table absente : le bloc affichera « aucun message » */ }
    // Trajets du jour par statut
    $statuts = ['prevu' => 0, 'en_cours' => 0, 'termine' => 0, 'annule' => 0];
    foreach ($pdo->query("SELECT statut, COUNT(*) AS n FROM trajets WHERE date_trajet = CURDATE() GROUP BY statut") as $r) {
        $statuts[$r['statut']] = (int) $r['n'];
    }
    // Trajets des 7 derniers jours
    $brut = [];
    foreach ($pdo->query("SELECT date_trajet AS d, COUNT(*) AS n FROM trajets
                          WHERE date_trajet >= CURDATE() - INTERVAL 6 DAY AND date_trajet <= CURDATE()
                          GROUP BY date_trajet") as $r) {
        $brut[$r['d']] = (int) $r['n'];
    }
    $abr = ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'];
    $sem_labels = []; $sem_data = [];
    for ($i = 6; $i >= 0; $i--) {
        $ts = strtotime("-$i day");
        $sem_labels[] = $abr[(int) date('w', $ts)] . ' ' . date('d/m', $ts);
        $sem_data[]   = $brut[date('Y-m-d', $ts)] ?? 0;
    }
    // Élèves par itinéraire
    $it_labels = []; $it_data = [];
    foreach ($pdo->query("SELECT i.nom, COUNT(a.id) AS n
                          FROM itineraires i
                          LEFT JOIN affectations_eleves a ON a.itineraire_id = i.id
                          GROUP BY i.id, i.nom ORDER BY i.nom") as $r) {
        $it_labels[] = $r['nom'];
        $it_data[]   = (int) $r['n'];
    }
    // État des véhicules
    $etats = ['disponible' => 0, 'en_service' => 0, 'en_maintenance' => 0, 'hors_service' => 0];
    foreach ($pdo->query("SELECT etat, COUNT(*) AS n FROM vehicules GROUP BY etat") as $r) {
        $etats[$r['etat']] = (int) $r['n'];
    }
    // Élèves par classe
    $cl_labels = []; $cl_data = [];
    foreach ($pdo->query("SELECT COALESCE(c.nom, 'Sans classe') AS nom, COUNT(e.id) AS n
                          FROM eleves e
                          LEFT JOIN classes c ON c.id = e.classe_id
                          WHERE e.actif = 1
                          GROUP BY c.id, c.nom ORDER BY nom") as $r) {
        $cl_labels[] = $r['nom'];
        $cl_data[]   = (int) $r['n'];
    }
    // Trajets du jour (tableau)
    $trajets = [];
    foreach ($pdo->query(
        "SELECT i.nom AS itineraire, v.immatriculation,
                CONCAT(u.prenom, ' ', u.nom) AS chauffeur, t.heure_debut, t.statut
         FROM trajets t
         JOIN itineraires i  ON i.id = t.itineraire_id
         JOIN vehicules v    ON v.id = t.vehicule_id
         JOIN chauffeurs c   ON c.id = t.chauffeur_id
         JOIN utilisateurs u ON u.id = c.utilisateur_id
         WHERE t.date_trajet = CURDATE()
         ORDER BY t.heure_debut") as $r) {
        $trajets[] = [
            'itineraire' => $r['itineraire'],
            'vehicule'   => $r['immatriculation'],
            'chauffeur'  => $r['chauffeur'],
            'heure'      => $r['heure_debut'] ? substr($r['heure_debut'], 0, 5) : '—',
            'statut'     => $r['statut'],
            'label'      => $libelles[$r['statut']] ?? $r['statut'],
        ];
    }
    // Derniers incidents (tableau)
    $incidents = [];
    foreach ($pdo->query(
        "SELECT inc.type, inc.description, inc.date_heure, i.nom AS itineraire
         FROM incidents inc
         JOIN trajets t     ON t.id = inc.trajet_id
         JOIN itineraires i ON i.id = t.itineraire_id
         ORDER BY inc.date_heure DESC LIMIT 5") as $r) {
        $incidents[] = [
            'date'        => date('d/m H:i', strtotime($r['date_heure'])),
            'itineraire'  => $r['itineraire'],
            'type'        => ucfirst($r['type']),
            'description' => $r['description'],
        ];
    }
    return [
        'stats'       => $stats,
        'statuts'     => array_values($statuts),
        'semaine'     => ['labels' => $sem_labels, 'data' => $sem_data],
        'itineraires' => ['labels' => $it_labels,  'data' => $it_data],
        'vehicules'   => array_values($etats),
        'classes'     => ['labels' => $cl_labels,  'data' => $cl_data],
        'trajets'     => $trajets,
        'incidents'   => $incidents,
        'messages'    => $messages,
        'heure'       => date('H:i:s'),
    ];
}
// Appel automatique du navigateur : renvoie les données fraîches en JSON
if (isset($_GET['json'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(collecter($pdo), JSON_UNESCAPED_UNICODE);
    exit;
}
$D = collecter($pdo);
// Date en français
$jours = ['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'];
$mois  = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
$date_fr = ucfirst($jours[(int) date('w')]) . ' ' . date('j') . ' ' . $mois[(int) date('n') - 1] . ' ' . date('Y');
// [titre, clé des statistiques, icône, couleur, page]
$cartes = [
    ['Élèves actifs',    'eleves',      'eleves',    'bleu',   'gestion_eleve.php'],
    ['Parents',          'parents',     'parents',   'accent', 'gestion_parents.php'],
    ['Chauffeurs',       'chauffeurs',  'chauffeur', 'orange', 'gestion_chauffeurs.php'],
    ['Véhicules',        'vehicules',   'bus',       'bleu',   'gestion_vehicules.php'],
    ['Itinéraires',      'itineraires', 'carte',     'accent', 'gestion_itineraires.php'],
    ['Trajets en cours', 'en_cours',    'demarrer',  'vert',   'gestion_trajets.php'],
    ['Messages non lus', 'messages',    'enveloppe', 'rouge',  'admin_messages.php'],
];
haut_page('Tableau de bord', 'admin_dash.php');
?>
        <section class="banniere anim">
            <h1>Bonjour, <?= h($_SESSION['prenom'] ?? '') ?></h1>
            <p>Voici l'état du transport scolaire en un coup d'œil.</p>
            <div class="ligne">
                <span class="puce"><?= icone('calendrier') ?> <?= h($date_fr) ?></span>
                <span class="puce"><i class="direct" id="point"></i><span id="etat">En direct</span> · <span id="heure"><?= h($D['heure']) ?></span></span>
            </div>
        </section>

        <section class="kpis kpis-7">
            <?php foreach ($cartes as $i => [$titre, $cle, $ico, $couleur, $url]): ?>
                <a class="kpi anim" href="<?= $url ?>" style="animation-delay: <?= 0.05 * $i ?>s">
                    <div class="pic <?= $couleur ?>"><?= icone($ico) ?></div>
                    <div><strong data-cle="<?= $cle ?>">0</strong><span><?= h($titre) ?></span></div>
                </a>
            <?php endforeach; ?>
        </section>

        <section class="graphes">
            <div class="carte bloc anim">
                <div class="bloc-tete"><div><h3>Trajets du jour</h3><p>Répartition par statut</p></div></div>
                <div class="cv">
                    <canvas id="gStatut"></canvas>
                    <div class="centre-donut"><strong id="totalStatut">0</strong><span>trajets</span></div>
                </div>
            </div>
            <div class="carte bloc anim">
                <div class="bloc-tete"><div><h3>Activité de la semaine</h3><p>Trajets sur les 7 derniers jours</p></div></div>
                <div class="cv"><canvas id="gSemaine"></canvas></div>
            </div>
            <div class="carte bloc anim">
                <div class="bloc-tete"><div><h3>Élèves par itinéraire</h3><p>Remplissage de chaque ligne</p></div></div>
                <div class="cv"><canvas id="gItineraires"></canvas></div>
            </div>
            <div class="carte bloc anim">
                <div class="bloc-tete"><div><h3>État des véhicules</h3><p>Disponibilité de la flotte</p></div></div>
                <div class="cv"><canvas id="gVehicules"></canvas></div>
            </div>
            <div class="carte bloc anim">
                <div class="bloc-tete"><div><h3>Élèves par classe</h3><p>Effectifs transportés</p></div></div>
                <div class="cv"><canvas id="gClasses"></canvas></div>
            </div>
        </section>

        <section class="carte bloc anim">
            <div class="bloc-tete"><div><h3>Trajets du jour</h3><p>Liste complète avec chauffeur et véhicule</p></div><a class="lien-tout" href="gestion_trajets.php">Gérer les trajets →</a></div>
            <div id="zoneTrajets"></div>
        </section>
        <section class="carte bloc anim">
            <div class="bloc-tete"><div><h3>Messages du site</h3><p>Les 5 plus récents (en gras : non lus)</p></div><a class="lien-tout" href="admin_messages.php">Tout voir →</a></div>
            <div id="zoneMessages"></div>
        </section>
        <section class="carte bloc anim">
            <div class="bloc-tete"><div><h3>Derniers incidents</h3><p>Les 5 plus récents</p></div></div>
            <div id="zoneIncidents"></div>
        </section>

<script src="chart.umd.min.js"></script>
<script>
// Données initiales lues dans la base par PHP
const D = <?= json_encode($D, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
const INTERVALLE = 5000; // rafraîchissement automatique toutes les 5 secondes
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const somme = tab => tab.reduce((a, b) => a + b, 0);

// ----- Couleurs : elles suivent la couleur du site choisie en bas à gauche (theme.js) -----
const T = window.Theme;
const VERT = '#10b981', ORANGE = '#f59e0b', ROUGE = '#ef4444', GRIS = '#cbd5e1';
Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
Chart.defaults.color = '#64748b';
Chart.defaults.animation.duration = 800;
const cotes = { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2f7' } } };
const legende = { position: 'bottom', labels: { usePointStyle: true, padding: 12, boxWidth: 8 } };

// ----- Création des 5 graphiques -----
const gStatut = new Chart(document.getElementById('gStatut'), {
    type: 'doughnut',
    data: { labels: ['Prévu', 'En cours', 'Terminé', 'Annulé'], datasets: [{ data: D.statuts, borderWidth: 3, borderColor: '#fff', hoverOffset: 8 }] },
    options: { maintainAspectRatio: false, cutout: '72%', plugins: { legend: legende } }
});
const gSemaine = new Chart(document.getElementById('gSemaine'), {
    type: 'line',
    data: { labels: D.semaine.labels, datasets: [{ label: 'Trajets', data: D.semaine.data, fill: true, tension: .4, borderWidth: 3, pointRadius: 4, pointBorderColor: '#fff', pointBorderWidth: 2 }] },
    options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: cotes }
});
const gItineraires = new Chart(document.getElementById('gItineraires'), {
    type: 'bar',
    data: { labels: D.itineraires.labels, datasets: [{ label: 'Élèves', data: D.itineraires.data, borderRadius: 8, maxBarThickness: 18 }] },
    options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } },
               scales: { x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2f7' } }, y: { grid: { display: false } } } }
});
const gVehicules = new Chart(document.getElementById('gVehicules'), {
    type: 'doughnut',
    data: { labels: ['Disponible', 'En service', 'En maintenance', 'Hors service'], datasets: [{ data: D.vehicules, borderWidth: 3, borderColor: '#fff', hoverOffset: 8 }] },
    options: { maintainAspectRatio: false, cutout: '55%', plugins: { legend: legende } }
});
const gClasses = new Chart(document.getElementById('gClasses'), {
    type: 'bar',
    data: { labels: D.classes.labels, datasets: [{ label: 'Élèves', data: D.classes.data, borderRadius: 8, maxBarThickness: 36 }] },
    options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: cotes }
});

function colorerGraphiques() {
    const p = T.couleur('--primaire'), a = T.couleur('--accent');
    gStatut.data.datasets[0].backgroundColor = [p, VERT, GRIS, ROUGE];
    const s = gSemaine.data.datasets[0];
    s.borderColor = p; s.backgroundColor = T.rgba('--primaire', .12); s.pointBackgroundColor = a;
    gItineraires.data.datasets[0].backgroundColor = p;
    gVehicules.data.datasets[0].backgroundColor = [VERT, p, ORANGE, ROUGE];
    gClasses.data.datasets[0].backgroundColor = a;
    [gStatut, gSemaine, gItineraires, gVehicules, gClasses].forEach(g => g.update());
}
colorerGraphiques();
document.addEventListener('changement-theme', colorerGraphiques);

// ----- Compteurs animés -----
function animer(el, vers) {
    const de = parseInt(el.textContent, 10) || 0;
    if (de === vers) return;
    const debut = performance.now(), duree = 900;
    (function pas(t) {
        const p = Math.min((t - debut) / duree, 1);
        el.textContent = Math.round(de + (vers - de) * (1 - Math.pow(1 - p, 3)));
        if (p < 1) requestAnimationFrame(pas);
    })(performance.now());
}

// ----- Tableaux -----
function tableTrajets(l) {
    if (!l.length) return '<p class="vide-ligne">Aucun trajet prévu aujourd\'hui.</p>';
    return '<div class="tableau"><table><thead><tr><th>Itinéraire</th><th>Véhicule</th><th>Chauffeur</th><th>Départ</th><th>Statut</th></tr></thead><tbody>' +
        l.map(t => `<tr><td><b>${esc(t.itineraire)}</b></td><td><span class="plaque">${esc(t.vehicule)}</span></td><td>${esc(t.chauffeur)}</td><td class="heure">${esc(t.heure)}</td>` +
            `<td><span class="badge ${esc(t.statut)}">${esc(t.label)}</span></td></tr>`).join('') + '</tbody></table></div>';
}
function tableIncidents(l) {
    if (!l.length) return '<p class="vide-ligne">Aucun incident enregistré.</p>';
    return '<div class="tableau"><table class="incident"><thead><tr><th>Date</th><th>Itinéraire</th><th>Type</th><th>Description</th></tr></thead><tbody>' +
        l.map(i => `<tr><td class="heure">${esc(i.date)}</td><td>${esc(i.itineraire)}</td><td>${esc(i.type)}</td><td>${esc(i.description)}</td></tr>`).join('') + '</tbody></table></div>';
}
function tableMessages(l) {
    if (!l.length) return '<p class="vide-ligne">Aucun message reçu.</p>';
    return '<div class="tableau"><table><thead><tr><th>Date</th><th>Expéditeur</th><th>Sujet</th><th>Message</th></tr></thead><tbody>' +
        l.map(m => `<tr class="${m.lu ? '' : 'msg-nouveau'}"><td class="heure">${esc(m.date)}</td><td>${esc(m.nom)}<span class="sous">${esc(m.email)}</span></td>` +
            `<td><a href="admin_messages.php?voir=${m.id}">${esc(m.sujet)}</a></td><td style="font-weight:400">${esc(m.extrait)}</td></tr>`).join('') + '</tbody></table></div>';
}

// ----- Met toute la page à jour avec les données reçues -----
function appliquer(d) {
    document.querySelectorAll('[data-cle]').forEach(el => animer(el, d.stats[el.dataset.cle]));
    gStatut.data.datasets[0].data = d.statuts;
    animer(document.getElementById('totalStatut'), somme(d.statuts));
    gSemaine.data.labels = d.semaine.labels;
    gSemaine.data.datasets[0].data = d.semaine.data;
    gItineraires.data.labels = d.itineraires.labels;
    gItineraires.data.datasets[0].data = d.itineraires.data;
    gVehicules.data.datasets[0].data = d.vehicules;
    gClasses.data.labels = d.classes.labels;
    gClasses.data.datasets[0].data = d.classes.data;
    [gStatut, gSemaine, gItineraires, gVehicules, gClasses].forEach(g => g.update());
    document.getElementById('zoneTrajets').innerHTML = tableTrajets(d.trajets);
    document.getElementById('zoneIncidents').innerHTML = tableIncidents(d.incidents);
    document.getElementById('zoneMessages').innerHTML = tableMessages(d.messages);
    document.getElementById('heure').textContent = d.heure;
}

// ----- Rafraîchissement automatique depuis la base -----
async function rafraichir() {
    if (document.hidden) return;
    try {
        const rep = await fetch('admin_dash.php?json=1', { cache: 'no-store', credentials: 'same-origin' });
        if (rep.status === 401) { window.location = 'login.php'; return; }
        if (!rep.ok) throw new Error('HTTP ' + rep.status);
        appliquer(await rep.json());
        document.getElementById('point').classList.remove('erreur');
        document.getElementById('etat').textContent = 'En direct';
    } catch (e) {
        document.getElementById('point').classList.add('erreur');
        document.getElementById('etat').textContent = 'Connexion perdue';
    }
}
appliquer(D);
setInterval(rafraichir, INTERVALLE);
document.addEventListener('visibilitychange', () => { if (!document.hidden) rafraichir(); });
</script>
<?php bas_page();
