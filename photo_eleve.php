<?php
// photo_eleve.php — Envoi, remplacement et suppression de la photo d'un élève
// Les photos sont rangées dans le dossier uploads/eleves/ (créé automatiquement).
const DOSSIER_PHOTOS = 'uploads/eleves/';
const TAILLE_MAX_PHOTO = 2 * 1024 * 1024;   // 2 Mo

/**
 * Vérifie la photo envoyée dans le formulaire (champ « photo »).
 * Renvoie [chemin temporaire, extension] si une photo valide a été envoyée,
 * null si aucune photo n'a été choisie, ou un texte d'erreur.
 */
function verifier_photo_envoyee() {
    $f = $_FILES['photo'] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) { return null; }
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > TAILLE_MAX_PHOTO) {
        return 'La photo est trop lourde (2 Mo maximum).';
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        return "La photo n'a pas pu être envoyée, réessaie.";
    }
    // On vérifie le vrai contenu du fichier, pas seulement son nom
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !isset($types[$info[2]])) {
        return 'La photo doit être une image JPG, PNG ou WEBP.';
    }
    return [$f['tmp_name'], $types[$info[2]]];
}

// Range la photo dans le dossier et renvoie son chemin (ou false en cas d'échec)
function ranger_photo(array $photo, int $idEleve) {
    if (!is_dir(DOSSIER_PHOTOS) && !mkdir(DOSSIER_PHOTOS, 0755, true)) { return false; }
    $chemin = DOSSIER_PHOTOS . 'eleve_' . $idEleve . '_' . bin2hex(random_bytes(4)) . '.' . $photo[1];
    return move_uploaded_file($photo[0], $chemin) ? $chemin : false;
}

// Supprime le fichier d'une ancienne photo (seulement s'il est bien dans le dossier des photos)
function supprimer_fichier_photo(?string $chemin): void {
    if ($chemin && strpos($chemin, DOSSIER_PHOTOS) === 0 && strpos($chemin, '..') === false && is_file($chemin)) {
        @unlink($chemin);
    }
}
