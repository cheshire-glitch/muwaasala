<?php
// formulaire_parent.php — Formulaire commun à ajouter_parent.php et modifier_parent.php
// Variables attendues : $action ('ajouter' ou 'modifier'), $p (données du parent), $csrf, $retour
$lienRetour = 'gestion_parents.php' . ($retour !== '' ? '?' . $retour : '');
$modif = $action === 'modifier';
?>
<form class="carte formulaire" method="post" action="enregistrer_parent.php" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="retour" value="<?= h($retour) ?>">
    <input type="hidden" name="action" value="<?= h($action) ?>">
    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">

    <!-- 1. Identité -->
    <div class="section-form">
        <div>
            <h3>Identité</h3>
            <p class="aide">Nom et prénom du parent, tels qu'ils apparaîtront dans l'application.</p>
        </div>
        <div class="grille-form">
            <div class="champ"><label for="fNom">Nom <span class="req">*</span></label>
                <input id="fNom" name="nom" required maxlength="100" value="<?= h($p['nom']) ?>" <?= $modif ? '' : 'autofocus' ?>></div>
            <div class="champ"><label for="fPrenom">Prénom <span class="req">*</span></label>
                <input id="fPrenom" name="prenom" required maxlength="100" value="<?= h($p['prenom']) ?>"></div>
        </div>
    </div>

    <!-- 2. Coordonnées -->
    <div class="section-form">
        <div>
            <h3>Coordonnées</h3>
            <p class="aide">L'adresse e-mail sert aussi d'identifiant de connexion. Elle doit être unique.</p>
        </div>
        <div class="grille-form">
            <div class="champ"><label for="fEmail">E-mail <span class="req">*</span></label>
                <input id="fEmail" name="email" type="email" required maxlength="150" placeholder="exemple@gmail.com" value="<?= h($p['email']) ?>"></div>
            <div class="champ"><label for="fTel">Téléphone <span class="req">*</span></label>
                <input id="fTel" name="telephone" type="tel" required maxlength="30" placeholder="+253 77 12 34 56" value="<?= h($p['telephone']) ?>"></div>
            <div class="champ large"><label for="fAdresse">Adresse</label>
                <input id="fAdresse" name="adresse" maxlength="255" placeholder="Ex. : Balbala, cité Hodan" value="<?= h($p['adresse']) ?>"></div>
        </div>
    </div>

    <!-- 3. Accès -->
    <div class="section-form">
        <div>
            <h3>Accès à l'espace parent</h3>
            <p class="aide"><?= $modif
                ? 'Laisse les deux champs vides pour garder le mot de passe actuel.'
                : 'Mot de passe que le parent utilisera pour se connecter (8 caractères minimum).' ?></p>
        </div>
        <div class="grille-form">
            <div class="champ"><label for="fMdp"><?= $modif ? 'Nouveau mot de passe' : 'Mot de passe <span class="req">*</span>' ?></label>
                <input id="fMdp" name="mot_de_passe" type="password" minlength="8" maxlength="72" autocomplete="new-password" <?= $modif ? '' : 'required' ?>></div>
            <div class="champ"><label for="fMdp2">Confirmer le mot de passe<?= $modif ? '' : ' <span class="req">*</span>' ?></label>
                <input id="fMdp2" name="mot_de_passe2" type="password" minlength="8" maxlength="72" autocomplete="new-password" <?= $modif ? '' : 'required' ?>></div>
            <div class="champ large">
                <label class="interrupteur" for="fActif">
                    <input id="fActif" name="actif" type="checkbox" value="1" <?= (int) $p['actif'] === 1 ? 'checked' : '' ?>>
                    <span class="piste"></span>
                    <span id="texteActif"><?= (int) $p['actif'] === 1 ? 'Compte actif : le parent peut se connecter' : 'Compte désactivé : le parent ne peut pas se connecter' ?></span>
                </label>
            </div>
        </div>
    </div>

    <div class="pied-form">
        <a class="btn btn-secondaire" href="<?= h($lienRetour) ?>">Annuler</a>
        <button class="btn btn-primaire" type="submit"><?= icone('disque') ?> <?= $modif ? 'Enregistrer les modifications' : 'Créer le compte parent' ?></button>
    </div>
</form>
<script>
    const mdp = document.getElementById('fMdp'), mdp2 = document.getElementById('fMdp2');
    // Vérifie que les deux mots de passe sont identiques avant l'envoi
    const verifier = () => mdp2.setCustomValidity(mdp.value !== mdp2.value ? 'Les deux mots de passe ne sont pas identiques.' : '');
    mdp.addEventListener('input', verifier);
    mdp2.addEventListener('input', verifier);
    document.getElementById('fActif').addEventListener('change', ev => {
        document.getElementById('texteActif').textContent = ev.target.checked
            ? 'Compte actif : le parent peut se connecter'
            : 'Compte désactivé : le parent ne peut pas se connecter';
    });
</script>
