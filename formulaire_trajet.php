<?php
// formulaire_trajet.php — Formulaire commun à ajouter_trajet.php et modifier_trajet.php
// Variables attendues : $action, $t (données du trajet), $itineraires, $chauffeurs, $vehicules, $csrf, $retour
$modif = $action === 'modifier';
$lienRetour = 'gestion_trajets.php' . ($retour !== '' ? '?' . $retour : '');
?>
<form class="carte formulaire" method="post" action="enregistrer_trajet.php" autocomplete="off" id="formTrajet">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="retour" value="<?= h($retour) ?>">
    <input type="hidden" name="action" value="<?= h($action) ?>">
    <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">

    <!-- 1. Itinéraire et horaire -->
    <div class="section-form">
        <div>
            <h3>Itinéraire et horaire</h3>
            <p class="aide">Le chauffeur titulaire et le bus habituel de l'itinéraire sont proposés automatiquement.</p>
        </div>
        <div class="grille-form">
            <div class="champ large"><label for="fItin">Itinéraire <span class="req">*</span></label>
                <select id="fItin" name="itineraire_id" required <?= $modif ? 'disabled' : '' ?>>
                    <option value="">Choisir un itinéraire…</option>
                    <?php foreach ($itineraires as $i): ?>
                        <option value="<?= (int) $i['id'] ?>" data-chauffeur="<?= (int) $i['chauffeur_id'] ?>" data-vehicule="<?= (int) $i['vehicule_id'] ?>"
                                data-eleves="<?= (int) $i['nb_eleves'] ?>" <?= (int) $i['nb_arrets'] === 0 ? 'disabled' : '' ?>
                                <?= (int) $t['itineraire_id'] === (int) $i['id'] ? 'selected' : '' ?>>
                            <?= h($i['nom']) ?> — <?= (int) $i['nb_eleves'] ?> élève<?= $i['nb_eleves'] > 1 ? 's' : '' ?><?= (int) $i['nb_arrets'] === 0 ? ' (aucun arrêt)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($modif): ?>
                    <input type="hidden" name="itineraire_id" value="<?= (int) $t['itineraire_id'] ?>">
                    <span class="sous">L'itinéraire ne se change pas : supprime le trajet et crée-en un autre si besoin.</span>
                <?php endif; ?>
            </div>
            <div class="champ large"><label for="fDate"><?= $modif ? 'Date' : 'Date (ou premier jour)' ?> <span class="req">*</span></label>
                <input id="fDate" name="date_trajet" type="date" required min="<?= date('Y-m-d') ?>" value="<?= h($t['date_trajet']) ?>"></div>
            <div class="champ"><label for="fDebut">Heure de départ <span class="req">*</span></label>
                <input id="fDebut" name="heure_debut" type="time" required value="<?= h(substr((string) $t['heure_debut'], 0, 5)) ?>"></div>
            <div class="champ"><label for="fFin">Heure d'arrivée <span class="req">*</span></label>
                <input id="fFin" name="heure_fin" type="time" required value="<?= h(substr((string) $t['heure_fin'], 0, 5)) ?>"></div>
        </div>
    </div>

    <!-- 2. Bus et chauffeur -->
    <div class="section-form">
        <div>
            <h3>Bus et chauffeur</h3>
            <p class="aide">Les chauffeurs indisponibles et les bus en panne sont grisés. Un chauffeur ou un bus ne peut pas faire deux trajets en même temps.</p>
        </div>
        <div class="grille-form">
            <div class="champ large"><label for="fVehicule">Bus <span class="req">*</span></label>
                <select id="fVehicule" name="vehicule_id" required>
                    <option value="" data-cap="0">Choisir un bus…</option>
                    <?php foreach ($vehicules as $v): $choisi = (int) $t['vehicule_id'] === (int) $v['id']; ?>
                        <option value="<?= (int) $v['id'] ?>" data-cap="<?= (int) $v['capacite'] ?>" <?= $choisi ? 'selected' : '' ?> <?= $v['probleme'] && !$choisi ? 'disabled' : '' ?>>
                            <?= h($v['immatriculation']) ?> — <?= (int) $v['capacite'] ?> places<?= $v['probleme'] ? ' (' . h($v['probleme']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="sous" id="infoCap"></span>
            </div>
            <div class="champ large"><label for="fChauffeur">Chauffeur <span class="req">*</span></label>
                <select id="fChauffeur" name="chauffeur_id" required>
                    <option value="">Choisir un chauffeur…</option>
                    <?php foreach ($chauffeurs as $c): $choisi = (int) $t['chauffeur_id'] === (int) $c['id']; ?>
                        <option value="<?= (int) $c['id'] ?>" <?= $choisi ? 'selected' : '' ?> <?= $c['probleme'] && !$choisi ? 'disabled' : '' ?>>
                            <?= h($c['nom']) ?><?= $c['probleme'] ? ' (' . h($c['probleme']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <?php if (!$modif): ?>
    <!-- 3. Répétition -->
    <div class="section-form">
        <div>
            <h3>Répéter le trajet</h3>
            <p class="aide">Pour créer le même trajet sur plusieurs jours d'un coup. Les jours où le chauffeur ou le bus est déjà occupé sont ignorés.</p>
        </div>
        <div class="grille-form">
            <div class="champ large">
                <label class="interrupteur" for="fRepeter">
                    <input id="fRepeter" name="repeter" type="checkbox" value="1" <?= !empty($t['repeter']) ? 'checked' : '' ?>>
                    <span class="piste"></span>
                    <span>Répéter ce trajet</span>
                </label>
            </div>
            <div class="champ large zone-repeter"><label for="fJusquau">Jusqu'au (inclus)</label>
                <input id="fJusquau" name="jusquau" type="date" value="<?= h($t['jusquau'] ?? '') ?>"></div>
            <div class="champ large zone-repeter"><label>Jours de la semaine</label>
                <div class="jours">
                    <?php foreach (JOURS_SEMAINE as $n => $j): ?>
                        <label class="jour"><input type="checkbox" name="jours[]" value="<?= $n ?>" <?= in_array($n, $t['jours'] ?? [0, 1, 2, 3, 4], true) ? 'checked' : '' ?>> <?= $j ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="pied-form">
        <a class="btn btn-secondaire" href="<?= h($lienRetour) ?>">Annuler</a>
        <button class="btn btn-primaire" type="submit"><?= icone('disque') ?> <?= $modif ? 'Enregistrer les modifications' : 'Planifier le trajet' ?></button>
    </div>
</form>
<script>
    const champ = id => document.getElementById(id);
    const fItin = champ('fItin'), fV = champ('fVehicule'), fC = champ('fChauffeur');
    const MODIF = <?= $modif ? 'true' : 'false' ?>;

    // Propose le chauffeur titulaire et le bus habituel (s'ils sont libres de problème)
    const proposer = () => {
        const o = fItin.selectedOptions[0];
        if (!o || !o.value || MODIF) return;
        [[fC, o.dataset.chauffeur], [fV, o.dataset.vehicule]].forEach(([sel, val]) => {
            const opt = [...sel.options].find(x => x.value === val);
            if (opt && !opt.disabled) sel.value = val;
        });
        majCap();
    };
    // Vérifie que le bus est assez grand
    const majCap = () => {
        const o = fItin.selectedOptions[0], cap = parseInt(fV.selectedOptions[0]?.dataset.cap || '0', 10);
        const nb = o && o.value ? parseInt(o.dataset.eleves, 10) : 0;
        const info = champ('infoCap');
        if (!cap || !(o && o.value)) { info.textContent = ''; return; }
        info.textContent = nb > cap ? `Bus trop petit : ${nb} élèves pour ${cap} places.` : `${nb} élève${nb > 1 ? 's' : ''} pour ${cap} places.`;
        info.style.color = nb > cap ? 'var(--rouge)' : '';
    };
    fItin.addEventListener('change', proposer);
    fV.addEventListener('change', majCap);
    majCap();

    // L'heure d'arrivée doit être après l'heure de départ
    const verifHeures = () => champ('fFin').setCustomValidity(
        champ('fDebut').value && champ('fFin').value && champ('fFin').value <= champ('fDebut').value ? "L'heure d'arrivée doit être après l'heure de départ." : '');
    champ('fDebut').addEventListener('input', verifHeures);
    champ('fFin').addEventListener('input', verifHeures);

    // Répétition
    const fR = champ('fRepeter');
    if (fR) {
        const majRep = () => {
            document.querySelectorAll('.zone-repeter').forEach(z => z.style.display = fR.checked ? '' : 'none');
            champ('fJusquau').required = fR.checked;
            champ('fJusquau').min = champ('fDate').value || '';
        };
        fR.addEventListener('change', majRep);
        champ('fDate').addEventListener('change', majRep);
        majRep();
    }
</script>
