<?php
// valider_preinscription.php — L'administrateur contrôle une demande et saisit le MATRICULE pour la valider.
// À l'envoi (traiter_preinscription.php) : l'élève est ajouté automatiquement, ainsi que le compte parent s'il n'existe pas.
require_once 'commun.php';

$id = (int) ($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM preinscriptions WHERE id = ?');
$st->execute([$id]);
$r = $st->fetch();
if (!$r) { flash('err', 'Préinscription introuvable.'); header('Location: gestion_preinscriptions.php'); exit; }
if (!in_array($r['statut'], ['nouvelle', 'en_cours'], true)) {
    flash('err', 'Cette préinscription est déjà traitée (' . (STATUTS_PRE[$r['statut']][0] ?? $r['statut']) . ').');
    header('Location: gestion_preinscriptions.php');
    exit;
}

[$classes, $itineraires, $arrets] = listes_formulaire($pdo);
$flash = lire_flash();
$saisie = $_SESSION['saisie_validation'] ?? [];
unset($_SESSION['saisie_validation']);
$matricule = (string) ($saisie['matricule'] ?? '');
$classeSel = (int) ($saisie['classe_id'] ?? $r['classe_id']);
$itinSel   = (int) ($saisie['itineraire_id'] ?? $r['itineraire_id']);
$monteeSel = (int) ($saisie['arret_montee_id'] ?? 0);
$descSel   = (int) ($saisie['arret_descente_id'] ?? 0);

// Le parent existe-t-il déjà ? (même e-mail)
$st = $pdo->prepare('SELECT u.id, u.role, p.id AS parent_id FROM utilisateurs u LEFT JOIN parents p ON p.utilisateur_id = u.id WHERE u.email = ? LIMIT 1');
$st->execute([mb_strtolower($r['parent_email'])]);
$compte = $st->fetch();
$conflit = $compte && $compte['role'] !== 'parent';

// Un élève identique est-il déjà inscrit ?
$st = $pdo->prepare('SELECT id, matricule FROM eleves WHERE nom = ? AND prenom = ? AND date_naissance = ? LIMIT 1');
$st->execute([$r['eleve_nom'], $r['eleve_prenom'], $r['date_naissance']]);
$doublon = $st->fetch();

// Proposition de matricule : année + numéro suivant (l'administrateur peut la modifier)
$suggestion = 'TS-' . date('Y') . '-' . str_pad((string) ((int) $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM eleves')->fetchColumn()), 4, '0', STR_PAD_LEFT);

haut_page('Valider la préinscription', 'gestion_preinscriptions.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / <a href="gestion_preinscriptions.php">Préinscriptions</a> / Validation</div>
                <h1>Valider la préinscription <?= h($r['reference']) ?></h1>
                <p>Saisis le matricule de l'élève. Après validation, il est ajouté automatiquement à la liste des élèves.</p>
            </div>
        </header>
        <?php afficher_flash($flash); ?>

        <form class="carte formulaire" method="post" action="traiter_preinscription.php" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="hidden" name="action" value="valider">
            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">

            <div class="resume-dossier">
                <div><h3>L'enfant</h3><dl>
                    <dt>Nom</dt><dd><?= h($r['eleve_nom']) ?></dd>
                    <dt>Prénom</dt><dd><?= h($r['eleve_prenom']) ?></dd>
                    <dt>Naissance</dt><dd><?= h(date('d/m/Y', strtotime($r['date_naissance']))) ?></dd>
                    <dt>Adresse</dt><dd><?= $r['adresse'] ? h($r['adresse']) : '—' ?></dd>
                </dl></div>
                <div><h3>Le parent</h3><dl>
                    <dt>Nom</dt><dd><?= h(trim($r['parent_prenom'] . ' ' . $r['parent_nom'])) ?> (<?= h(libelle_lien($r['parent_lien'])) ?>)</dd>
                    <dt>E-mail</dt><dd><?= h($r['parent_email']) ?></dd>
                    <dt>Téléphone</dt><dd><?= h($r['parent_telephone']) ?></dd>
                    <dt>Compte</dt><dd><?= $conflit ? '⚠ e-mail déjà utilisé par un compte ' . h($compte['role'])
                        : ($compte ? 'Compte parent existant : l\'élève lui sera rattaché' : 'Sera créé automatiquement') ?></dd>
                </dl></div>
            </div>
            <?php if ($r['remarques']): ?><div class="resume-dossier" style="grid-template-columns:1fr"><div><h3>Remarques du parent</h3><p style="margin:0;white-space:pre-wrap"><?= h($r['remarques']) ?></p></div></div><?php endif; ?>

            <?php if ($conflit): ?>
            <div class="section-form"><div><h3>Validation impossible</h3></div>
                <div class="alerte err" style="margin:0"><?= icone('attention') ?><span>Cet e-mail appartient déjà à un compte « <?= h($compte['role']) ?> ». Refuse cette demande ou demande au parent une autre adresse e-mail.</span></div></div>
            <?php else: ?>

            <div class="section-form">
                <div><h3>Matricule</h3><p class="aide">Obligatoire et unique. Lettres, chiffres, - _ . / (2 à 30 caractères).</p></div>
                <div class="grille-form">
                    <div class="champ large"><label for="fMatricule">Matricule de l'élève <span class="req">*</span></label>
                        <input id="fMatricule" name="matricule" required minlength="2" maxlength="30" pattern="[A-Za-z0-9][A-Za-z0-9._/\-]{1,29}" autofocus
                               placeholder="Ex. : <?= h($suggestion) ?>" value="<?= h($matricule) ?>"></div>
                    <?php if ($doublon): ?>
                    <div class="champ large"><div class="alerte avert" style="margin:0"><?= icone('attention') ?><span>Un élève du même nom et de la même date de naissance existe déjà<?= $doublon['matricule'] ? ' (matricule ' . h($doublon['matricule']) . ')' : '' ?>.</span></div>
                        <label class="case-simple"><input type="checkbox" name="doublon_ok" value="1"> Je confirme que c'est bien un autre enfant</label></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="section-form">
                <div><h3>Classe et transport</h3><p class="aide">Pré-rempli avec la demande du parent. Tu peux corriger avant de valider.</p></div>
                <div class="grille-form">
                    <div class="champ"><label for="fClasse">Classe <span class="req">*</span></label>
                        <select id="fClasse" name="classe_id" required>
                            <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $classeSel === (int) $c['id'] ? 'selected' : '' ?>><?= h($c['nom']) ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="champ"><label for="fItin">Itinéraire</label>
                        <select id="fItin" name="itineraire_id">
                            <option value="0">Aucun pour le moment</option>
                            <?php foreach ($itineraires as $it): ?><option value="<?= (int) $it['id'] ?>" <?= $itinSel === (int) $it['id'] ? 'selected' : '' ?>><?= h($it['nom']) ?></option><?php endforeach; ?>
                        </select>
                        <?php if ($r['arret_souhaite']): ?><small style="color:var(--texte-3)">Arrêt souhaité par le parent : <?= h($r['arret_souhaite']) ?></small><?php endif; ?></div>
                    <div class="champ" id="zoneMontee"><label for="fMontee">Arrêt de montée</label><select id="fMontee" name="arret_montee_id"></select></div>
                    <div class="champ" id="zoneDescente"><label for="fDescente">Arrêt de descente</label><select id="fDescente" name="arret_descente_id"></select></div>
                </div>
            </div>
            <?php endif; ?>

            <div class="pied-form">
                <a class="btn btn-secondaire" href="gestion_preinscriptions.php">Annuler</a>
                <?php if (!$conflit): ?><button class="btn btn-primaire" type="submit"><?= icone('coche') ?> Valider et ajouter aux élèves</button><?php endif; ?>
            </div>
        </form>

    <script>
        const ARRETS = <?= json_encode($arrets, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        const champ = id => document.getElementById(id);
        function majArrets(montee, descente) {
            if (!champ('fItin')) return;
            const itin = parseInt(champ('fItin').value, 10) || 0;
            const liste = ARRETS.filter(a => a.itineraire_id === itin);
            champ('zoneMontee').style.display = champ('zoneDescente').style.display = itin > 0 ? '' : 'none';
            [['fMontee', montee, 0], ['fDescente', descente, liste.length - 1]].forEach(([id, val, defaut]) => {
                const sel = champ(id); sel.innerHTML = '';
                liste.forEach(a => { const o = document.createElement('option'); o.value = a.id; o.textContent = a.nom; sel.appendChild(o); });
                sel.value = liste.some(a => a.id === val) ? val : (liste[defaut] ? liste[defaut].id : '');
            });
        }
        if (champ('fItin')) { champ('fItin').addEventListener('change', () => majArrets(0, 0)); majArrets(<?= $monteeSel ?>, <?= $descSel ?>); }
    </script>
<?php bas_page();
