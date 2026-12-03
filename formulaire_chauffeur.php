<?php
// formulaire_chauffeur.php — Formulaire commun à ajouter_chauffeur.php et modifier_chauffeur.php
// Variables attendues : $action ('ajouter' ou 'modifier'), $c (données du chauffeur), $csrf, $retour
$lienRetour = 'gestion_chauffeurs.php' . ($retour !== '' ? '?' . $retour : '');
$modif = $action === 'modifier';
?>
<form class="carte formulaire" method="post" action="enregistrer_chauffeur.php" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="retour" value="<?= h($retour) ?>">
    <input type="hidden" name="action" value="<?= h($action) ?>">
    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">

    <!-- 1. Identité et contact -->
    <div class="section-form">
        <div>
            <h3>Identité et contact</h3>
            <p class="aide">L'adresse e-mail sert d'identifiant de connexion à l'espace chauffeur. Elle doit être unique.</p>
        </div>
        <div class="grille-form">
            <div class="champ"><label for="fNom">Nom <span class="req">*</span></label>
                <input id="fNom" name="nom" required maxlength="100" value="<?= h($c['nom']) ?>" <?= $modif ? '' : 'autofocus' ?>></div>
            <div class="champ"><label for="fPrenom">Prénom <span class="req">*</span></label>
                <input id="fPrenom" name="prenom" required maxlength="100" value="<?= h($c['prenom']) ?>"></div>
            <div class="champ"><label for="fEmail">E-mail <span class="req">*</span></label>
                <input id="fEmail" name="email" type="email" required maxlength="150" placeholder="exemple@gmail.com" value="<?= h($c['email']) ?>"></div>
            <div class="champ"><label for="fTel">Téléphone <span class="req">*</span></label>
                <input id="fTel" name="telephone" type="tel" required maxlength="30" placeholder="+253 77 12 34 56" value="<?= h($c['telephone']) ?>"></div>
        </div>
    </div>

    <!-- 2. Permis de conduire -->
    <div class="section-form">
        <div>
            <h3>Permis de conduire</h3>
            <p class="aide">Un chauffeur dont le permis est expiré ne pourra pas être choisi pour un trajet.</p>
        </div>
        <div class="grille-form">
            <div class="champ"><label for="fPermis">Numéro de permis <span class="req">*</span></label>
                <input id="fPermis" name="numero_permis" required maxlength="50" value="<?= h($c['numero_permis']) ?>"></div>
            <div class="champ"><label for="fExp">Date d'expiration <span class="req">*</span></label>
                <input id="fExp" name="date_expiration_permis" type="date" required <?= $modif ? '' : 'min="' . date('Y-m-d') . '"' ?> value="<?= h($c['date_expiration_permis']) ?>"></div>
        </div>
    </div>

    <!-- 3. Disponibilité -->
    <div class="section-form">
        <div>
            <h3>Disponibilité</h3>
            <p class="aide">Indique si le chauffeur peut travailler en ce moment (maladie, congé…).</p>
        </div>
        <div class="grille-form">
            <div class="champ large">
                <label class="interrupteur" for="fDispo">
                    <input id="fDispo" name="disponible" type="checkbox" value="1" <?= (int) $c['disponible'] === 1 ? 'checked' : '' ?>>
                    <span class="piste"></span>
                    <span id="texteDispo"><?= (int) $c['disponible'] === 1 ? 'Disponible' : 'Indisponible' ?></span>
                </label>
            </div>
            <div class="champ large" id="zoneMotif"><label for="fMotif">Motif de l'indisponibilité</label>
                <select id="fMotif" name="motif">
                    <?php foreach (['Maladie', 'Congé', 'Formation', 'Autre'] as $m): ?>
                        <option <?= $c['motif_indisponibilite'] === $m ? 'selected' : '' ?>><?= $m ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <!-- 4. Accès -->
    <div class="section-form">
        <div>
            <h3>Accès à l'espace chauffeur</h3>
            <p class="aide"><?= $modif
                ? 'Laisse les deux champs vides pour garder le mot de passe actuel.'
                : 'Mot de passe que le chauffeur utilisera pour se connecter (8 caractères minimum).' ?></p>
        </div>
        <div class="grille-form">
            <div class="champ"><label for="fMdp"><?= $modif ? 'Nouveau mot de passe' : 'Mot de passe <span class="req">*</span>' ?></label>
                <input id="fMdp" name="mot_de_passe" type="password" minlength="8" maxlength="72" autocomplete="new-password" <?= $modif ? '' : 'required' ?>></div>
            <div class="champ"><label for="fMdp2">Confirmer le mot de passe<?= $modif ? '' : ' <span class="req">*</span>' ?></label>
                <input id="fMdp2" name="mot_de_passe2" type="password" minlength="8" maxlength="72" autocomplete="new-password" <?= $modif ? '' : 'required' ?>></div>
            <div class="champ large">
                <label class="interrupteur" for="fActif">
                    <input id="fActif" name="actif" type="checkbox" value="1" <?= (int) $c['actif'] === 1 ? 'checked' : '' ?>>
                    <span class="piste"></span>
                    <span id="texteActif"><?= (int) $c['actif'] === 1 ? 'Compte actif : le chauffeur peut se connecter' : 'Compte désactivé : le chauffeur ne peut pas se connecter' ?></span>
                </label>
            </div>
        </div>
    </div>

    <div class="pied-form">
        <a class="btn btn-secondaire" href="<?= h($lienRetour) ?>">Annuler</a>
        <button class="btn btn-primaire" type="submit"><?= icone('disque') ?> <?= $modif ? 'Enregistrer les modifications' : 'Créer le compte chauffeur' ?></button>
    </div>
</form>
<script>
    const champ = id => document.getElementById(id);
    // Les deux mots de passe doivent être identiques
    const verifier = () => champ('fMdp2').setCustomValidity(champ('fMdp').value !== champ('fMdp2').value ? 'Les deux mots de passe ne sont pas identiques.' : '');
    champ('fMdp').addEventListener('input', verifier);
    champ('fMdp2').addEventListener('input', verifier);
    // Le motif ne s'affiche que si le chauffeur est indisponible
    const majDispo = () => {
        champ('texteDispo').textContent = champ('fDispo').checked ? 'Disponible' : 'Indisponible';
        champ('zoneMotif').style.display = champ('fDispo').checked ? 'none' : '';
    };
    champ('fDispo').addEventListener('change', majDispo);
    majDispo();
    champ('fActif').addEventListener('change', ev => {
        champ('texteActif').textContent = ev.target.checked
            ? 'Compte actif : le chauffeur peut se connecter'
            : 'Compte désactivé : le chauffeur ne peut pas se connecter';
    });
</script>
