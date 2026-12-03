<?php
// itineraires.php — Les itinéraires des bus (lus dans la base : itineraires + arrets)
require_once 'site_commun.php';
$itineraires = requete_sure($pdo, 'SELECT id, nom FROM itineraires ORDER BY nom');
$arrets = [];
foreach (requete_sure($pdo, 'SELECT itineraire_id, nom FROM arrets ORDER BY itineraire_id, ordre') as $a) { $arrets[$a['itineraire_id']][] = $a['nom']; }

site_haut('Itinéraires', 'itineraires', "Les itinéraires et les arrêts de nos bus scolaires.");
?>
<section class="hero hero-court">
    <div class="conteneur hero-int">
        <div class="fil"><a href="accueil.php">Accueil</a> › Itinéraires</div>
        <div class="hero-texte">
            <h1>Nos itinéraires</h1>
            <p class="chapo">Où circulent nos bus, et à quels arrêts votre enfant peut monter et descendre.</p>
        </div>
    </div>
</section>

<section class="section">
    <div class="conteneur">
        <?php if (!$itineraires): ?>
            <div class="section-tete"><h2>Les itinéraires arrivent bientôt</h2>
                <p>Indiquez votre quartier dans la préinscription : nous étudierons la demande.</p></div>
        <?php else: ?>
        <div class="itineraires" style="grid-template-columns:repeat(auto-fill,minmax(300px,1fr))">
            <?php foreach ($itineraires as $it): $liste = $arrets[$it['id']] ?? []; ?>
                <div class="itin" style="flex-direction:column">
                    <div style="display:flex;gap:14px;align-items:center"><div class="pic bleu"><?= ico('bus') ?></div>
                        <div><b><?= h($it['nom']) ?></b><small><?= count($liste) ?> arrêt<?= count($liste) > 1 ? 's' : '' ?></small></div></div>
                    <?php if ($liste): ?><ul class="puces" style="margin-top:12px"><?php foreach ($liste as $n): ?><li><?= h($n) ?></li><?php endforeach; ?></ul><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <p style="text-align:center;margin:40px 0 0">Votre quartier n'est pas dans la liste ? <a href="preinscription.php">Indiquez-le dans la préinscription</a>.</p>
    </div>
</section>
<?php site_bas();
