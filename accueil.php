<?php
// accueil.php — Page d'accueil du site de gestion du transport scolaire
require_once 'site_commun.php';

// Chiffres réels de la base (affichés seulement s'ils existent)
$nb = fn(string $sql) => (int) (requete_sure($pdo, $sql, [], [['n' => 0]])[0]['n'] ?? 0);
$chiffres = [
    [$nb('SELECT COUNT(*) AS n FROM eleves WHERE actif = 1'), 'Élèves transportés'],
    [$nb('SELECT COUNT(*) AS n FROM itineraires'),            'Itinéraires'],
    [$nb('SELECT COUNT(*) AS n FROM vehicules'),              'Bus'],
    [$nb('SELECT COUNT(*) AS n FROM chauffeurs'),             'Chauffeurs'],
];
$afficherChiffres = $chiffres[0][0] > 0 || $chiffres[1][0] > 0;

site_haut('Accueil', 'accueil', "Transport scolaire : suivez le bus de votre enfant en direct, échangez avec le chauffeur et payez en ligne. Préinscrivez votre enfant.");
?>
<section class="hero hero-accueil">
    <div class="conteneur hero-int hero-grille">
        <div class="hero-texte">
            <span class="etiquette"><span class="point"></span> Gestion du transport scolaire</span>
            <h1>Le chemin de l'école,<br><em>en toute sérénité</em></h1>
            <p class="chapo">Une seule application pour suivre le bus de votre enfant de l'arrêt jusqu'à l'école, échanger avec le chauffeur et régler le transport en ligne.</p>
            <div class="hero-actions">
                <a class="btn btn-primaire btn-gros" href="preinscription.php">Préinscription en ligne <?= ico('fleche') ?></a>
                <a class="btn btn-contour btn-gros" href="presentation.php">Présentation du service</a>
            </div>
            <ul class="hero-atouts">
                <li><?= ico('pin') ?> Bus suivi en direct</li>
                <li><?= ico('coche') ?> Appel à chaque arrêt</li>
                <li><?= ico('billet') ?> Paiement Waafi, D-Money…</li>
            </ul>
        </div>

        <!-- Maquette de l'application parent (dessinée en HTML/CSS) -->
        <div class="hero-maquette" aria-hidden="true">
            <div class="telephone">
                <div class="tel-barre"><span class="tel-logo"><?= ico('bus') ?></span><b>Mes enfants</b></div>
                <div class="tel-bandeau"><small>Aujourd'hui</small><b>Bus en route</b><span>Arrivée à l'école vers 7 h 25</span></div>
                <div class="tel-carte">
                    <span class="tel-av">YA</span>
                    <div><b>Yasmine</b><small>Dans le bus depuis 7 h 02</small></div>
                    <span class="tel-etat">En route</span>
                </div>
                <ol class="tel-arrets">
                    <li class="fait"><b>Balbala – Carrefour</b><small>7 h 02 · montée</small></li>
                    <li class="ici"><b>Quartier 7</b><small>prochain arrêt</small></li>
                    <li><b>École</b><small>7 h 25</small></li>
                </ol>
            </div>
            <div class="bulle-flottante b1"><?= ico('coche') ?><div><b>Yasmine est montée</b><small>il y a 2 min</small></div></div>
            <div class="bulle-flottante b2"><?= ico('chat') ?><div><b>Chauffeur</b><small>« Nous arrivons à 7 h 25 »</small></div></div>
        </div>
    </div>
</section>

<?php if ($afficherChiffres): ?>
<section class="chiffres" aria-label="Le service en chiffres">
    <div class="conteneur"><div class="chiffres-grille">
        <?php foreach ($chiffres as [$n, $lib]): ?>
            <div class="chiffre"><strong><?= number_format($n, 0, ',', ' ') ?></strong><span><?= h($lib) ?></span></div>
        <?php endforeach; ?>
    </div></div>
</section>
<?php endif; ?>

<section class="section">
    <div class="conteneur">
        <div class="section-tete">
            <span class="sur-titre">Ce que vous gagnez</span>
            <h2>Un transport scolaire qui rassure les parents</h2>
            <p>Chaque trajet est suivi, chaque élève est pointé, chaque message arrive au bon endroit.</p>
        </div>
        <div class="cartes">
            <article class="carte"><div class="pic bleu"><?= ico('pin') ?></div><h3>Bus suivi en direct</h3>
                <p>Voyez où se trouve le bus et quel est le prochain arrêt. La position n'est visible que pendant le trajet.</p></article>
            <article class="carte"><div class="pic turquoise"><?= ico('coche') ?></div><h3>Montée et descente pointées</h3>
                <p>Le chauffeur coche chaque élève à la montée et à la descente : vous savez quand votre enfant est monté, et quand il est arrivé.</p></article>
            <article class="carte"><div class="pic violet"><?= ico('chat') ?></div><h3>Messagerie avec le chauffeur</h3>
                <p>Un retard, un changement d'arrêt ? Écrivez au chauffeur dans l'application, sans échanger de numéro de téléphone.</p></article>
            <article class="carte"><div class="pic orange"><?= ico('billet') ?></div><h3>Paiement en ligne</h3>
                <p>Consultez vos factures et payez par Waafi, D-Money, CAC Pay ou carte. Un reçu est disponible pour chaque paiement.</p></article>
            <article class="carte"><div class="pic rose"><?= ico('camera') ?></div><h3>Fiche élève avec photo</h3>
                <p>Classe, itinéraire, arrêt de montée et de descente : le chauffeur reconnaît chaque enfant.</p></article>
            <article class="carte"><div class="pic vert"><?= ico('bouclier') ?></div><h3>Accès sécurisé</h3>
                <p>Un parent ne voit que ses enfants, un chauffeur que son itinéraire.</p></article>
        </div>
    </div>
</section>

<section class="section section-nuit">
    <div class="conteneur">
        <div class="section-tete">
            <span class="sur-titre">Comment ça marche</span>
            <h2>Inscrit en trois étapes</h2>
            <p>Pas de papier à déposer : tout commence par un formulaire de quelques minutes.</p>
        </div>
        <div class="etapes">
            <div class="etape"><h3>Je préinscris mon enfant</h3><p>Je remplis le formulaire en ligne : mes coordonnées, l'enfant, sa classe et son quartier.</p></div>
            <div class="etape"><h3>L'administration valide</h3><p>Elle étudie la demande, choisit l'itinéraire et l'arrêt, puis crée mon compte parent.</p></div>
            <div class="etape"><h3>Je suis le trajet</h3><p>Je me connecte, je vois le bus en direct, je discute avec le chauffeur et je règle mes factures.</p></div>
        </div>
        <p style="text-align:center;margin:36px 0 0"><a class="btn btn-clair btn-gros" href="preinscription.php">Commencer la préinscription</a></p>
    </div>
</section>

<section class="section">
    <div class="conteneur">
        <div class="section-tete">
            <span class="sur-titre">Une application, trois espaces</span>
            <h2>Chacun a son tableau de bord</h2>
        </div>
        <div class="espaces">
            <div class="espace"><div class="espace-tete parent"><?= ico('parents') ?><h3>Parents</h3></div>
                <ul><li>Suivre le bus de chaque enfant</li><li>Écrire au chauffeur</li><li>Payer et télécharger les reçus</li></ul></div>
            <div class="espace"><div class="espace-tete chauffeur"><?= ico('volant') ?><h3>Chauffeurs</h3></div>
                <ul><li>Démarrer et terminer le trajet</li><li>Faire l'appel à chaque arrêt</li><li>Répondre aux parents</li></ul></div>
            <div class="espace"><div class="espace-tete admin"><?= ico('tableau') ?><h3>Administration</h3></div>
                <ul><li>Gérer élèves, parents, bus et itinéraires</li><li>Suivre les finances</li><li>Superviser tous les trajets</li></ul></div>
        </div>
    </div>
</section>

<section class="section" style="padding-top:0">
    <div class="conteneur">
        <div class="cta">
            <div><h2>Prêt à inscrire votre enfant ?</h2><p>Une question avant de vous lancer ? Notre équipe vous répond.</p></div>
            <div class="hero-actions">
                <a class="btn btn-gros" href="preinscription.php">Préinscription en ligne</a>
                <a class="btn btn-contour btn-gros" href="contact.php">Nous contacter</a>
            </div>
        </div>
    </div>
</section>
<?php site_bas();
