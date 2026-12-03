<?php
// formulaire_vehicule.php — Formulaire commun à ajouter_vehicule.php et modifier_vehicule.php
// Variables attendues : $action ('ajouter' ou 'modifier'), $v (données du véhicule), $csrf, $retour
$lienRetour = 'gestion_vehicules.php' . ($retour !== '' ? '?' . $retour : '');
$modif = $action === 'modifier';
?>
<form class="carte formulaire" method="post" action="enregistrer_vehicule.php" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="retour" value="<?= h($retour) ?>">
    <input type="hidden" name="action" value="<?= h($action) ?>">
    <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">

    <div class="section-form">
        <div>
            <h3>Véhicule</h3>
            <p class="aide">L'immatriculation doit être unique. La capacité est le nombre d'élèves que le bus peut transporter.</p>
        </div>
        <div class="grille-form">
            <div class="champ"><label for="fImmat">Immatriculation <span class="req">*</span></label>
                <input id="fImmat" name="immatriculation" required maxlength="30" placeholder="Ex. : DJ 1234 A" value="<?= h($v['immatriculation']) ?>" <?= $modif ? '' : 'autofocus' ?>></div>
            <div class="champ"><label for="fMarque">Marque et modèle</label>
                <input id="fMarque" name="marque" maxlength="50" placeholder="Ex. : Toyota Coaster" value="<?= h($v['marque']) ?>"></div>
            <div class="champ"><label for="fCapacite">Capacité (places) <span class="req">*</span></label>
                <input id="fCapacite" name="capacite" type="number" required min="1" max="100" value="<?= h($v['capacite']) ?>"></div>
            <div class="champ"><label for="fEtat">État <span class="req">*</span></label>
                <select id="fEtat" name="etat" required>
                    <?php foreach (ETATS_VEHICULE as $code => [$lib]): ?>
                        <option value="<?= $code ?>" <?= $v['etat'] === $code ? 'selected' : '' ?>><?= $lib ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <div class="pied-form">
        <a class="btn btn-secondaire" href="<?= h($lienRetour) ?>">Annuler</a>
        <button class="btn btn-primaire" type="submit"><?= icone('disque') ?> <?= $modif ? 'Enregistrer les modifications' : 'Enregistrer le véhicule' ?></button>
    </div>
</form>
