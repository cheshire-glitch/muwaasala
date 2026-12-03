<?php
// appel_trajet.php — Enregistre les actions du chauffeur sur un trajet :
// démarrer, case ✓ (monté), case ✓ (descendu), tous montés / tous descendus, terminer.
// ALLER : l'élève monte à son arrêt et descend à l'école. RETOUR : il monte à l'école et descend à son arrêt.
// Un élève non coché n'est simplement pas monté (pas de statut « absent »).
// La page affichée est chauffeur_dash.php : ce fichier ne fait que traiter les clics.
// Table presences : une ligne par événement (trajet_id, eleve_id, arret_id, statut, date_heure).
require_once 'espace_chauffeur.php';

$id = (int) ($_GET['id'] ?? $_POST['trajet_id'] ?? 0);
$retour = 'chauffeur_dash.php?trajet=' . $id;

// Ouvert directement dans le navigateur : on affiche le tableau de bord sur ce trajet
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $retour);
    exit;
}

$trajet = charger_trajet($pdo, $id, (int) $moi['id']);
if (!$trajet) {
    flash('err', "Ce trajet n'existe pas ou ne t'est pas confié.");
    header('Location: chauffeur_dash.php');
    exit;
}

$action  = $_POST['action'] ?? '';
$idEleve = (int) ($_POST['eleve_id'] ?? 0);
$ancre   = preg_replace('/[^a-z0-9\-]/', '', $_POST['ancre'] ?? '');
$eleves  = eleves_du_trajet($pdo, $trajet);
$maintenant = date('Y-m-d H:i:s');

// Enregistre un événement (monte ou descendu) à un arrêt, avec l'heure
$pointer = function (int $eleve, string $statut, int $arret) use ($pdo, $trajet, $maintenant) {
    $pdo->prepare('INSERT INTO presences (trajet_id, eleve_id, arret_id, statut, date_heure) VALUES (?, ?, ?, ?, ?)')
        ->execute([$trajet['id'], $eleve, $arret, $statut, $maintenant]);
};
// Démarre le trajet (le bus passe « en service »)
$demarrer = function () use ($pdo, &$trajet) {
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE trajets SET statut = 'en_cours' WHERE id = ?")->execute([$trajet['id']]);
    $pdo->prepare("UPDATE vehicules SET etat = 'en_service' WHERE id = ? AND etat = 'disponible'")->execute([$trajet['vehicule_id']]);
    $pdo->commit();
    $trajet['statut'] = 'en_cours';
};

try {
    if (!verifier_csrf()) {
        flash('err', 'Session expirée, recharge la page.');
    } elseif (in_array($trajet['statut'], ['termine', 'annule'], true)) {
        flash('err', 'Ce trajet est ' . ($trajet['statut'] === 'termine' ? 'terminé' : 'annulé') . ' : il ne peut plus être modifié.');
    } elseif ($trajet['statut'] === 'prevu' && $trajet['date_trajet'] !== date('Y-m-d')) {
        flash('err', 'Tu pourras commencer ce trajet le jour prévu.');
    } elseif ($action === 'demarrer') {
        if ($trajet['statut'] === 'prevu') { $demarrer(); }
        flash('ok', 'Trajet démarré. Bonne route ! Ta position est partagée avec les parents.');
    } elseif ($action === 'terminer') {
        // Plus aucun élève ne doit être dans le bus
        $restants = array_filter($eleves, fn($e) => $e['statut'] === 'monte');
        if ($trajet['statut'] !== 'en_cours') {
            flash('err', "Le trajet n'a pas encore commencé.");
        } elseif ($restants) {
            $noms = array_map(fn($e) => $e['prenom'] . ' ' . $e['nom'], $restants);
            flash('err', 'Impossible de terminer : encore dans le bus : ' . implode(', ', array_slice($noms, 0, 3)) . (count($noms) > 3 ? ' et ' . (count($noms) - 3) . ' autre(s)' : '') . '. Coche leur descente.');
        } else {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE trajets SET statut = 'termine' WHERE id = ?")->execute([$id]);
            $pdo->prepare("UPDATE vehicules SET etat = 'disponible' WHERE id = ? AND etat = 'en_service'
                           AND NOT EXISTS (SELECT 1 FROM trajets WHERE vehicule_id = ? AND statut = 'en_cours')")
                ->execute([$trajet['vehicule_id'], $trajet['vehicule_id']]);
            $pdo->commit();
            flash('ok', 'Trajet terminé : tous les élèves sont descendus. Le partage de ta position est arrêté. Merci !');
            $ancre = '';
            $retour = 'chauffeur_dash.php';   // affiche le trajet suivant de la journée
        }
    } elseif ($action === 'tous_descendus') {
        // Tous les élèves encore dans le bus qui descendent à cet arrêt
        $arret = (int) ($_POST['arret_id'] ?? 0);
        $n = 0;
        foreach ($eleves as $e) {
            if ($e['descend_ici'] === $arret && $e['statut'] === 'monte') {
                $pointer((int) $e['id'], 'descendu', $arret);
                $n++;
            }
        }
        flash('ok', $n ? "$n élève" . ($n > 1 ? 's descendus' : ' descendu') . '.' : 'Aucun élève à faire descendre ici.');
    } elseif ($action === 'tous_montes') {
        // Retour : tous les élèves pas encore montés montent à l'école
        if ($trajet['statut'] === 'prevu') { $demarrer(); }
        $arret = (int) ($_POST['arret_id'] ?? 0);
        $n = 0;
        foreach ($eleves as $e) {
            if ($e['monte_ici'] === $arret && !$e['statut']) {
                $pointer((int) $e['id'], 'monte', $arret);
                $n++;
            }
        }
        flash('ok', $n ? "✓ $n élève" . ($n > 1 ? 's montés' : ' monté') . '.' : 'Tous les élèves sont déjà montés.');
    } elseif (!isset($eleves[$idEleve])) {
        flash('err', "Cet élève n'est pas sur ce trajet.");
    } else {
        $e   = $eleves[$idEleve];
        $nom = $e['prenom'] . ' ' . $e['nom'];
        // Cocher un élève démarre le trajet automatiquement s'il n'est pas encore démarré
        if ($trajet['statut'] === 'prevu') { $demarrer(); }

        if ($action === 'coche_monte') {
            if ($e['statut'] === 'descendu') {
                flash('err', "$nom est déjà descendu.");
            } elseif ($e['statut'] === 'monte') {
                // Case déjà cochée : on la décoche (efface le pointage de ce trajet)
                $pdo->prepare('DELETE FROM presences WHERE trajet_id = ? AND eleve_id = ?')->execute([$id, $idEleve]);
                flash('ok', "$nom : case décochée.");
            } else {
                $pointer($idEleve, 'monte', $e['monte_ici']);
                flash('ok', "✓ $nom est monté.");
            }
        } elseif ($action === 'descendu') {
            if ($e['statut'] === 'descendu') {
                // Case déjà cochée : on la décoche (l'élève redevient « dans le bus »)
                $pdo->prepare("DELETE FROM presences WHERE trajet_id = ? AND eleve_id = ? AND statut = 'descendu'")->execute([$id, $idEleve]);
                flash('ok', "$nom : descente décochée.");
            } elseif ($e['statut'] !== 'monte') {
                flash('err', "$nom n'est pas noté dans le bus.");
            } else {
                $pointer($idEleve, 'descendu', $e['descend_ici']);
                flash('ok', "$nom est descendu.");
            }
        }
    }
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log(basename(__FILE__) . ' : ' . $ex->getMessage());
        flash('err', "Une erreur est survenue : l'opération n'a pas été enregistrée.");
}
header('Location: ' . $retour . ($ancre ? '#' . $ancre : ''));
exit;
