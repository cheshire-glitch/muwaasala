<?php
// services.php — Nos services : suivi du bus, appel, messagerie, paiement
require_once 'site_commun.php';

site_haut('Nos services', 'services', "Suivi du bus en direct, appel des élèves, messagerie avec le chauffeur et paiement en ligne.");
?>
<section class="hero hero-court">
    <div class="conteneur hero-int">
        <div class="fil"><a href="accueil.php">Accueil</a> › Nos services</div>
        <div class="hero-texte">
            <h1>Nos services</h1>
            <p class="chapo">Suivi du bus, appel des élèves, messagerie et paiement en ligne : tout pour la sérénité des familles.</p>
        </div>
    </div>
</section>

<section class="section section-blanche">
    <div class="conteneur">
        <div class="section-tete">
            <span class="sur-titre">Ce que fait l'application</span>
            <h2>Un bus suivi, des parents rassurés</h2>
            <p>Une application dédiée relie les parents, les chauffeurs et l'administration.</p>
        </div>

        <div class="duo">
            <div>
                <h3>Savoir où est le bus, à tout moment du trajet</h3>
                <p>Dès que le chauffeur démarre le trajet, le parent voit la progression du bus arrêt par arrêt. Hors trajet, aucune position n'est affichée.</p>
                <ul class="coches">
                    <li>Prochain arrêt, actualisé toutes les 10 secondes</li>
                    <li>Statut de chaque enfant : en attente, monté, arrivé</li>
                    <li>Trajets aller (domicile → école) et retour (école → domicile)</li>
                </ul>
            </div>
            <div class="duo-visuel">
                <div class="maquette" aria-hidden="true">
                    <div class="maq-titre"><span>Trajet aller · Ligne 1</span><span class="pastille">En cours</span></div>
                    <ul class="ligne-arrets">
                        <li class="fait">Premier arrêt<small>Passé</small></li>
                        <li class="fait">Deuxième arrêt<small>Passé</small></li>
                        <li class="ici">Troisième arrêt<small>Le bus est ici · Prochain arrêt</small></li>
                        <li>École<small>Arrivée</small></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="duo inverse">
            <div>
                <h3>Chaque montée et chaque descente est pointée</h3>
                <p>Le chauffeur fait l'appel depuis son téléphone : l'école et les parents savent immédiatement qui est dans le bus.</p>
                <ul class="coches">
                    <li>Un geste par élève : monté, puis descendu</li>
                    <li>Photo de l'élève pour une identification sûre</li>
                    <li>Historique des présences conservé</li>
                </ul>
            </div>
            <div class="duo-visuel">
                <div class="maquette" aria-hidden="true">
                    <div class="maq-titre"><span>Appel · Arrêt 3</span><span class="pastille bleu">3 / 4 montés</span></div>
                    <div class="appel-ligne"><span class="avatar" style="background:var(--primaire)">E1</span><b style="flex:1">Élève 1</b><span class="pastille">✓ Monté</span></div>
                    <div class="appel-ligne"><span class="avatar" style="background:var(--accent)">E2</span><b style="flex:1">Élève 2</b><span class="pastille">✓ Monté</span></div>
                    <div class="appel-ligne"><span class="avatar" style="background:#7c3aed">E3</span><b style="flex:1">Élève 3</b><span class="pastille">✓ Monté</span></div>
                    <div class="appel-ligne"><span class="avatar" style="background:#db2777">E4</span><b style="flex:1">Élève 4</b><span class="pastille orange">En attente</span></div>
                </div>
            </div>
        </div>

        <div class="duo">
            <div>
                <h3>Parler au chauffeur sans partager son numéro</h3>
                <p>Parents et chauffeur échangent dans l'application : un retard, une absence, un changement d'arrêt.</p>
                <ul class="coches">
                    <li>Messages liés au trajet concerné</li>
                    <li>Aucun numéro de téléphone personnel échangé</li>
                    <li>Messages lus / non lus</li>
                </ul>
            </div>
            <div class="duo-visuel">
                <div class="maquette" aria-hidden="true">
                    <div class="maq-titre"><span>Conversation · Chauffeur</span></div>
                    <div class="bulle recu">Bonjour, le bus aura 5 minutes de retard ce matin.<small>6h48</small></div>
                    <div class="bulle envoye">Merci de me prévenir ! Mon fils sera à l'arrêt.<small>6h50</small></div>
                </div>
            </div>
        </div>

        <div class="duo inverse">
            <div>
                <h3>Des factures claires, un paiement simple</h3>
                <p>Chaque mois, une facture par élève. Le parent la règle en ligne et conserve son reçu.</p>
                <ul class="coches">
                    <li>Paiement par <b>Waafi</b>, <b>D-Money</b>, <b>CAC Pay</b>, carte ou espèces</li>
                    <li>Statut de chaque facture : payée, impayée, à vérifier</li>
                    <li>Remboursement au prorata si le chauffeur est absent</li>
                </ul>
            </div>
            <div class="duo-visuel">
                <div class="maquette" aria-hidden="true">
                    <div class="maq-titre"><span>Mes paiements</span></div>
                    <div class="rang-paiement"><div><b>Novembre</b><small>Échéance le 10</small></div><span class="pastille orange">À payer · 5 000 DJF</span></div>
                    <div class="rang-paiement"><div><b>Octobre</b><small>Payée</small></div><span class="pastille">Payée</span></div>
                    <div class="moyens"><span>Waafi</span><span>CAC Pay</span></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section" style="padding-top:0">
    <div class="conteneur">
        <div class="cta">
            <div><h2>Un service qui vous intéresse ?</h2><p>Préinscrivez votre enfant : nous vous recontactons.</p></div>
            <a class="btn btn-gros" href="preinscription.php">Préinscription en ligne</a>
        </div>
    </div>
</section>
<?php site_bas();
