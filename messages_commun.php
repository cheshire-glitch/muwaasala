<?php
// messages_commun.php — Fonctions de la messagerie (utilisées par messages_chauffeur.php et messages_parent.php)
//
// RÈGLE : le parent écrit TOUJOURS au chauffeur ACTUEL de son enfant.
//   • Si le chauffeur change, la conversation continue avec le nouveau chauffeur : rien ne s'efface.
//   • Le nouveau chauffeur voit « Vous êtes le nouveau chauffeur de … » et les messages précédents.
//   • L'ancien chauffeur peut seulement relire ses anciens messages.
// Une ligne de la table messages garde le chauffeur qui a écrit / reçu (chauffeur_id).

function repondre_json(array $donnees, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
    exit;
}

function liste_prenoms(array $prenoms): string {
    $prenoms = array_values(array_unique($prenoms));
    sort($prenoms);
    return count($prenoms) > 1 ? implode(', ', array_slice($prenoms, 0, -1)) . ' et ' . end($prenoms) : ($prenoms[0] ?? '');
}

function nom_chauffeur(PDO $pdo, int $id): string {
    static $cache = [];
    if (!isset($cache[$id])) {
        $st = $pdo->prepare('SELECT u.prenom, u.nom FROM chauffeurs c JOIN utilisateurs u ON u.id = c.utilisateur_id WHERE c.id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        $cache[$id] = $r ? trim($r['prenom'] . ' ' . $r['nom']) : 'Chauffeur';
    }
    return $cache[$id];
}

/**
 * Le chauffeur ACTUEL d'un itinéraire :
 * celui du trajet d'aujourd'hui, sinon du prochain trajet, sinon le chauffeur titulaire de l'itinéraire, sinon le dernier trajet.
 */
function chauffeur_actuel(PDO $pdo, int $itin): ?int {
    static $cache = [];
    if (array_key_exists($itin, $cache)) { return $cache[$itin]; }
    $aujourdhui = date('Y-m-d');
    $requetes = [
        ["SELECT chauffeur_id FROM trajets WHERE itineraire_id = ? AND date_trajet = ? AND statut <> 'annule'
          ORDER BY CASE statut WHEN 'en_cours' THEN 0 WHEN 'prevu' THEN 1 ELSE 2 END, heure_debut LIMIT 1", [$itin, $aujourdhui]],
        ["SELECT chauffeur_id FROM trajets WHERE itineraire_id = ? AND date_trajet > ? AND statut <> 'annule' ORDER BY date_trajet, heure_debut LIMIT 1", [$itin, $aujourdhui]],
        ["SELECT chauffeur_id FROM itineraires WHERE id = ? AND chauffeur_id IS NOT NULL", [$itin]],
        ["SELECT chauffeur_id FROM trajets WHERE itineraire_id = ? AND statut <> 'annule' ORDER BY date_trajet DESC, heure_debut DESC LIMIT 1", [$itin]],
    ];
    foreach ($requetes as [$sql, $params]) {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $id = $st->fetchColumn();
        if ($id) { return $cache[$itin] = (int) $id; }
    }
    return $cache[$itin] = null;
}

// Les enfants (actifs) d'un parent avec leur itinéraire : [[itin, prenom], …]
function enfants_parent(PDO $pdo, int $parent): array {
    $st = $pdo->prepare('SELECT a.itineraire_id AS itin, e.prenom FROM parent_eleve pe
                         JOIN eleves e ON e.id = pe.eleve_id AND e.actif = 1
                         JOIN affectations_eleves a ON a.eleve_id = e.id
                         WHERE pe.parent_id = ?');
    $st->execute([$parent]);
    return $st->fetchAll();
}

// Tous les chauffeurs qui ont conduit (ou conduisent) ces itinéraires : la « famille » de la conversation
function chauffeurs_des_itineraires(PDO $pdo, array $itins, int $actuel): array {
    $ids = [$actuel];
    if ($itins) {
        $marques = implode(',', array_fill(0, count($itins), '?'));
        $st = $pdo->prepare("SELECT DISTINCT chauffeur_id FROM trajets WHERE itineraire_id IN ($marques)
                             UNION SELECT chauffeur_id FROM itineraires WHERE id IN ($marques) AND chauffeur_id IS NOT NULL");
        $st->execute(array_merge($itins, $itins));
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $c) { $ids[] = (int) $c; }
    }
    return array_values(array_unique($ids));
}

/**
 * Les contacts de « moi » : [id => [nom, sous_titre, peut_ecrire, famille (chauffeurs de la conversation), enfants, nouveau, precedents]]
 *  - Parent    : le chauffeur actuel de chaque enfant → « Chauffeur de mon enfant Ali »
 *  - Chauffeur : les parents des élèves des itinéraires dont il est le chauffeur actuel → « Parent de Hibo et Ilyas »
 */
function contacts(PDO $pdo, string $moiRole, int $moiId): array {
    static $cache = [];
    $cle = $moiRole . $moiId;
    if (isset($cache[$cle])) { return $cache[$cle]; }
    $liste = [];

    if ($moiRole === 'parent') {
        $parChauffeur = [];
        foreach (enfants_parent($pdo, $moiId) as $r) {
            $c = chauffeur_actuel($pdo, (int) $r['itin']);
            if (!$c) { continue; }
            $parChauffeur[$c]['itins'][] = (int) $r['itin'];
            $parChauffeur[$c]['enfants'][] = $r['prenom'];
        }
        foreach ($parChauffeur as $c => $x) {
            $liste[$c] = ['nom' => nom_chauffeur($pdo, $c), 'enfants' => $x['enfants'], 'peut_ecrire' => true,
                          'famille' => chauffeurs_des_itineraires($pdo, array_unique($x['itins']), $c)];
        }
        // Anciens chauffeurs qui ne sont plus dans aucune conversation actuelle : historique en lecture seule
        $dejaLa = array_merge([], ...array_column($liste, 'famille'));
        $st = $pdo->prepare('SELECT DISTINCT chauffeur_id FROM messages WHERE parent_id = ?');
        $st->execute([$moiId]);
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $c) {
            $c = (int) $c;
            if (!in_array($c, $dejaLa, true)) { $liste[$c] = ['nom' => nom_chauffeur($pdo, $c), 'enfants' => [], 'peut_ecrire' => false, 'famille' => [$c]]; }
        }
    } else {
        // Les itinéraires dont je suis le chauffeur actuel
        $st = $pdo->prepare('SELECT DISTINCT itineraire_id FROM trajets WHERE chauffeur_id = ? UNION SELECT id FROM itineraires WHERE chauffeur_id = ?');
        $st->execute([$moiId, $moiId]);
        $mesItins = array_values(array_filter(array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN)), fn($i) => chauffeur_actuel($pdo, $i) === $moiId));
        if ($mesItins) {
            $marques = implode(',', array_fill(0, count($mesItins), '?'));
            $st = $pdo->prepare("SELECT DISTINCT pa.id AS avec, u.prenom, u.nom, e.prenom AS enfant, a.itineraire_id AS itin
                FROM affectations_eleves a
                JOIN eleves e        ON e.id = a.eleve_id AND e.actif = 1
                JOIN parent_eleve pe ON pe.eleve_id = e.id
                JOIN parents pa      ON pa.id = pe.parent_id
                JOIN utilisateurs u  ON u.id = pa.utilisateur_id
                WHERE a.itineraire_id IN ($marques)");
            $st->execute($mesItins);
            $itinsParParent = [];
            foreach ($st->fetchAll() as $r) {
                $p = (int) $r['avec'];
                $liste[$p]['nom'] = trim($r['prenom'] . ' ' . $r['nom']);
                $liste[$p]['enfants'][] = $r['enfant'];
                $liste[$p]['peut_ecrire'] = true;
                $itinsParParent[$p][] = (int) $r['itin'];
            }
            foreach ($itinsParParent as $p => $itins) { $liste[$p]['famille'] = chauffeurs_des_itineraires($pdo, array_unique($itins), $moiId); }
        }
        // Parents avec qui j'ai parlé mais dont je ne suis plus le chauffeur : lecture seule
        $st = $pdo->prepare("SELECT DISTINCT m.parent_id AS avec, u.prenom, u.nom FROM messages m
                             JOIN parents pa ON pa.id = m.parent_id JOIN utilisateurs u ON u.id = pa.utilisateur_id WHERE m.chauffeur_id = ?");
        $st->execute([$moiId]);
        foreach ($st->fetchAll() as $r) {
            $p = (int) $r['avec'];
            if (isset($liste[$p])) { continue; }
            $liste[$p] = ['nom' => trim($r['prenom'] . ' ' . $r['nom']), 'enfants' => [], 'peut_ecrire' => false, 'famille' => [$moiId]];
        }
    }

    // Le chauffeur a-t-il changé ? (des messages existent avec un autre chauffeur de la même conversation)
    foreach ($liste as $id => &$c) {
        [$parent, $actuel] = $moiRole === 'parent' ? [$moiId, $id] : [$id, $moiId];
        $autres = array_values(array_diff($c['famille'], [$actuel]));
        $c['precedents'] = [];
        if ($c['peut_ecrire'] && $autres) {
            $marques = implode(',', array_fill(0, count($autres), '?'));
            $st = $pdo->prepare("SELECT DISTINCT chauffeur_id FROM messages WHERE parent_id = ? AND chauffeur_id IN ($marques)");
            $st->execute(array_merge([$parent], $autres));
            $c['precedents'] = array_map(fn($x) => nom_chauffeur($pdo, (int) $x), $st->fetchAll(PDO::FETCH_COLUMN));
        }
        $c['nouveau'] = (bool) $c['precedents'];
        $enfants = liste_prenoms($c['enfants'] ?? []);
        $n = count(array_unique($c['enfants'] ?? []));
        if ($moiRole === 'parent') {
            $c['sous_titre'] = !$c['peut_ecrire'] ? 'Ancien chauffeur' : (($c['nouveau'] ? 'Nouveau chauffeur' : 'Chauffeur') . ($n > 1 ? ' de mes enfants ' : ' de mon enfant ') . $enfants);
        } else {
            $c['sous_titre'] = $enfants ? 'Parent de ' . $enfants : 'Parent';
        }
    }
    unset($c);
    return $cache[$cle] = $liste;
}

// La condition SQL qui sélectionne les messages d'une conversation
function filtre_conversation(string $moiRole, int $moiId, int $avec, array $contact): array {
    $parent = $moiRole === 'parent' ? $moiId : $avec;
    $famille = $contact['famille'];
    return ['parent_id = ? AND chauffeur_id IN (' . implode(',', array_fill(0, count($famille), '?')) . ')', array_merge([$parent], $famille)];
}

// Nombre de messages non lus reçus, par contact : [id => nombre]
function messages_non_lus(PDO $pdo, string $moiRole, int $moiId): array {
    $autre = $moiRole === 'chauffeur' ? 'parent' : 'chauffeur';
    $res = [];
    foreach (contacts($pdo, $moiRole, $moiId) as $id => $c) {
        [$where, $params] = filtre_conversation($moiRole, $moiId, $id, $c);
        $st = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE $where AND auteur = ? AND lu = 0");
        $st->execute(array_merge($params, [$autre]));
        $n = (int) $st->fetchColumn();
        if ($n) { $res[$id] = $n; }
    }
    return $res;
}

// Le dernier message non lu reçu (pour la notification : de qui, et quoi)
function dernier_non_lu(PDO $pdo, string $moiRole, int $moiId): ?array {
    $autre = $moiRole === 'chauffeur' ? 'parent' : 'chauffeur';
    $meilleur = null;
    foreach (contacts($pdo, $moiRole, $moiId) as $id => $c) {
        [$where, $params] = filtre_conversation($moiRole, $moiId, $id, $c);
        $st = $pdo->prepare("SELECT id, texte, date_envoi FROM messages WHERE $where AND auteur = ? AND lu = 0 ORDER BY date_envoi DESC, id DESC LIMIT 1");
        $st->execute(array_merge($params, [$autre]));
        $m = $st->fetch();
        if ($m && (!$meilleur || $m['date_envoi'] > $meilleur['date'])) {
            $meilleur = ['id' => (int) $m['id'], 'avec' => $id, 'nom' => $c['nom'], 'sous_titre' => $c['sous_titre'], 'texte' => $m['texte'], 'date' => $m['date_envoi']];
        }
    }
    if ($meilleur) { unset($meilleur['date']); }
    return $meilleur;
}

function format_message(PDO $pdo, array $m, string $moiRole, ?int $actuel): array {
    $ancien = $actuel !== null && (int) $m['chauffeur_id'] !== $actuel;   // message échangé avec un ancien chauffeur
    return [
        'id'        => (int) $m['id'],
        'moi'       => $m['auteur'] === $moiRole && !($moiRole === 'chauffeur' && $ancien),
        'auteur'    => $m['auteur'],
        'chauffeur' => nom_chauffeur($pdo, (int) $m['chauffeur_id']),
        'ancien'    => $ancien,
        'texte'     => $m['texte'],
        'date'      => substr($m['date_envoi'], 0, 10),
        'heure'     => date('H:i', strtotime($m['date_envoi'])),
        'lu'        => (bool) $m['lu'],
    ];
}

// Le chauffeur de la conversation (celui à qui le parent écrit maintenant)
function chauffeur_de_conversation(string $moiRole, int $moiId, int $avec): int {
    return $moiRole === 'chauffeur' ? $moiId : $avec;
}

// La boîte de réception : une ligne par contact, avec le dernier message (comme les SMS)
function boite_reception(PDO $pdo, string $moiRole, int $moiId): array {
    $nonlus = messages_non_lus($pdo, $moiRole, $moiId);
    $res = [];
    foreach (contacts($pdo, $moiRole, $moiId) as $id => $c) {
        [$where, $params] = filtre_conversation($moiRole, $moiId, $id, $c);
        $st = $pdo->prepare("SELECT id, chauffeur_id, auteur, texte, date_envoi, lu FROM messages WHERE $where ORDER BY date_envoi DESC, id DESC LIMIT 1");
        $st->execute($params);
        $m = $st->fetch();
        $res[] = ['avec' => $id, 'nom' => $c['nom'], 'sous_titre' => $c['sous_titre'], 'nouveau' => $c['nouveau'],
                  'dernier' => $m ? format_message($pdo, $m, $moiRole, $c['peut_ecrire'] ? chauffeur_de_conversation($moiRole, $moiId, $id) : null) : null,
                  'nonlus' => $nonlus[$id] ?? 0, 'tri' => $m ? $m['date_envoi'] : ''];
    }
    usort($res, fn($a, $b) => [$b['tri'], $a['nom']] <=> [$a['tri'], $b['nom']]);
    return array_map(function ($r) { unset($r['tri']); return $r; }, $res);
}

// La conversation complète (300 derniers messages) ; les messages reçus passent en « lu »
function conversation(PDO $pdo, string $moiRole, int $moiId, int $avec, array $c): array {
    $autre = $moiRole === 'chauffeur' ? 'parent' : 'chauffeur';
    [$where, $params] = filtre_conversation($moiRole, $moiId, $avec, $c);
    $st = $pdo->prepare("SELECT id, chauffeur_id, auteur, texte, date_envoi, lu FROM messages WHERE $where ORDER BY date_envoi DESC, id DESC LIMIT 300");
    $st->execute($params);
    $liste = array_reverse($st->fetchAll());
    $pdo->prepare("UPDATE messages SET lu = 1 WHERE $where AND auteur = ? AND lu = 0")->execute(array_merge($params, [$autre]));
    $actuel = $c['peut_ecrire'] ? chauffeur_de_conversation($moiRole, $moiId, $avec) : null;
    return array_map(fn($m) => format_message($pdo, $m, $moiRole, $actuel), $liste);
}

// Retrouve le contact : l'id demandé, ou le chauffeur actuel si l'id est celui d'un ancien chauffeur de la conversation
function trouver_contact(PDO $pdo, string $moiRole, int $moiId, int $avec): ?array {
    $liste = contacts($pdo, $moiRole, $moiId);
    if (isset($liste[$avec])) { return [$avec, $liste[$avec]]; }
    if ($moiRole === 'parent') {
        foreach ($liste as $id => $c) { if ($c['peut_ecrire'] && in_array($avec, $c['famille'], true)) { return [$id, $c]; } }
    }
    return null;
}

// Traite la requête
//   GET            → non lus + dernier message non lu (pour la notification)
//   GET ?liste=1   → boîte de réception
//   GET ?avec=ID   → conversation (+ le nom en haut, « nouveau chauffeur »)
//   POST avec, texte → envoie un message (au chauffeur ACTUEL pour un parent)
function traiter_messagerie(PDO $pdo, string $moiRole, int $moiId): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { repondre_json(['ok' => false, 'message' => 'Session expirée, recharge la page.'], 403); }
        $trouve = trouver_contact($pdo, $moiRole, $moiId, (int) ($_POST['avec'] ?? 0));
        if (!$trouve || !$trouve[1]['peut_ecrire']) {
            repondre_json(['ok' => false, 'message' => $moiRole === 'chauffeur' ? "Tu n'es plus le chauffeur de cet élève : tu peux seulement relire les messages." : 'Conversation non autorisée.'], 403);
        }
        [$avec] = $trouve;
        $texte = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['texte'] ?? '')));
        if ($texte === '') { repondre_json(['ok' => false, 'message' => 'Message vide.'], 422); }
        [$chauffeur, $parent] = $moiRole === 'chauffeur' ? [$moiId, $avec] : [$avec, $moiId];
        $pdo->prepare('INSERT INTO messages (chauffeur_id, parent_id, trajet_id, auteur, texte, date_envoi, lu) VALUES (?, ?, ?, ?, ?, ?, 0)')
            ->execute([$chauffeur, $parent, ((int) ($_POST['trajet_id'] ?? 0)) ?: null, $moiRole, mb_substr($texte, 0, 500), date('Y-m-d H:i:s')]);
        repondre_json(['ok' => true]);
    }
    if (isset($_GET['avec'])) {
        $trouve = trouver_contact($pdo, $moiRole, $moiId, (int) $_GET['avec']);
        if (!$trouve) { repondre_json(['ok' => false, 'message' => 'Conversation non autorisée.'], 403); }
        [$avec, $c] = $trouve;
        $messages = conversation($pdo, $moiRole, $moiId, $avec, $c);
        repondre_json(['ok' => true,
            'contact' => ['avec' => $avec, 'nom' => $c['nom'], 'sous_titre' => $c['sous_titre'], 'peut_ecrire' => $c['peut_ecrire'],
                          'nouveau' => $c['nouveau'], 'precedents' => $c['precedents'], 'enfants' => liste_prenoms($c['enfants'] ?? [])],
            'messages' => $messages, 'nonlus' => messages_non_lus($pdo, $moiRole, $moiId)]);
    }
    if (isset($_GET['liste'])) {
        repondre_json(['ok' => true, 'conversations' => boite_reception($pdo, $moiRole, $moiId), 'nonlus' => messages_non_lus($pdo, $moiRole, $moiId)]);
    }
    repondre_json(['ok' => true, 'nonlus' => messages_non_lus($pdo, $moiRole, $moiId), 'dernier' => dernier_non_lu($pdo, $moiRole, $moiId)]);
}
