<?php
// affecter_eleve.php — Affecter un élève à un parent (ou retirer une affectation)
// Règle : chaque élève a UN SEUL parent. Un élève déjà rattaché à un parent
//         ne peut pas être affecté à un autre (il faut d'abord le retirer).
require_once 'commun.php';

$idParent = (int) ($_GET['parent'] ?? $_POST['parent'] ?? 0);
$retour   = (string) ($_GET['retour'] ?? $_POST['retour'] ?? '');
$ici      = 'affecter_eleve.php?parent=' . $idParent . ($retour !== '' ? '&retour=' . urlencode($retour) : '');
$lienListe = 'gestion_parents.php' . ($retour !== '' ? '?' . $retour : '');

// Le parent
$st = $pdo->prepare("SELECT p.id, u.nom, u.prenom, u.email, u.telephone, u.actif
                     FROM parents p JOIN utilisateurs u ON u.id = p.utilisateur_id WHERE p.id = ?");
$st->execute([$idParent]);
$parent = $st->fetch();
if (!$parent) {
    flash('err', 'Parent introuvable.');
    header('Location: gestion_parents.php');
    exit;
}
$nomParent = trim($parent['prenom'] . ' ' . $parent['nom']);

// ===== Traitement des actions =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verifier_csrf()) {
        flash('err', 'Session expirée, recharge la page.');
    } elseif ($action === 'affecter') {
        $idEleve = (int) ($_POST['eleve_id'] ?? 0);
        $lien    = $_POST['lien'] ?? '';
        $st = $pdo->prepare('SELECT nom, prenom FROM eleves WHERE id = ?');
        $st->execute([$idEleve]);
        $eleve = $st->fetch();
        // Parent déjà enregistré pour cet élève (s'il y en a un)
        $st = $pdo->prepare("SELECT pe.parent_id, CONCAT_WS(' ', u.prenom, u.nom) AS nom
                             FROM parent_eleve pe JOIN parents p ON p.id = pe.parent_id JOIN utilisateurs u ON u.id = p.utilisateur_id
                             WHERE pe.eleve_id = ? LIMIT 1");
        $st->execute([$idEleve]);
        $existant = $st->fetch();

        if (!$eleve) {
            flash('err', 'Choisis un élève.');
        } elseif (!in_array($lien, ['pere', 'mere', 'tuteur'], true)) {
            flash('err', 'Choisis le lien de parenté (père, mère ou tuteur).');
        } elseif ($existant && (int) $existant['parent_id'] === $idParent) {
            flash('err', "Cet élève est déjà affecté à $nomParent.");
        } elseif ($existant) {
            flash('err', 'Cet élève a déjà un parent (' . $existant['nom'] . '). Un élève ne peut avoir qu\'un seul parent : retire-le d\'abord de ce parent.');
        } else {
            $pdo->prepare('INSERT INTO parent_eleve (parent_id, eleve_id, lien) VALUES (?, ?, ?)')->execute([$idParent, $idEleve, $lien]);
            flash('ok', 'Affectation enregistrée : ' . $eleve['prenom'] . ' ' . $eleve['nom'] . " → $nomParent (" . mb_strtolower(libelle_lien($lien)) . ').');
        }
    } elseif ($action === 'retirer') {
        $idLien = (int) ($_POST['lien_id'] ?? 0);
        $st = $pdo->prepare('SELECT e.nom, e.prenom FROM parent_eleve pe JOIN eleves e ON e.id = pe.eleve_id WHERE pe.id = ? AND pe.parent_id = ?');
        $st->execute([$idLien, $idParent]);
        $eleve = $st->fetch();
        if ($eleve) {
            $pdo->prepare('DELETE FROM parent_eleve WHERE id = ? AND parent_id = ?')->execute([$idLien, $idParent]);
            flash('ok', 'Affectation retirée : ' . $eleve['prenom'] . ' ' . $eleve['nom'] . " n'est plus rattaché à $nomParent.");
        } else {
            flash('err', 'Affectation introuvable.');
        }
    }
    header('Location: ' . $ici);
    exit;
}

$flash = lire_flash();

// Élèves déjà affectés à ce parent
$st = $pdo->prepare("
    SELECT pe.id AS lien_id, pe.lien, e.id, e.nom, e.prenom, e.actif, c.nom AS classe
    FROM parent_eleve pe
    JOIN eleves e ON e.id = pe.eleve_id
    LEFT JOIN classes c ON c.id = e.classe_id
    WHERE pe.parent_id = ?
    ORDER BY e.nom, e.prenom");
$st->execute([$idParent]);
$enfants = $st->fetchAll();

// Élèves qu'on peut affecter : seulement ceux qui n'ont encore AUCUN parent
$disponibles = $pdo->query("
    SELECT e.id, e.nom, e.prenom, e.actif, c.nom AS classe
    FROM eleves e
    LEFT JOIN classes c ON c.id = e.classe_id
    WHERE NOT EXISTS (SELECT 1 FROM parent_eleve pe WHERE pe.eleve_id = e.id)
    ORDER BY e.nom, e.prenom")->fetchAll();
$dejaPris = (int) $pdo->query('SELECT COUNT(*) FROM eleves e WHERE EXISTS (SELECT 1 FROM parent_eleve pe WHERE pe.eleve_id = e.id)')->fetchColumn()
          - count($enfants);

haut_page('Affecter un élève', 'gestion_parents.php');
?>
        <header class="entete-page">
            <div>
                <div class="fil"><a href="admin_dash.php">Tableau de bord</a> / <a href="<?= h($lienListe) ?>">Parents</a> / Affecter un élève</div>
                <h1>Élèves de <?= h($nomParent) ?></h1>
                <p>Chaque élève a un seul parent. Seuls les élèves sans parent peuvent être affectés.</p>
            </div>
            <a class="btn btn-secondaire" href="<?= h($lienListe) ?>"><?= icone('retour') ?> Retour à la liste</a>
        </header>

        <?php afficher_flash($flash); ?>

        <!-- Fiche du parent -->
        <section class="carte fiche-parent">
            <div class="eleve">
                <div class="avatar grand" style="background: <?= couleur_avatar($nomParent) ?>"><?= h(initiales((string) $parent['prenom'], $parent['nom'])) ?></div>
                <div>
                    <b><?= h($nomParent) ?></b>
                    <span class="sous"><?= icone('courriel') ?> <?= h($parent['email']) ?> &nbsp; <?= icone('tel') ?> <?= h($parent['telephone']) ?></span>
                </div>
            </div>
            <span class="badge <?= $parent['actif'] ? 'actif' : 'inactif' ?>"><?= $parent['actif'] ? 'Compte actif' : 'Compte désactivé' ?></span>
        </section>

        <!-- Formulaire d'affectation -->
        <section class="carte">
            <form class="filtres" method="post" action="affecter_eleve.php" id="formAffecter">
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                <input type="hidden" name="parent" value="<?= (int) $idParent ?>">
                <input type="hidden" name="retour" value="<?= h($retour) ?>">
                <input type="hidden" name="action" value="affecter">
                <select name="eleve_id" id="fEleve" required aria-label="Élève" style="flex: 1 1 280px" <?= $disponibles ? '' : 'disabled' ?>>
                    <option value=""><?= $disponibles ? 'Choisir un élève à affecter…' : 'Aucun élève disponible' ?></option>
                    <?php foreach ($disponibles as $d): ?>
                        <option value="<?= (int) $d['id'] ?>">
                            <?= h($d['nom'] . ' ' . $d['prenom']) ?><?= $d['classe'] ? ' — ' . h($d['classe']) : '' ?><?= $d['actif'] ? '' : ' · inactif' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="lien" id="fLien" required aria-label="Lien de parenté">
                    <option value="">Lien de parenté…</option>
                    <option value="mere">Mère</option>
                    <option value="pere">Père</option>
                    <option value="tuteur">Tuteur</option>
                </select>
                <button class="btn btn-primaire" type="submit" <?= $disponibles ? '' : 'disabled' ?>><?= icone('plus') ?> Affecter</button>
            </form>
            <?php if ($dejaPris > 0): ?>
                <p class="note-form"><?= $dejaPris ?> élève<?= $dejaPris > 1 ? 's ont' : ' a' ?> déjà un autre parent et <?= $dejaPris > 1 ? "n'apparaissent" : "n'apparaît" ?> pas dans la liste.</p>
            <?php endif; ?>

            <div class="tableau">
            <?php if (!$enfants): ?>
                <div class="vide">
                    <?= icone('vide') ?>
                    <b>Aucun élève affecté à ce parent</b>
                    Choisis un élève et son lien de parenté ci-dessus, puis clique sur « Affecter ».
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr><th>Élève</th><th>Classe</th><th>Lien</th><th style="text-align:right">Action</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($enfants as $en): $nomEl = $en['prenom'] . ' ' . $en['nom']; ?>
                    <tr class="<?= $en['actif'] ? '' : 'inactif' ?>">
                        <td>
                            <div class="eleve">
                                <div class="avatar" style="background: <?= couleur_avatar($nomEl) ?>"><?= h(initiales($en['prenom'], $en['nom'])) ?></div>
                                <div><b><?= h($nomEl) ?></b><?= $en['actif'] ? '' : '<span class="sous">Élève inactif</span>' ?></div>
                            </div>
                        </td>
                        <td><?= $en['classe'] ? '<span class="puce-classe">' . h($en['classe']) . '</span>' : '—' ?></td>
                        <td><span class="badge actif" style="background:var(--primaire-clair);color:var(--primaire)"><?= h(libelle_lien($en['lien'])) ?></span></td>
                        <td>
                            <div class="actions">
                                <form method="post" action="affecter_eleve.php" class="form-retirer" data-nom="<?= h($nomEl) ?>">
                                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                    <input type="hidden" name="parent" value="<?= (int) $idParent ?>">
                                    <input type="hidden" name="retour" value="<?= h($retour) ?>">
                                    <input type="hidden" name="action" value="retirer">
                                    <input type="hidden" name="lien_id" value="<?= (int) $en['lien_id'] ?>">
                                    <button class="btn btn-secondaire" style="padding:7px 12px" title="Retirer"><?= icone('croix') ?> Retirer</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            </div>
        </section>

    <!-- Confirmation de retrait -->
    <div class="modal-fond" id="modalRetirer" role="dialog" aria-modal="true" aria-labelledby="titreRetirer">
        <div class="modal">
            <div class="pic"><?= icone('croix') ?></div>
            <h2 id="titreRetirer">Retirer cet élève ?</h2>
            <p><b id="nomRetirer"></b> ne sera plus rattaché à <?= h($nomParent) ?>. L'élève reste enregistré et pourra être affecté à un autre parent.</p>
            <div class="boutons">
                <button class="btn btn-secondaire" type="button" id="annulerRetirer">Annuler</button>
                <button class="btn btn-danger" type="button" id="validerRetirer">Retirer</button>
            </div>
        </div>
    </div>

    <script>
        // Confirmation avant de retirer un élève
        const modal = document.getElementById('modalRetirer');
        let formAEnvoyer = null;
        document.querySelectorAll('.form-retirer').forEach(f => f.addEventListener('submit', ev => {
            ev.preventDefault();
            formAEnvoyer = f;
            document.getElementById('nomRetirer').textContent = f.dataset.nom;
            modal.classList.add('ouvert');
        }));
        const fermer = () => { modal.classList.remove('ouvert'); formAEnvoyer = null; };
        document.getElementById('annulerRetirer').addEventListener('click', fermer);
        document.getElementById('validerRetirer').addEventListener('click', () => { if (formAEnvoyer) formAEnvoyer.submit(); });
        modal.addEventListener('mousedown', ev => { if (ev.target === modal) fermer(); });
        document.addEventListener('keydown', ev => { if (ev.key === 'Escape') fermer(); });

        const alerte = document.querySelector('.alerte.ok');
        if (alerte) setTimeout(() => { alerte.style.opacity = 0; setTimeout(() => alerte.remove(), 400); }, 5000);
    </script>
<?php bas_page(); ?>
