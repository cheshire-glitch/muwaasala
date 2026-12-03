<?php
// contact.php — Page publique « Contact » : le message est enregistré dans la table messages_contact
// et apparaît dans l'espace admin (tableau de bord + page « Messages »).
// Aucune connexion nécessaire pour écrire un message. Même design que le reste du site public (site_commun.php).
require_once 'site_commun.php';   // sécurité, $pdo (ou null), h(), ico(), site_haut(), site_bas()

if (empty($_SESSION['csrf_contact'])) { $_SESSION['csrf_contact'] = bin2hex(random_bytes(16)); }

$erreur = '';
$ok     = isset($_GET['envoye']);
$v      = ['nom' => '', 'email' => '', 'sujet' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) { $v[$k] = trim((string) ($_POST[$k] ?? '')); }

    if (!hash_equals($_SESSION['csrf_contact'], (string) ($_POST['csrf'] ?? ''))) {
        $erreur = 'La page a expiré : rechargez-la puis réessayez.';
    } elseif (($_POST['site_web'] ?? '') !== '') {
        // Champ piège invisible rempli par les robots : on fait semblant que tout va bien
        header('Location: contact.php?envoye=1'); exit;
    } elseif ($v['nom'] === '' || $v['email'] === '' || $v['message'] === '') {
        $erreur = 'Le nom, l\'e-mail et le message sont obligatoires.';
    } elseif (mb_strlen($v['nom']) > 100) {
        $erreur = 'Le nom est trop long (100 caractères maximum).';
    } elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($v['email']) > 150) {
        $erreur = 'Cette adresse e-mail n\'est pas valide.';
    } elseif (mb_strlen($v['sujet']) > 150) {
        $erreur = 'Le sujet est trop long (150 caractères maximum).';
    } elseif (mb_strlen($v['message']) < 5 || mb_strlen($v['message']) > 5000) {
        $erreur = 'Le message doit faire entre 5 et 5000 caractères.';
    } elseif (time() - (int) ($_SESSION['dernier_contact'] ?? 0) < 20) {
        $erreur = 'Patientez quelques secondes avant d\'envoyer un autre message.';
    } else {
        try {
            if (!$pdo) { throw new PDOException('base indisponible'); }
            // lu vaut 0 par défaut ; la date est écrite ici (la table créée par 11_site_public.sql n'a pas de valeur par défaut)
            // Sujet vide = '' (et non NULL) : fonctionne avec les deux versions de la table.
            $pdo->prepare('INSERT INTO messages_contact (nom, email, sujet, message, date_envoi) VALUES (?, ?, ?, ?, NOW())')
                ->execute([$v['nom'], $v['email'], $v['sujet'], $v['message']]);
            $_SESSION['dernier_contact'] = time();
            $_SESSION['csrf_contact'] = bin2hex(random_bytes(16));
            header('Location: contact.php?envoye=1');   // évite le renvoi du formulaire en actualisant la page
            exit;
        } catch (PDOException $e) {
            error_log('contact.php : ' . $e->getMessage());
            // Cause la plus fréquente : la table n'existe pas encore → exécuter sql/10_messages_contact_matricule.sql
            $erreur = 'Votre message n\'a pas pu être enregistré. Réessayez dans un instant.';
        }
    }
}
site_haut('Contact', 'contact', "Une question sur le transport scolaire ? Écrivez à l'administration.");
?>
<section class="hero hero-court">
    <div class="conteneur hero-int">
        <div class="fil"><a href="accueil.php">Accueil</a> › Contact</div>
        <div class="hero-texte">
            <h1>Contactez-<em>nous</em></h1>
            <p class="chapo">Une question, un problème ? Écrivez-nous : l'administration vous répond par e-mail, en général sous 24 heures ouvrées.</p>
        </div>
    </div>
</section>

<section class="section">
    <div class="conteneur">
        <div class="page-form">
            <form class="formulaire" method="post" action="contact.php" autocomplete="on">
                <?php if ($ok): ?>
                    <div class="alerte ok" role="status"><?= ico('coche') ?><span>Message envoyé ! Merci, nous vous répondrons très vite.</span></div>
                <?php endif; ?>
                <?php if ($erreur): ?>
                    <div class="alerte err" role="alert"><?= ico('attention') ?><span><?= h($erreur) ?></span></div>
                <?php endif; ?>
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf_contact']) ?>">
                <div class="piege" aria-hidden="true"><label>Ne pas remplir <input name="site_web" tabindex="-1" autocomplete="off"></label></div>

                <fieldset>
                    <legend><span class="num"><?= ico('chat') ?></span> Votre message</legend>
                    <p class="aide-section">Les champs marqués d'un <span class="req">*</span> sont obligatoires.</p>
                    <div class="grille-form">
                        <div class="champ"><label for="nom">Nom <span class="req">*</span></label>
                            <input id="nom" name="nom" required maxlength="100" autocomplete="name" value="<?= h($v['nom']) ?>"></div>
                        <div class="champ"><label for="email">E-mail <span class="req">*</span></label>
                            <input id="email" name="email" type="email" required maxlength="150" autocomplete="email" placeholder="exemple@gmail.com" value="<?= h($v['email']) ?>"></div>
                        <div class="champ large"><label for="sujet">Sujet</label>
                            <input id="sujet" name="sujet" maxlength="150" placeholder="Ex. : changement d'arrêt, facture, horaires…" value="<?= h($v['sujet']) ?>"></div>
                        <div class="champ large"><label for="message">Message <span class="req">*</span></label>
                            <textarea id="message" name="message" required minlength="5" maxlength="5000"><?= h($v['message']) ?></textarea>
                            <small class="compteur" id="compteur">0 / 5000</small></div>
                    </div>
                </fieldset>
                <button type="submit" class="btn btn-primaire btn-gros btn-plein"><?= ico('fleche') ?> Envoyer le message</button>
            </form>

            <aside class="lateral">
                <div class="boite">
                    <h3>Nous joindre</h3>
                    <ul class="contacts">
                        <li><div class="pic bleu"><?= ico('tel') ?></div><div><b>Téléphone</b><a href="tel:<?= h(preg_replace('/[^+0-9]/', '', SITE['telephone'])) ?>"><?= h(SITE['telephone']) ?></a></div></li>
                        <li><div class="pic turquoise"><?= ico('courriel') ?></div><div><b>E-mail</b><a href="mailto:<?= h(SITE['email']) ?>"><?= h(SITE['email']) ?></a></div></li>
                        <li><div class="pic orange"><?= ico('horloge') ?></div><div><b>Horaires</b><span><?= h(SITE['horaires']) ?></span></div></li>
                        <li><div class="pic violet"><?= ico('pin') ?></div><div><b>Adresse</b><span><?= h(SITE['adresse']) ?></span></div></li>
                    </ul>
                </div>
                <div class="boite nuit">
                    <h3>Votre enfant n'est pas encore inscrit ?</h3>
                    <p>Faites la préinscription en ligne : c'est rapide et vous recevez un numéro de demande.</p>
                    <a class="btn btn-clair" href="preinscription.php">Préinscription en ligne <?= ico('fleche') ?></a>
                </div>
            </aside>
        </div>
    </div>
</section>
<script>
    // Compteur de caractères du message
    const zone = document.getElementById('message'), compteur = document.getElementById('compteur');
    const majCompteur = () => { compteur.textContent = zone.value.length + ' / 5000'; };
    zone.addEventListener('input', majCompteur); majCompteur();
</script>
<?php site_bas();
