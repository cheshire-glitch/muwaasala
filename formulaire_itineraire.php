<?php
// formulaire_itineraire.php — Formulaire commun à ajouter_itineraire.php et modifier_itineraire.php
// Variables attendues : $action, $it (données de l'itinéraire), $chauffeurs, $vehicules, $nbEleves, $csrf
$modif = $action === 'modifier';
?>
<form class="carte formulaire" method="post" action="enregistrer_itineraire.php" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="action" value="<?= h($action) ?>">
    <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">

    <div class="section-form">
        <div>
            <h3>Itinéraire</h3>
            <p class="aide">Le nom doit être unique, par exemple « Ligne Balbala – matin ». Les arrêts s'ajoutent juste après.</p>
        </div>
        <div class="grille-form">
            <div class="champ large"><label for="fNom">Nom <span class="req">*</span></label>
                <input id="fNom" name="nom" required maxlength="100" value="<?= h($it['nom']) ?>" <?= $modif ? '' : 'autofocus' ?>></div>
            <div class="champ large"><label for="fDesc">Description</label>
                <textarea id="fDesc" name="description" rows="3" placeholder="Ex. : dessert Balbala et Cheikh Moussa, arrivée à l'école à 7 h 30"><?= h($it['description']) ?></textarea></div>
        </div>
    </div>

    <div class="section-form">
        <div>
            <h3>Équipe habituelle</h3>
            <p class="aide">Proposés automatiquement à la création d'un trajet. On peut toujours les remplacer pour un trajet précis (maladie, panne…).</p>
        </div>
        <div class="grille-form">
            <div class="champ large"><label for="fChauffeur">Chauffeur titulaire</label>
                <select id="fChauffeur" name="chauffeur_id">
                    <option value="0">Aucun pour l'instant</option>
                    <?php foreach ($chauffeurs as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (int) $it['chauffeur_id'] === (int) $c['id'] ? 'selected' : '' ?>>
                            <?= h($c['nom']) ?><?= $c['probleme'] ? ' (' . h($c['probleme']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="champ large"><label for="fVehicule">Bus habituel</label>
                <select id="fVehicule" name="vehicule_id">
                    <option value="0" data-cap="0">Aucun pour l'instant</option>
                    <?php foreach ($vehicules as $v): ?>
                        <option value="<?= (int) $v['id'] ?>" data-cap="<?= (int) $v['capacite'] ?>" <?= (int) $it['vehicule_id'] === (int) $v['id'] ? 'selected' : '' ?>>
                            <?= h($v['immatriculation']) ?> — <?= (int) $v['capacite'] ?> places<?= $v['probleme'] ? ' (' . h($v['probleme']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="sous" id="infoCap"></span>
            </div>
        </div>
    </div>

    <div class="pied-form">
        <a class="btn btn-secondaire" href="gestion_itineraires.php">Annuler</a>
        <button class="btn btn-primaire" type="submit"><?= icone('disque') ?> <?= $modif ? 'Enregistrer les modifications' : "Enregistrer et ajouter les arrêts" ?></button>
    </div>
</form>
<script>
    // Indique si le bus choisi est assez grand pour les élèves de la ligne
    const NB_ELEVES = <?= (int) $nbEleves ?>;
    const fV = document.getElementById('fVehicule'), info = document.getElementById('infoCap');
    const majCap = () => {
        const cap = parseInt(fV.selectedOptions[0].dataset.cap, 10);
        if (!cap) { info.textContent = ''; return; }
        info.textContent = NB_ELEVES > cap
            ? `Attention : ${NB_ELEVES} élèves sur cette ligne pour ${cap} places.`
            : `${NB_ELEVES} élève${NB_ELEVES > 1 ? 's' : ''} sur cette ligne pour ${cap} places.`;
        info.style.color = NB_ELEVES > cap ? 'var(--rouge)' : '';
    };
    fV.addEventListener('change', majCap);
    majCap();
</script>
