<?php
// traiter_contact.php — Actions de l'administrateur sur les messages du formulaire Contact (lu, non lu, supprimer)
require_once 'commun.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: gestion_contacts.php'); exit; }

$vers_liste = function () {
    parse_str((string) ($_POST['retour'] ?? ''), $r);
    $r = array_intersect_key($r, array_flip(['q', 'filtre', 'page']));
    header('Location: gestion_contacts.php' . ($r ? '?' . http_build_query($r) : ''));
    exit;
};
if (!verifier_csrf()) { flash('err', 'Session expirée, recharge la page.'); $vers_liste(); }

$action = (string) ($_POST['action'] ?? '');
$id     = (int) ($_POST['id'] ?? 0);

switch ($action) {
    case 'lu':       $pdo->prepare('UPDATE messages_contact SET lu = 1 WHERE id = ?')->execute([$id]); break;
    case 'non_lu':   $pdo->prepare('UPDATE messages_contact SET lu = 0 WHERE id = ?')->execute([$id]); break;
    case 'tout_lu':  $pdo->exec('UPDATE messages_contact SET lu = 1 WHERE lu = 0'); flash('ok', 'Tous les messages sont marqués comme lus.'); break;
    case 'supprimer':
        $pdo->prepare('DELETE FROM messages_contact WHERE id = ?')->execute([$id]);
        flash('ok', 'Message supprimé.');
        break;
    default: flash('err', 'Action inconnue.');
}
$vers_liste();
