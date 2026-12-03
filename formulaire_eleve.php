<?php
// formulaire_eleve.php — Formulaire commun à ajouter_eleve.php et modifier_eleve.php
// Variables attendues : $action ('ajouter' ou 'modifier'), $e (données de l'élève),
// $classes, $itineraires, $arrets, $parents, $aParents, $csrf, $retour
$lienRetour = 'gestion_eleve.php' . ($retour !== '' ? '?' . $retour : '');
?>
<form class="carte formulaire" method="post" action="enregistrer_eleve.php" autocomplete="off" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="retour" value="<?= h($retour) ?>">
    <input type="hidden" name="action" value="<?= h($action) ?>">
    <input type="hidden" name="id" value="<?= (int) $e['id'] ?>">

    <!-- 1. Identité -->
    <div class="section-form">
        <div>
            <h3>Identité</h3>
            <p class="aide">Nom, prénom et date de naissance de l'élève.</p>
        </div>
        <div class="grille-form">
            <div class="champ"><label for="fNom">Nom <span class="req">*</span></label>
                <input id="fNom" name="nom" required maxlength="100" value="<?= h($e['nom']) ?>" <?= $action === 'ajouter' ? 'autofocus' : '' ?>></div>
            <div class="champ"><label for="fPrenom">Prénom <span class="req">*</span></label>
                <input id="fPrenom" name="prenom" required maxlength="100" value="<?= h($e['prenom']) ?>"></div>
            <div class="champ"><label for="fMatricule">Matricule</label>
                <input id="fMatricule" name="matricule" maxlength="30" placeholder="Vide = généré automatiquement (ELV-<?= date('Y') ?>-0001)" value="<?= h($e['matricule'] ?? '') ?>" style="text-transform:uppercase"></div>
            <div class="champ"><label for="fDate">Date de naissance <span class="req">*</span></label>
                <input id="fDate" name="date_naissance" type="date" required max="<?= date('Y-m-d') ?>" value="<?= h($e['date_naissance']) ?>"></div>
            <div class="champ"><label for="fAdresse">Adresse (quartier)</label>
                <input id="fAdresse" name="adresse" maxlength="255" placeholder="Ex. : Balbala, cité Hodan" value="<?= h($e['adresse']) ?>"></div>
        </div>
    </div>

    <!-- 2. Scolarité et famille -->
    <div class="section-form">
        <div>
            <h3>Scolarité<?= $aParents ? ' et famille' : '' ?></h3>
            <p class="aide">La classe de l'élève<?= $aParents ? ' et le parent à prévenir' : '' ?>.</p>
        </div>
        <div class="grille-form">
            <div class="champ large"><label for="fClasse">Classe <span class="req">*</span></label>
                <select id="fClasse" name="classe_id" required>
                    <option value="">Choisir une classe…</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (int) $e['classe_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= h($c['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($aParents): ?>
            <div class="champ"><label for="fParent">Parent</label>
                <select id="fParent" name="parent_id">
                    <option value="0">Aucun parent</option>
                    <?php foreach ($parents as $pa): ?>
                        <option value="<?= $pa['id'] ?>" <?= (int) $e['parent_id'] === (int) $pa['id'] ? 'selected' : '' ?>><?= h($pa['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="champ"><label for="fLien">Lien de parenté</label>
                <select id="fLien" name="lien">
                    <option value="mere" <?= $e['lien'] !== 'pere' ? 'selected' : '' ?>>Mère</option>
                    <option value="pere" <?= $e['lien'] === 'pere' ? 'selected' : '' ?>>Père</option>
                </select>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 3. Transport -->
    <div class="section-form">
        <div>
            <h3>Transport</h3>
            <p class="aide">L'itinéraire du bus et les arrêts où l'élève monte et descend.</p>
        </div>
        <div class="grille-form">
            <div class="champ large"><label for="fItin">Itinéraire</label>
                <select id="fItin" name="itineraire_id" onchange="majArrets(0, 0)">
                    <option value="0">Aucun itinéraire</option>
                    <?php foreach ($itineraires as $it): ?>
                        <option value="<?= $it['id'] ?>" <?= (int) $e['itineraire_id'] === (int) $it['id'] ? 'selected' : '' ?>><?= h($it['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="champ" id="zoneMontee"><label for="fMontee">Arrêt de montée</label><select id="fMontee" name="arret_montee_id"></select></div>
            <div class="champ" id="zoneDescente"><label for="fDescente">Arrêt de descente</label><select id="fDescente" name="arret_descente_id"></select></div>
        </div>
    </div>

    <!-- Photo -->
    <div class="section-form">
        <div>
            <h3>Photo</h3>
            <p class="aide">Elle aide le chauffeur à reconnaître l'élève lors de l'appel. JPG, PNG ou WEBP, 2 Mo maximum.</p>
        </div>
        <div class="zone-photo">
            <div class="apercu-photo" id="apercuPhoto">
                <?php if (!empty($e['photo'])): ?>
                    <img src="<?= h($e['photo']) ?>" alt="Photo de l'élève">
                <?php else: ?>
                    <span><?= h(initiales((string) $e['prenom'] ?: '?', (string) $e['nom'])) ?></span>
                <?php endif; ?>
            </div>
            <div class="champ" style="flex:1">
                <label for="fPhoto"><?= !empty($e['photo']) ? 'Remplacer la photo' : 'Choisir une photo' ?></label>
                <input id="fPhoto" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                <span class="sous" id="erreurPhoto" style="color:var(--rouge)"></span>
                <?php if (!empty($e['photo'])): ?>
                    <label class="case-simple"><input type="checkbox" name="supprimer_photo" value="1" id="fSupprPhoto"> Supprimer la photo actuelle</label>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 4. Statut -->
    <div class="section-form">
        <div>
            <h3>Statut</h3>
            <p class="aide">Un élève inactif reste enregistré mais n'est plus transporté.</p>
        </div>
        <div>
            <label class="interrupteur" for="fActif">
                <input id="fActif" name="actif" type="checkbox" value="1" <?= (int) $e['actif'] === 1 ? 'checked' : '' ?>>
                <span class="piste"></span>
                <span id="texteActif"><?= (int) $e['actif'] === 1 ? 'Élève actif' : 'Élève inactif' ?></span>
            </label>
        </div>
    </div>

    <div class="pied-form">
        <a class="btn btn-secondaire" href="<?= h($lienRetour) ?>">Annuler</a>
        <button class="btn btn-primaire" type="submit"><?= icone('disque') ?> <?= $action === 'modifier' ? 'Enregistrer les modifications' : "Enregistrer l'élève" ?></button>
    </div>
</form>
<script>
    // Arrêts de chaque itinéraire (lus dans la base)
    const ARRETS = <?= json_encode($arrets, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const champ = id => document.getElementById(id);
    // Remplit les listes d'arrêts selon l'itinéraire choisi
    // (montée = 1er arrêt, descente = dernier arrêt par défaut)
    function majArrets(montee, descente) {
        const itin = parseInt(champ('fItin').value, 10) || 0;
        const liste = ARRETS.filter(a => a.itineraire_id === itin);
        champ('zoneMontee').style.display = champ('zoneDescente').style.display = itin > 0 ? '' : 'none';
        [['fMontee', montee, 0], ['fDescente', descente, liste.length - 1]].forEach(([id, val, defaut]) => {
            const sel = champ(id);
            sel.innerHTML = '';
            liste.forEach(a => { const o = document.createElement('option'); o.value = a.id; o.textContent = a.nom; sel.appendChild(o); });
            sel.value = liste.some(a => a.id === val) ? val : (liste[defaut] ? liste[defaut].id : '');
        });
    }
    majArrets(<?= (int) $e['arret_montee_id'] ?>, <?= (int) $e['arret_descente_id'] ?>);
    // Aperçu de la photo choisie (avant l'envoi)
    champ('fPhoto').addEventListener('change', ev => {
        const f = ev.target.files[0];
        if (!f) return;
        champ('erreurPhoto').textContent = '';
        if (f.size > 2 * 1024 * 1024) { champ('erreurPhoto').textContent = 'La photo est trop lourde (2 Mo maximum).'; ev.target.value = ''; return; }
        const img = document.createElement('img');
        img.src = URL.createObjectURL(f);
        img.alt = "Photo de l'élève";
        champ('apercuPhoto').replaceChildren(img);
        if (champ('fSupprPhoto')) champ('fSupprPhoto').checked = false;
    });
    champ('fActif').addEventListener('change', ev => {
        champ('texteActif').textContent = ev.target.checked ? 'Élève actif' : 'Élève inactif';
    });
</script>
