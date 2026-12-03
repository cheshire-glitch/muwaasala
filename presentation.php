<?php
// presentation.php — Présentation du service de transport scolaire
require_once 'site_commun.php';
site_haut('Présentation', 'presentation', "Découvrez le service de transport scolaire : mission, fonctionnement, trois espaces dédiés et questions fréquentes.");
?>
<section class="hero hero-court">
    <div class="conteneur hero-int">
        <div class="fil"><a href="accueil.php">Accueil</a> › Présentation</div>
        <div class="hero-texte">
            <span class="etiquette">Gestion du transport scolaire</span>
            <h1>Présentation du service</h1>
            <p class="chapo">Emmener chaque élève à l'école et le ramener chez lui en sécurité, en gardant les familles informées à chaque étape.</p>
        </div>
    </div>
</section>

<section class="section">
    <div class="conteneur">
        <div class="duo">
            <div>
                <span class="sur-titre">Notre mission</span>
                <h3>Un transport transparent pour toute la communauté</h3>
                <p>L'application relie l'administration, les chauffeurs et les parents. Le trajet de chaque élève est suivi de l'arrêt jusqu'à l'école, et les familles savent à tout moment où il en est.</p>
                <ul class="coches">
                    <li>Trajets aller (domicile → école) et retour (école → domicile)</li>
                    <li>Appel des élèves à chaque arrêt</li>
                    <li>Messagerie et paiement en ligne intégrés</li>
                </ul>
                <p style="margin-top:20px"><a class="btn btn-primaire" href="services.php">Voir nos services</a></p>
            </div>
            <div class="duo-visuel"><div class="illu-bus" role="img" aria-label="Un bus scolaire relie les arrêts jusqu'à l'école">
                <svg viewBox="0 0 480 340" fill="none">
                    <path d="M40 260 C 140 260, 140 120, 240 120 S 360 230, 440 90" style="stroke:rgba(255,255,255,.2)" stroke-width="16" stroke-linecap="round"/>
                    <path d="M40 260 C 140 260, 140 120, 240 120 S 330 205, 352 196" style="stroke:var(--accent-vif)" stroke-width="5" stroke-linecap="round" stroke-dasharray="2 12"/>
                    <circle cx="40" cy="260" r="12" style="fill:var(--accent-vif)"/><circle cx="240" cy="120" r="12" style="fill:var(--accent-vif)"/>
                    <rect x="300" y="160" width="104" height="70" rx="16" fill="#fff"/>
                    <rect x="314" y="174" width="34" height="22" rx="5" style="fill:var(--primaire-clair-2)"/><rect x="356" y="174" width="34" height="22" rx="5" style="fill:var(--primaire-clair-2)"/>
                    <path d="M300 206h104" style="stroke:var(--primaire)" stroke-width="3"/>
                    <circle cx="324" cy="232" r="10" style="fill:var(--nuit)"/><circle cx="380" cy="232" r="10" style="fill:var(--nuit)"/>
                    <rect x="404" y="44" width="64" height="64" rx="18" fill="#fff"/>
                    <path d="M420 94V70l16-12 16 12v24M430 94V82h12v12" style="stroke:var(--primaire)" stroke-width="3" stroke-linejoin="round"/>
                </svg></div></div>
        </div>
    </div>
</section>

<section class="section section-blanche">
    <div class="conteneur">
        <div class="section-tete">
            <span class="sur-titre">Trois espaces</span>
            <h2>Un accès adapté à chaque rôle</h2>
            <p>Chacun se connecte avec son e-mail et son mot de passe, et arrive directement sur son tableau de bord.</p>
        </div>
        <div class="espaces">
            <div class="espace"><div class="espace-tete parent"><?= ico('parents') ?><h3>Espace parent</h3></div>
                <ul><li>Suivi du bus de chaque enfant</li><li>Messages au chauffeur</li><li>Factures, paiements et réclamations</li></ul></div>
            <div class="espace"><div class="espace-tete chauffeur"><?= ico('volant') ?><h3>Espace chauffeur</h3></div>
                <ul><li>Trajet du jour et liste des arrêts</li><li>Appel des élèves, montée et descente</li><li>Disponibilité et messages des parents</li></ul></div>
            <div class="espace"><div class="espace-tete admin"><?= ico('tableau') ?><h3>Administration</h3></div>
                <ul><li>Élèves, parents, chauffeurs, bus et itinéraires</li><li>Planification des trajets</li><li>Tableau de bord financier</li></ul></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="conteneur">
        <div class="section-tete"><span class="sur-titre">Vos questions</span><h2>Questions fréquentes</h2></div>
        <div class="faq">
            <details><summary>Comment inscrire mon enfant ?</summary>
                <p>Remplissez la <a href="preinscription.php">préinscription en ligne</a>. L'administration étudie la demande, attribue un itinéraire et un arrêt, puis vous envoie vos identifiants.</p></details>
            <details><summary>Combien coûte le transport ?</summary>
                <p><?= h(SITE['tarif']) ?>. Une facture est générée chaque mois et se règle en ligne.</p></details>
            <details><summary>Comment payer ?</summary>
                <p>Depuis votre espace parent : Waafi, D-Money, CAC Pay, carte ou espèces. Le service financier vérifie le paiement, puis la facture passe en « payée ».</p></details>
            <details><summary>Que se passe-t-il si le chauffeur est absent ?</summary>
                <p>Vous pouvez faire une réclamation depuis votre espace. Le remboursement est calculé au prorata des jours d'absence (montant ÷ 30 × nombre de jours).</p></details>
            <details><summary>Quand puis-je voir le bus de mon enfant ?</summary>
                <p>Pendant le trajet uniquement : dès que le chauffeur le démarre, jusqu'à l'arrivée.</p></details>
            <details><summary>J'ai oublié mon mot de passe.</summary>
                <p><a href="contact.php">Contactez l'administration</a> : elle réinitialise votre accès.</p></details>
        </div>
    </div>
</section>

<section class="section" style="padding-top:0">
    <div class="conteneur">
        <div class="cta">
            <div><h2>Rejoignez le service</h2><p>La préinscription prend quelques minutes et n'engage à rien.</p></div>
            <a class="btn btn-gros" href="preinscription.php">Préinscription en ligne</a>
        </div>
    </div>
</section>
<?php site_bas();
