<?php
// preinscription.php — Préinscription en ligne au transport scolaire (table `preinscriptions`, voir sql/11_site_public.sql)
// Enregistre la demande dans la table `preinscriptions` (créée par sql/11_site_public.sql).
// L'administration la traite ensuite : elle crée le parent, l'élève et l'affectation à l'itinéraire.
require_once 'site_commun.php';

$classes     = requete_sure($pdo, 'SELECT id, nom FROM classes ORDER BY id');
$itineraires = requete_sure($pdo, 'SELECT id, nom FROM itineraires ORDER BY nom');

$erreurs = [];
$v = ['parent_nom' => '', 'parent_prenom' => '', 'parent_lien' => 'mere', 'parent_email' => '', 'parent_telephone' => '',
      'adresse' => '', 'eleve_nom' => '', 'eleve_prenom' => '', 'date_naissance' => '', 'classe_id' => '',
      'itineraire_id' => '', 'arret_souhaite' => '', 'remarques' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) { $v[$k] = trim((string) ($_POST[$k] ?? '')); }
    $v['parent_email'] = mb_strtolower($v['parent_email']);

    if (!verifier_csrf())                       { $erreurs[] = 'La page a expiré, recharge-la et réessaie.'; }
    elseif (!empty($_POST['site_web']))         { $erreurs[] = 'Envoi refusé.'; }            // champ piège : seuls les robots le remplissent
    elseif (trop_d_envois('preinscription'))    { $erreurs[] = 'Merci de patienter un instant avant un nouvel envoi.'; }
    elseif (trop_d_envois_ip($pdo, 'preinscriptions', 'date_creation')) { $erreurs[] = 'Trop de demandes depuis votre connexion. Réessayez plus tard ou contactez-nous.'; }
    elseif (!$pdo)                              { $erreurs[] = "Le service est momentanément indisponible. Réessaie plus tard ou contacte-nous."; }
    else {
        if ($v['parent_nom'] === '' || $v['parent_prenom'] === '') { $erreurs[] = 'Ton nom et ton prénom sont obligatoires.'; }
        if (mb_strlen($v['parent_nom']) > 100 || mb_strlen($v['parent_prenom']) > 100) { $erreurs[] = 'Un nom ou un prénom est trop long (100 caractères maximum).'; }
        if (!in_array($v['parent_lien'], ['pere', 'mere', 'tuteur'], true)) { $erreurs[] = 'Lien de parenté invalide.'; }
        if (!filter_var($v['parent_email'], FILTER_VALIDATE_EMAIL) || mb_strlen($v['parent_email']) > 150) { $erreurs[] = 'Adresse e-mail invalide.'; }
        if (!preg_match('/^\+?[0-9 .\-]{6,30}$/', $v['parent_telephone'])) { $erreurs[] = 'Numéro de téléphone invalide (chiffres, espaces et + uniquement).'; }
        if (mb_strlen($v['adresse']) > 255) { $erreurs[] = "L'adresse est trop longue (255 caractères maximum)."; }
        if ($v['eleve_nom'] === '' || $v['eleve_prenom'] === '') { $erreurs[] = "Le nom et le prénom de l'enfant sont obligatoires."; }
        if (mb_strlen($v['eleve_nom']) > 100 || mb_strlen($v['eleve_prenom']) > 100) { $erreurs[] = "Le nom ou le prénom de l'enfant est trop long."; }

        $d = DateTime::createFromFormat('Y-m-d', $v['date_naissance']);
        if (!$d || $d->format('Y-m-d') !== $v['date_naissance'] || $d > new DateTime('today') || $d < new DateTime('-25 years')) {
            $erreurs[] = "La date de naissance de l'enfant n'est pas valide.";
        }

        $classeId = (int) $v['classe_id'];
        if ($classeId <= 0 || !in_array($classeId, array_map('intval', array_column($classes, 'id')), true)) { $erreurs[] = 'Choisis la classe de ton enfant.'; }
        $itinId = (int) $v['itineraire_id'];
        if ($itinId > 0 && !in_array($itinId, array_map('intval', array_column($itineraires, 'id')), true)) { $erreurs[] = 'Itinéraire inconnu.'; }
        if (mb_strlen($v['arret_souhaite']) > 150) { $erreurs[] = "L'arrêt souhaité est trop long (150 caractères maximum)."; }
        if (mb_strlen($v['remarques']) > 500)      { $erreurs[] = 'Les remarques sont trop longues (500 caractères maximum).'; }
        if (empty($_POST['accord']))               { $erreurs[] = 'Tu dois accepter que ces informations soient utilisées pour traiter la demande.'; }

        if (!$erreurs) {
            try {
                // Même demande déjà envoyée (même e-mail, même enfant, encore en attente) : on ne la double pas
                $doublon = $pdo->prepare("SELECT reference FROM preinscriptions WHERE parent_email = ? AND eleve_nom = ? AND eleve_prenom = ? AND date_naissance = ? AND statut IN ('nouvelle','en_cours') LIMIT 1");
                $doublon->execute([$v['parent_email'], $v['eleve_nom'], $v['eleve_prenom'], $v['date_naissance']]);
                $ref = $doublon->fetchColumn();

                if (!$ref) {
                    $pdo->prepare('INSERT INTO preinscriptions (parent_nom, parent_prenom, parent_lien, parent_email, parent_telephone, adresse, eleve_nom, eleve_prenom, date_naissance, classe_id, itineraire_id, arret_souhaite, remarques, ip, date_creation)
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())')
                        ->execute([$v['parent_nom'], $v['parent_prenom'], $v['parent_lien'], $v['parent_email'], $v['parent_telephone'],
                                   $v['adresse'] ?: null, $v['eleve_nom'], $v['eleve_prenom'], $v['date_naissance'], $classeId,
                                   $itinId ?: null, $v['arret_souhaite'] ?: null, $v['remarques'] ?: null, ip_client()]);
                    $id  = (int) $pdo->lastInsertId();
                    $ref = 'PRE-' . date('Y') . '-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
                    $pdo->prepare('UPDATE preinscriptions SET reference = ? WHERE id = ?')->execute([$ref, $id]);
                }
                noter_envoi('preinscription');
                $_SESSION['pre_ok'] = ['ref' => $ref, 'prenom' => $v['eleve_prenom'], 'email' => $v['parent_email']];
                header('Location: preinscription.php?envoyee=1');   // évite le double envoi si on recharge la page
                exit;
            } catch (Throwable $e) {
                $erreurs[] = "Ta demande n'a pas pu être enregistrée. Réessaie dans un instant ou contacte-nous.";
            }
        }
    }
}

// Page de confirmation
$ok = isset($_GET['envoyee']) ? ($_SESSION['pre_ok'] ?? null) : null;

site_haut('Préinscription en ligne', 'preinscription', "Préinscrivez votre enfant au transport scolaire en quelques minutes.");
?>
<section class="hero hero-court">
    <div class="conteneur hero-int">
        <div class="fil"><a href="accueil.php">Accueil</a> › Préinscription</div>
        <div class="hero-texte">
            <h1>Préinscrire <em>mon enfant</em></h1>
            <p class="chapo">Remplissez ce formulaire : l'administration étudie votre demande et vous contacte pour confirmer l'itinéraire et créer votre compte.</p>
        </div>
    </div>
</section>

<section class="section">
    <div class="conteneur">
<?php if ($ok): ?>
        <div class="succes">
            <div class="rond"><?= ico('coche') ?></div>
            <h2>Demande bien reçue !</h2>
            <p>La préinscription de <b><?= h($ok['prenom']) ?></b> a été enregistrée. Conservez votre numéro de demande :</p>
            <div class="reference"><?= h($ok['ref']) ?></div>
            <p>L'administration vous contactera à l'adresse <b><?= h($ok['email']) ?></b> ou par téléphone pour la suite.</p>
            <div class="hero-actions">
                <a class="btn btn-primaire" href="accueil.php">Retour à l'accueil</a>
                <a class="btn btn-contour" href="preinscription.php">Inscrire un autre enfant</a>
            </div>
        </div>
<?php else: ?>
        <div class="page-form">
            <form class="formulaire" method="post" action="preinscription.php" autocomplete="on" novalidate>
                <?php if ($erreurs): ?>
                    <div class="alerte err" role="alert"><?= ico('attention') ?>
                        <div>Merci de corriger :<ul><?php foreach ($erreurs as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div></div>
                <?php endif; ?>
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                <div class="piege" aria-hidden="true"><label>Ne pas remplir<input type="text" name="site_web" tabindex="-1" autocomplete="off"></label></div>

                <fieldset>
                    <legend><span class="num">1</span> Le parent ou tuteur</legend>
                    <p class="aide-section">Ces informations serviront à vous contacter et à créer votre compte parent.</p>
                    <div class="grille-form">
                        <div class="champ"><label for="pNom">Nom <span class="req">*</span></label>
                            <input id="pNom" name="parent_nom" required maxlength="100" autocomplete="family-name" value="<?= h($v['parent_nom']) ?>"></div>
                        <div class="champ"><label for="pPrenom">Prénom <span class="req">*</span></label>
                            <input id="pPrenom" name="parent_prenom" required maxlength="100" autocomplete="given-name" value="<?= h($v['parent_prenom']) ?>"></div>
                        <div class="champ"><label for="pLien">Lien avec l'enfant <span class="req">*</span></label>
                            <select id="pLien" name="parent_lien" required>
                                <option value="mere"   <?= $v['parent_lien'] === 'mere' ? 'selected' : '' ?>>Mère</option>
                                <option value="pere"   <?= $v['parent_lien'] === 'pere' ? 'selected' : '' ?>>Père</option>
                                <option value="tuteur" <?= $v['parent_lien'] === 'tuteur' ? 'selected' : '' ?>>Tuteur / tutrice</option>
                            </select></div>
                        <div class="champ"><label for="pTel">Téléphone <span class="req">*</span></label>
                            <input id="pTel" name="parent_telephone" type="tel" required maxlength="30" autocomplete="tel" placeholder="+253 77 00 00 00" value="<?= h($v['parent_telephone']) ?>"></div>
                        <div class="champ large"><label for="pEmail">E-mail <span class="req">*</span></label>
                            <input id="pEmail" name="parent_email" type="email" required maxlength="150" autocomplete="email" placeholder="exemple@gmail.com" value="<?= h($v['parent_email']) ?>">
                            <small>C'est avec cet e-mail que vous vous connecterez.</small></div>
                        <div class="champ large"><label for="pAdresse">Adresse (quartier)</label>
                            <input id="pAdresse" name="adresse" maxlength="255" autocomplete="street-address" placeholder="Ex. : Balbala, cité Hodan" value="<?= h($v['adresse']) ?>"></div>
                    </div>
                </fieldset>

                <fieldset>
                    <legend><span class="num">2</span> L'enfant</legend>
                    <p class="aide-section">Un formulaire par enfant.</p>
                    <div class="grille-form">
                        <div class="champ"><label for="eNom">Nom <span class="req">*</span></label>
                            <input id="eNom" name="eleve_nom" required maxlength="100" value="<?= h($v['eleve_nom']) ?>"></div>
                        <div class="champ"><label for="ePrenom">Prénom <span class="req">*</span></label>
                            <input id="ePrenom" name="eleve_prenom" required maxlength="100" value="<?= h($v['eleve_prenom']) ?>"></div>
                        <div class="champ"><label for="eDate">Date de naissance <span class="req">*</span></label>
                            <input id="eDate" name="date_naissance" type="date" required max="<?= date('Y-m-d') ?>" value="<?= h($v['date_naissance']) ?>"></div>
                        <div class="champ"><label for="eClasse">Classe <span class="req">*</span></label>
                            <select id="eClasse" name="classe_id" required>
                                <option value="">Choisir une classe…</option>
                                <?php foreach ($classes as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>" <?= (string) $v['classe_id'] === (string) $c['id'] ? 'selected' : '' ?>><?= h($c['nom']) ?></option>
                                <?php endforeach; ?>
                            </select></div>
                    </div>
                </fieldset>

                <fieldset>
                    <legend><span class="num">3</span> Le transport</legend>
                    <p class="aide-section">Indiquez ce que vous souhaitez : l'administration confirmera l'itinéraire et l'arrêt.</p>
                    <div class="grille-form">
                        <div class="champ"><label for="tItin">Itinéraire souhaité</label>
                            <select id="tItin" name="itineraire_id">
                                <option value="">Je ne sais pas</option>
                                <?php foreach ($itineraires as $it): ?>
                                    <option value="<?= (int) $it['id'] ?>" <?= (string) $v['itineraire_id'] === (string) $it['id'] ? 'selected' : '' ?>><?= h($it['nom']) ?></option>
                                <?php endforeach; ?>
                            </select></div>
                        <div class="champ"><label for="tArret">Arrêt le plus proche</label>
                            <input id="tArret" name="arret_souhaite" maxlength="150" placeholder="Ex. : devant le marché" value="<?= h($v['arret_souhaite']) ?>"></div>
                        <div class="champ large"><label for="tRem">Remarques</label>
                            <textarea id="tRem" name="remarques" maxlength="500" placeholder="Allergie, besoin particulier, frère ou sœur à inscrire aussi…" style="min-height:100px"><?= h($v['remarques']) ?></textarea></div>
                    </div>
                </fieldset>

                <label class="case"><input type="checkbox" name="accord" value="1" <?= !empty($_POST['accord']) ? 'checked' : '' ?>>
                    <span>J'accepte que ces informations soient utilisées uniquement pour traiter ma demande de transport scolaire.</span></label>
                <button class="btn btn-primaire btn-gros btn-plein" type="submit">Envoyer ma préinscription <?= ico('fleche') ?></button>
            </form>

            <aside class="lateral">
                <div class="boite nuit">
                    <h3>Et après ?</h3>
                    <ol class="liste-etapes">
                        <li>Vous recevez un numéro de demande.</li>
                        <li>L'administration étudie la demande.</li>
                        <li>Elle vous contacte pour confirmer l'itinéraire et le tarif.</li>
                        <li>Votre compte parent est créé : vous pouvez suivre le bus.</li>
                    </ol>
                </div>
                <div class="boite">
                    <h3>Tarif</h3>
                    <p style="margin:0"><?= h(SITE['tarif']) ?>, payable en ligne.</p>
                </div>
                <div class="boite">
                    <h3>Besoin d'aide ?</h3>
                    <ul class="contacts">
                        <li><div class="pic bleu"><?= ico('tel') ?></div><div><b>Téléphone</b><a href="tel:<?= h(preg_replace('/[^+0-9]/', '', SITE['telephone'])) ?>"><?= h(SITE['telephone']) ?></a></div></li>
                        <li><div class="pic turquoise"><?= ico('courriel') ?></div><div><b>E-mail</b><a href="mailto:<?= h(SITE['email']) ?>"><?= h(SITE['email']) ?></a></div></li>
                    </ul>
                </div>
            </aside>
        </div>
<?php endif; ?>
    </div>
</section>
<?php site_bas();
