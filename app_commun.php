<?php
// app_commun.php — Éléments d'affichage communs aux espaces PARENT et CHAUFFEUR (pensés pour le téléphone) :
// icônes, barre du haut avec onglets (en bas de l'écran sur téléphone), avatar.
// Chargé par espace_parent.php et espace_chauffeur.php. Ne contient aucune requête ni logique métier.
if (defined('APP_COMMUN_CHARGE')) { return; }
define('APP_COMMUN_CHARGE', true);

// Icônes vectorielles (aucun fichier externe)
function ico_app(string $nom): string {
    $d = [
        'bus'      => '<rect x="4" y="3" width="16" height="15" rx="3"/><path d="M4 11h16M8 18v2M16 18v2"/><circle cx="8" cy="14.5" r="1"/><circle cx="16" cy="14.5" r="1"/>',
        'maison'   => '<path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
        'enfants'  => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.4-5.5 6.5-5.5s5.7 2 6.5 5.5"/><circle cx="17" cy="9" r="2.5"/><path d="M17 14.5c2.4 0 4 1.6 4.5 4.5"/>',
        'carte'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h3"/>',
        'alerte'   => '<path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4M12 17h.01"/>',
        'sortie'   => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l-5-5 5-5M5 12h11"/>',
        'pin'      => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'ecole'    => '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/>',
        'chat'     => '<path d="M4 5h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1h-9l-5 4v-4H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z"/><path d="M8 10h8M8 13h5"/>',
        'suivre'   => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/><circle cx="12" cy="12" r="8"/>',
        'cloche'   => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'calendrier'=> '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'fleche'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'retour'   => '<path d="M15 6l-6 6 6 6"/>',
        'piece'    => '<circle cx="12" cy="12" r="9"/><path d="M14.5 9.2c-.6-.8-1.5-1.2-2.6-1.2-1.6 0-2.7.9-2.7 2s.9 1.7 2.8 2 2.8.9 2.8 2-1.1 2-2.8 2c-1.2 0-2.2-.5-2.8-1.3M12 6v2M12 16v2"/>',
        'volant'   => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.5"/><path d="M12 3v6.5M4.5 15l5.3-1.7M19.5 15l-5.3-1.7"/>',
        'horloge'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    ][$nom] ?? '';
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

// Barre du haut de l'application.
//   $espace  : 'parent' ou 'chauffeur'
//   $onglets : [[url, icône, texte], ...]  (affichés dans la barre sur ordinateur, en bas de l'écran sur téléphone)
//   $actif   : url de l'onglet en cours ; $nom : nom de la personne connectée
//   $retour  : url du bouton « retour » (pages de détail), ou ''
// Le bouton « Messages » est ajouté automatiquement par js_messagerie() juste avant .deconnexion.
function barre_app(string $espace, array $onglets, string $actif, string $nom, string $retour = ''): void {
    $ini = '';
    foreach (preg_split('/\s+/', trim($nom)) as $mot) { if ($mot !== '' && mb_strlen($ini) < 2) { $ini .= mb_strtoupper(mb_substr($mot, 0, 1)); } }
    $e = fn($t) => htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); ?>
    <header class="barre">
        <?php if ($retour): ?>
            <a class="retour" href="<?= $e($retour) ?>" aria-label="Retour"><?= ico_app('retour') ?></a>
        <?php endif; ?>
        <a class="app-marque" href="<?= $e($onglets[0][0] ?? '#') ?>">
            <span class="logo"><?= ico_app('bus') ?></span>
            <span class="app-marque-texte"><b>Transport <em>Scolaire</em></b><small>Espace <?= $espace === 'parent' ? 'parent' : 'chauffeur' ?></small></span>
        </a>
        <?php if (count($onglets) > 1): ?>
        <nav class="onglets-app" aria-label="Navigation de l'espace <?= $e($espace) ?>">
            <?php foreach ($onglets as [$url, $ico, $texte]): ?>
                <a href="<?= $e($url) ?>" class="<?= $url === $actif ? 'actif' : '' ?>" <?= $url === $actif ? 'aria-current="page"' : '' ?>><?= ico_app($ico) ?><span><?= $e($texte) ?></span></a>
            <?php endforeach; ?>
        </nav>
        <?php else: ?><span class="app-espace"></span><?php endif; ?>
        <span class="app-moi" title="<?= $e($nom) ?>"><span class="app-ini"><?= $e($ini ?: '?') ?></span><span class="app-nom"><?= $e($nom) ?></span></span>
        <a class="deconnexion" href="logout.php" title="Se déconnecter" aria-label="Se déconnecter"><?= ico_app('sortie') ?></a>
    </header>
<?php }

// Bandeau de titre des pages de l'application ($variante : '' ou 'rouge')
function tete_app(string $titre, string $sous, string $ico, string $variante = ''): void {
    $e = fn($t) => htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); ?>
    <section class="tete-app <?= $e($variante) ?>">
        <span class="tete-ico"><?= ico_app($ico) ?></span>
        <div><h1><?= $e($titre) ?></h1><p><?= $e($sous) ?></p></div>
    </section>
<?php }


// Ancien style_chauffeur.css — espaces parent et chauffeur
function css_app(): void { ?>
<style>
/* =========================================================
   style_chauffeur.css — Espace chauffeur (pensé pour le téléphone)
   ========================================================= */
:root { --rayon: 16px; }   /* les couleurs viennent de theme.css */
* { box-sizing: border-box; }
body { margin: 0; font-family: var(--police); background: var(--fond); color: var(--texte); font-size: 15px; -webkit-tap-highlight-color: transparent; }
a { color: inherit; }

/* Barre du haut */
.barre { position: sticky; top: 0; z-index: 10; display: flex; align-items: center; gap: 12px; padding: 12px 16px; color: #fff; background: linear-gradient(90deg, var(--nuit), var(--nuit-2)); box-shadow: 0 2px 10px rgba(0,0,0,.15); }
.logo { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, var(--accent), var(--primaire)); font-size: 20px; flex: none; }
.retour { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; background: rgba(255,255,255,.12); text-decoration: none; font-size: 28px; line-height: 1; flex: none; }
.barre-titre { min-width: 0; flex: 1; }
.barre-titre b { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-size: 16px; }
.barre-titre small { color: var(--nuit-texte-2); font-size: 12px; }
.deconnexion { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; text-decoration: none; color: #fca5a5; font-size: 20px; background: rgba(255,255,255,.08); flex: none; }

.contenu { max-width: 720px; margin: 0 auto; padding: 16px 16px 40px; }
h1 { margin: 0; font-size: 22px; }
h2 { margin: 26px 0 10px; font-size: 13px; text-transform: uppercase; letter-spacing: 1px; color: var(--texte-3); }
h3 { margin: 14px 0 8px; font-size: 13px; color: var(--texte-2); }
.bonjour p { margin: 4px 0 0; color: var(--texte-2); }
.vide, .note { color: var(--texte-2); background: #fff; border: 1px dashed var(--bord); border-radius: 12px; padding: 14px; text-align: center; margin: 8px 0; }
.note { border-style: solid; background: #f8fafc; }

/* Messages */
.alerte { padding: 12px 14px; border-radius: 12px; margin: 12px 0; font-weight: 600; border: 1px solid; transition: opacity .4s; }
.alerte.ok { background: var(--vert-fond); color: #065f46; border-color: #a7f3d0; }
.alerte.err { background: var(--rouge-fond); color: #991b1b; border-color: #fecaca; }
.alerte.avert { background: var(--orange-fond); color: #92400e; border-color: #fde68a; }

/* Carte du prochain trajet */
.carte-principale { display: block; margin-top: 18px; padding: 20px; border-radius: 18px; text-decoration: none; color: #fff; background: linear-gradient(135deg, var(--primaire), var(--accent)); box-shadow: 0 10px 28px color-mix(in srgb, var(--primaire) 28%, transparent); }
.carte-principale.en-cours { background: linear-gradient(135deg, #059669, var(--accent)); }
.carte-principale .etiquette { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; opacity: .85; }
.carte-principale .ligne { display: block; font-size: 17px; font-weight: 600; margin-top: 2px; }
.carte-principale .details { display: block; opacity: .9; font-size: 13px; margin-top: 6px; }
.carte-principale .bouton-carte { display: inline-block; margin-top: 14px; padding: 10px 16px; border-radius: 10px; background: #fff; color: var(--texte); font-weight: 700; }
.grand { display: block; font-size: 28px; font-variant-numeric: tabular-nums; letter-spacing: -.5px; }
.progression { display: block; height: 8px; border-radius: 4px; background: rgba(0,0,0,.12); overflow: hidden; margin-top: 12px; }
.progression i { display: block; height: 100%; background: currentColor; border-radius: 4px; transition: width .4s; }
.resume .progression { color: var(--vert); background: var(--fond); }

/* Liste des trajets */
.jour { margin: 14px 0 6px; font-weight: 700; color: var(--texte-2); font-size: 14px; }
.trajet { display: flex; align-items: center; gap: 14px; padding: 14px; margin-bottom: 8px; background: #fff; border: 1px solid var(--bord); border-radius: 14px; text-decoration: none; }
a.trajet:active { background: var(--primaire-clair); }
.trajet .heure { font-weight: 700; font-size: 17px; font-variant-numeric: tabular-nums; text-align: center; min-width: 52px; }
.trajet .heure small { display: block; font-weight: 500; font-size: 12px; color: var(--texte-3); }
.trajet .infos { flex: 1; min-width: 0; }
.trajet .infos b { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.trajet .infos small { color: var(--texte-2); font-size: 13px; }
.pastille { padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; white-space: nowrap; }
.pastille.bleu { background: var(--primaire-clair); color: var(--primaire); }
.pastille.vert { background: var(--vert-fond); color: var(--vert); }
.pastille.gris { background: #f1f5f9; color: var(--texte-2); }
.pastille.rouge { background: var(--rouge-fond); color: var(--rouge); }

/* Résumé du trajet (page d'appel) */
.resume { background: #fff; border: 1px solid var(--bord); border-radius: 18px; padding: 18px; box-shadow: 0 4px 16px rgba(15,23,42,.06); }
.resume-haut { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; }
.resume .details { color: var(--texte-2); font-size: 13px; }
.compteurs { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-top: 14px; }
.compteurs div { text-align: center; padding: 10px 4px; border-radius: 12px; background: #f8fafc; }
.compteurs b { display: block; font-size: 22px; }
.compteurs small { color: var(--texte-2); font-size: 11px; }
.compteurs .c-bleu b { color: var(--primaire); }
.compteurs .c-vert b { color: var(--vert); }
.compteurs .c-rouge b { color: var(--rouge); }

/* Arrêts */
.arret { margin-top: 16px; background: #fff; border: 1px solid var(--bord); border-radius: 18px; padding: 16px; scroll-margin-top: 80px; }
.arret-titre { display: flex; align-items: center; gap: 12px; }
.arret-titre b { display: block; font-size: 16px; }
.arret-titre small { color: var(--texte-3); }
.num { width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: var(--primaire); color: #fff; font-weight: 700; flex: none; }
.num.fait { background: var(--vert); }

/* Élève */
.eleve { display: flex; align-items: center; gap: 12px; padding: 10px; border-radius: 14px; border: 1px solid var(--bord); margin-bottom: 8px; flex-wrap: wrap; }
.eleve.statut-monte, .eleve.statut-descendu { background: var(--vert-fond); border-color: #a7f3d0; }
.eleve.statut-absent { background: var(--rouge-fond); border-color: #fecaca; }
.zoom { padding: 0; border: 0; background: none; cursor: zoom-in; border-radius: 50%; flex: none; }
.av { width: 58px; height: 58px; border-radius: 50%; object-fit: cover; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 700; font-size: 18px; border: 3px solid #fff; box-shadow: 0 2px 8px rgba(0,0,0,.12); }
.eleve-infos { flex: 1; min-width: 140px; }
.eleve-infos b { display: block; font-size: 16px; }
.eleve-infos small { color: var(--texte-2); font-size: 13px; }
.eleve-infos small a { color: var(--primaire); text-decoration: none; font-weight: 600; }
.etat { display: inline-block; margin-top: 4px; font-size: 12px; font-weight: 700; }
.etat.vert { color: var(--vert); }
.etat.rouge { color: var(--rouge); }
.eleve-actions { display: flex; gap: 8px; }
.eleve-actions form, .arret > form, .fin form, .resume form { margin: 0; }

/* Boutons (grands, faciles à toucher) */
.btn { min-height: 48px; padding: 10px 16px; border: 0; border-radius: 12px; font: inherit; font-weight: 700; font-size: 15px; cursor: pointer; color: #fff; }
.btn:active { transform: scale(.97); }
.btn-vert { background: var(--vert); }
.btn-rouge { background: var(--rouge); }
.btn-bleu { background: var(--primaire); }
.btn-lien { background: none; color: var(--texte-2); text-decoration: underline; min-height: 40px; padding: 6px 8px; font-weight: 600; }
.btn-principal { width: 100%; margin-top: 14px; background: linear-gradient(90deg, var(--primaire), var(--accent)); font-size: 17px; min-height: 54px; }
.btn.large { width: 100%; margin-top: 4px; }
.btn.desactive { opacity: .55; }
.fin { margin-top: 20px; text-align: center; }
.fin p { margin: 0; color: var(--texte-2); font-weight: 600; }

/* Photo en grand */
.zoom-fond { position: fixed; inset: 0; z-index: 50; background: rgba(15,23,42,.85); display: none; align-items: center; justify-content: center; padding: 20px; }
.zoom-fond.ouvert { display: flex; }
.zoom-boite { text-align: center; color: #fff; }
.zoom-boite .av { width: min(78vw, 320px); height: min(78vw, 320px); font-size: 72px; margin: 0 auto 14px; border-width: 5px; }
.zoom-boite b { display: block; font-size: 22px; }
.zoom-boite small { color: #cbd5e1; }

@media (max-width: 420px) {
    .eleve-actions { width: 100%; }
    .eleve-actions form { flex: 1; }
    .eleve-actions .btn { width: 100%; }
    .compteurs b { font-size: 19px; }
}

/* Parcours : arrêts reliés du départ jusqu'à l'école */
.onglets { display: flex; gap: 8px; overflow-x: auto; margin: 14px 0 4px; padding-bottom: 4px; }
.onglet { flex: none; padding: 8px 14px; border-radius: 12px; background: #fff; border: 1px solid var(--bord); text-decoration: none; }
.onglet b { display: block; font-size: 16px; }
.onglet small { color: var(--texte-2); font-size: 12px; }
.onglet.actif { background: var(--primaire); border-color: var(--primaire); color: #fff; }
.onglet.actif small { color: var(--nuit-texte); }
.onglet.termine:not(.actif) { opacity: .6; }
.trajet-resume { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-top: 12px; padding: 10px 12px; border-radius: 12px; background: #f8fafc; font-size: 14px; }
.trajet-resume .fleche { color: var(--texte-3); font-weight: 700; }
.petit { font-size: 12px; color: var(--texte-3); text-align: center; margin: 8px 0 0; }
.parcours { list-style: none; margin: 0; padding: 0; }
.etape { position: relative; display: flex; gap: 14px; padding-bottom: 18px; scroll-margin-top: 80px; }
.etape::before { content: ''; position: absolute; left: 19px; top: 40px; bottom: 0; width: 4px; border-radius: 2px; background: #cbd5e1; }
.etape.faite::before { background: var(--vert); }
.etape:last-child::before { display: none; }
.rond { position: relative; z-index: 1; flex: none; width: 42px; height: 42px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #fff; background: var(--primaire); border: 4px solid var(--fond); font-size: 15px; }
.etape.faite .rond { background: var(--vert); }
.etape.destination .rond { background: #fff; border-color: var(--vert); font-size: 20px; }
.etape-corps { flex: 1; min-width: 0; background: #fff; border: 1px solid var(--bord); border-radius: 16px; padding: 12px; }
.etape.destination .etape-corps { border-color: #a7f3d0; background: #f6fffb; }
.etape-titre { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.etape-titre b { font-size: 16px; flex: 1; min-width: 0; }
.heure-passage { font-weight: 700; color: var(--primaire); font-variant-numeric: tabular-nums; }
.y-aller { font-size: 12px; font-weight: 700; color: #fff; background: #0f9d58; padding: 5px 10px; border-radius: 999px; text-decoration: none; }
.etape-role { display: block; color: var(--texte-3); font-size: 12px; margin: 2px 0 8px; font-weight: 600; text-transform: uppercase; letter-spacing: .4px; }
.etape-attente { color: var(--texte-3); }
.ligne-eleve { display: flex; align-items: center; gap: 10px; padding: 8px; border-radius: 12px; border: 1px solid var(--bord); margin-top: 8px; }
.ligne-eleve.statut-monte, .ligne-eleve.statut-descendu { background: var(--vert-fond); border-color: #a7f3d0; }
.ligne-eleve.statut-absent { background: var(--rouge-fond); border-color: #fecaca; }
.ligne-eleve.petite { padding: 6px 8px; }
.ligne-eleve .av { width: 50px; height: 50px; font-size: 16px; }
.av.mini { width: 36px; height: 36px; font-size: 13px; border-width: 2px; }
.ligne-eleve .eleve-infos { min-width: 0; }
.ligne-eleve .eleve-infos b { font-size: 15px; }
.arrivee { margin-top: 10px; padding-top: 8px; border-top: 1px dashed var(--bord); }
.arrivee form { margin: 0; }
/* Cases à cocher ✓ / × */
.cases { display: flex; gap: 6px; margin-left: auto; flex: none; }
.cases form { margin: 0; }
.case { width: 46px; height: 46px; border-radius: 12px; border: 2px solid #cbd5e1; background: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 24px; font-weight: 800; color: #cbd5e1; cursor: pointer; font-family: inherit; padding: 0; }
.case:active { transform: scale(.94); }
.case-oui.cochee { background: var(--vert); border-color: var(--vert); color: #fff; }
.case-non.cochee { background: var(--rouge); border-color: var(--rouge); color: #fff; }
span.case { cursor: default; }
/* Partage de position */
.partage { display: flex; align-items: center; gap: 12px; margin-top: 14px; padding: 12px; border-radius: 14px; background: #f8fafc; border: 1px solid var(--bord); flex-wrap: wrap; }
.partage-texte { flex: 1; min-width: 160px; }
.partage-texte b { display: block; }
.partage-texte small { color: var(--texte-2); font-size: 12px; }
.point { width: 14px; height: 14px; border-radius: 50%; background: #cbd5e1; flex: none; }
.point.vert { background: var(--vert); animation: pulse 1.6s infinite; }
.point.orange { background: #f59e0b; }
.point.rouge { background: var(--rouge); }
@keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(5,150,105,.6); } 70% { box-shadow: 0 0 0 10px rgba(5,150,105,0); } 100% { box-shadow: 0 0 0 0 rgba(5,150,105,0); } }
/* Cartes */
.carte-bus { height: 260px; margin-top: 14px; border-radius: 16px; overflow: hidden; border: 1px solid var(--bord); background: #e5e7eb; z-index: 0; }
.carte-bus.sans-carte { height: auto; padding: 14px; text-align: center; color: var(--texte-2); }
.icone-bus { font-size: 30px; line-height: 40px; text-align: center; filter: drop-shadow(0 2px 3px rgba(0,0,0,.35)); }
.trajet.choisi { border-color: var(--primaire); }
/* Espace parent */
.enfant { margin-top: 14px; }
.phrase-enfant { margin: 14px 0 0; padding: 12px 14px; border-radius: 12px; font-weight: 700; background: var(--primaire-clair); color: var(--primaire-sombre); }
.phrase-enfant.statut-monte { background: var(--vert-fond); color: #065f46; }
.phrase-enfant.statut-descendu { background: var(--vert-fond); color: #065f46; }
.phrase-enfant.statut-absent { background: var(--rouge-fond); color: #991b1b; }
.infos-trajet { display: flex; flex-direction: column; gap: 4px; margin-top: 10px; color: var(--texte-2); font-size: 14px; }
.infos-trajet a { color: var(--primaire); font-weight: 700; text-decoration: none; }
.position-texte { margin-top: 8px; font-size: 13px; color: var(--texte-2); text-align: center; }
.position-texte a { color: var(--primaire); font-weight: 700; }

/* ===================== Écran chauffeur simplifié ===================== */
.choix-sens { display: flex; gap: 8px; margin: 4px 0 12px; }
.choix-sens a { flex: 1; text-align: center; padding: 12px 6px; border-radius: 14px; background: #fff; border: 2px solid var(--bord); color: var(--texte); text-decoration: none; font-weight: 800; font-size: 17px; }
.choix-sens a small { display: block; font-weight: 600; color: var(--texte-2); font-size: 13px; }
.choix-sens a.actif { border-color: var(--primaire); background: var(--primaire-clair); }
.entete-trajet { background: #fff; border-radius: 16px; padding: 16px; border: 1px solid var(--bord); margin-bottom: 14px; }
.entete-trajet h1 { margin: 0; font-size: 22px; }
.entete-trajet > p { margin: 6px 0 0; font-size: 16px; font-weight: 600; color: var(--texte-2); }
.gps { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-top: 12px !important; font-size: 14px !important; }
.arrets { list-style: none; margin: 0; padding: 0; }
.arret { background: #fff; border: 1px solid var(--bord); border-radius: 16px; padding: 12px; margin-bottom: 12px; }
.arret.ecole { border: 2px solid var(--vert); background: #f0fdf4; }
.arret-titre { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
.arret-titre b { font-size: 18px; flex: 1; }
.arret-titre small { color: var(--texte-2); font-weight: 700; }
.arret-titre .num { width: 38px; height: 38px; border-radius: 50%; background: var(--primaire); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 18px; flex: none; }
.arret.ecole .num { background: var(--vert); }
.arret-titre .y-aller { font-size: 22px; text-decoration: none; padding: 4px; }
.eleve { display: flex; align-items: center; gap: 12px; padding: 8px 0; border-top: 1px solid #f1f5f9; }
.eleve .nom { flex: 1; font-size: 17px; }
.eleve .tel { text-decoration: none; margin-left: 4px; }
.eleve form { margin: 0; }
.eleve .case { width: 58px; height: 58px; font-size: 30px; border-radius: 14px; }
.case.cochee { background: var(--vert); border-color: var(--vert); color: #fff; }
.eleve.fait .nom { color: var(--vert); }
.zoom { background: none; border: 0; padding: 0; cursor: pointer; }
.aucun { color: var(--texte-2); }
.info-ecole { margin: 0 0 8px; font-weight: 700; color: var(--texte-2); }
.arret .btn { width: 100%; margin-top: 8px; }
.voir-carte { margin-top: 16px; }
.voir-carte summary { padding: 12px; background: #fff; border: 1px solid var(--bord); border-radius: 12px; font-weight: 700; cursor: pointer; }

/* ===================== Suivi parent : parcours arrêt par arrêt ===================== */
.titre-parcours { font-size: 15px; margin: 16px 0 6px; }
.suivi-arrets { list-style: none; margin: 0; padding: 0; position: relative; }
.suivi-arrets li { display: flex; align-items: center; gap: 12px; padding: 7px 0; position: relative; }
.suivi-arrets li:not(:last-child)::after { content: ''; position: absolute; left: 15px; top: 38px; bottom: -8px; width: 3px; background: #cbd5e1; }
.suivi-arrets li.passe:not(:last-child)::after { background: var(--vert); }
.suivi-arrets .rond { width: 32px; height: 32px; border-radius: 50%; background: #e2e8f0; color: var(--texte-2); display: flex; align-items: center; justify-content: center; font-weight: 800; flex: none; z-index: 1; }
.suivi-arrets li.passe .rond { background: var(--vert); color: #fff; }
.suivi-arrets li.prochain .rond { background: #fef3c7; box-shadow: 0 0 0 3px #f59e0b; }
.suivi-arrets li.moi { background: #fff7ed; border-radius: 12px; margin: 2px -6px; padding: 7px 6px; }
.suivi-arrets li.moi b { color: #c2410c; }
.suivi-arrets li div { display: flex; flex-direction: column; }
.suivi-arrets li small { color: var(--texte-2); }

/* ===================== Tableau Élève | Parent | Présence ===================== */
.rang { display: inline-block; font-size: 12px; font-weight: 700; color: var(--primaire); background: var(--primaire-clair); border-radius: 999px; padding: 2px 8px; vertical-align: middle; margin-left: 4px; }
.arret.ecole .rang { color: var(--vert); background: #dcfce7; }
.tab-eleves { width: 100%; border-collapse: collapse; font-size: 14px; }
.tab-eleves th { text-align: left; font-size: 12px; color: var(--texte-2); font-weight: 700; padding: 6px 4px; border-bottom: 2px solid var(--bord); }
.tab-eleves th:last-child { text-align: center; }
.tab-eleves td { padding: 8px 4px; border-bottom: 1px solid var(--bord); vertical-align: middle; }
.col-eleve { display: flex; align-items: center; gap: 8px; }
.col-eleve .av { width: 46px; height: 46px; font-size: 15px; }
.col-eleve b { font-size: 15px; line-height: 1.2; }
.col-eleve small { font-weight: 600; color: var(--texte-2); }
tr.fait .col-eleve b { color: var(--vert); }
.col-parent { border-left: 1px solid var(--bord); border-right: 1px solid var(--bord); background: #f8fafc; width: 38%; }
.nom-parent { display: block; font-size: 13px; }
.col-presence { text-align: center; width: 64px; }
.col-presence form { margin: 0; display: inline-block; }
.col-presence .case { width: 52px; height: 52px; font-size: 26px; }

/* ===================== Messagerie chauffeur ↔ parent ===================== */
.btn-msg { margin-top: 6px; display: inline-flex; align-items: center; gap: 6px; padding: 8px 10px; border-radius: 10px; border: 0; background: var(--primaire); color: #fff; font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; position: relative; }
.btn-msg.large { width: 100%; justify-content: center; font-size: 15px; padding: 12px; margin: 12px 0 0; }
.badge { min-width: 20px; height: 20px; border-radius: 999px; background: #ef4444; color: #fff; font-size: 12px; display: inline-flex; align-items: center; justify-content: center; padding: 0 5px; }
.msg-bandeau { position: fixed; left: 12px; right: 12px; bottom: 16px; z-index: 50; padding: 14px; border: 0; border-radius: 14px; background: #ef4444; color: #fff; font: inherit; font-weight: 800; font-size: 16px; box-shadow: 0 8px 24px rgba(0,0,0,.25); cursor: pointer; }
.msg-fond { position: fixed; inset: 0; background: rgba(15,23,42,.55); z-index: 60; display: none; align-items: flex-end; justify-content: center; }
.msg-fond.ouvert { display: flex; }
.msg-boite { background: #fff; width: 100%; max-width: 560px; height: 85vh; border-radius: 18px 18px 0 0; display: flex; flex-direction: column; padding: 12px 12px 16px; }
.msg-haut { display: flex; align-items: center; gap: 8px; padding-bottom: 8px; border-bottom: 1px solid var(--bord); }
.msg-haut b { flex: 1; font-size: 15px; }
.msg-haut button { border: 0; background: #f1f5f9; width: 40px; height: 40px; border-radius: 10px; font-size: 18px; cursor: pointer; }
.msg-fil { flex: 1; overflow-y: auto; padding: 10px 2px; display: flex; flex-direction: column; gap: 8px; }
.msg-vide { color: var(--texte-2); text-align: center; margin: auto; }
.bulle { max-width: 82%; padding: 9px 12px; border-radius: 14px; display: flex; flex-direction: column; gap: 3px; font-size: 15px; }
.bulle small { font-size: 11px; opacity: .75; }
.bulle.moi { align-self: flex-end; background: #dcf8c6; color: #0f172a; border-bottom-right-radius: 4px; }
.bulle small { display: flex; justify-content: flex-end; gap: 4px; }
.bulle.autre small { justify-content: flex-start; }
.coches { font-weight: 800; letter-spacing: -3px; color: #94a3b8; opacity: 1; }
.coches.lu { color: var(--primaire); }
.bulle.autre { align-self: flex-start; background: #f1f5f9; border-bottom-left-radius: 4px; }
.bulle.attente { background: #e2e8f0; color: #475569; }
.msg-rapides { display: flex; gap: 6px; overflow-x: auto; padding: 8px 0; }
.rapide { flex: none; max-width: 240px; white-space: normal; text-align: left; border: 1px solid var(--primaire-bord); background: var(--primaire-clair); color: var(--primaire-sombre); border-radius: 12px; padding: 8px 10px; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
.msg-form { display: flex; gap: 8px; }
.msg-form input { flex: 1; min-height: 46px; border: 1px solid var(--bord); border-radius: 12px; padding: 0 12px; font: inherit; font-size: 16px; }
.msg-form button { border: 0; border-radius: 12px; background: var(--vert); color: #fff; font: inherit; font-weight: 800; padding: 0 14px; cursor: pointer; }
.msg-etat { color: #b45309; min-height: 16px; margin-top: 4px; }

/* ===================== Tableau de bord du parent ===================== */
.btn-notif { width: 100%; margin: 4px 0 12px; padding: 12px; border: 2px dashed #f59e0b; background: #fffbeb; color: #92400e; border-radius: 12px; font: inherit; font-weight: 700; cursor: pointer; }
.liste-enfants { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 12px; }
.carte-enfant { display: flex; align-items: center; gap: 12px; background: #fff; border: 1px solid var(--bord); border-radius: 16px; padding: 12px; }
.carte-enfant .av { flex: none; }
.ce-infos { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 3px; }
.ce-infos b { font-size: 17px; }
.ce-infos small { color: var(--texte-2); }
.etat { align-self: flex-start; font-size: 12px; font-weight: 700; padding: 3px 8px; border-radius: 999px; background: #f1f5f9; color: #475569; }
.etat.bleu { background: var(--primaire-clair-2); color: var(--primaire); }
.etat.vert { background: #dcfce7; color: #15803d; }
.etat.orange { background: #ffedd5; color: #c2410c; }
.ce-actions { display: flex; flex-direction: column; align-items: stretch; gap: 6px; flex: none; }
.btn-suivre { background: linear-gradient(90deg, var(--primaire), var(--accent)); color: #fff; text-decoration: none; font-weight: 800; padding: 10px 14px; border-radius: 12px; text-align: center; }
.btn-msg.petit { margin: 0; justify-content: center; font-size: 16px; background: var(--primaire-clair); color: var(--primaire); border: 1px solid var(--primaire-bord); }

[hidden] { display: none !important; }   /* un élément caché reste caché (ex. badge à 0) */

/* ===================== Boîte de réception (comme les SMS) ===================== */
.btn-boite { position: relative; width: 44px; height: 44px; border-radius: 12px; border: 0; background: rgba(255,255,255,.12); font-size: 20px; cursor: pointer; margin-right: 6px; }
.btn-boite .badge { position: absolute; top: -4px; right: -4px; }
.vue-liste, .vue-conv { display: flex; flex-direction: column; height: 100%; min-height: 0; }
.msg-titre-boite { font-size: 18px; }
.conv-liste { flex: 1; overflow-y: auto; }
.conv { width: 100%; display: flex; align-items: center; gap: 12px; padding: 12px 4px; border: 0; border-bottom: 1px solid var(--bord); background: none; text-align: left; font: inherit; cursor: pointer; color: inherit; }
.conv:active { background: #f8fafc; }
.av-contact { width: 46px; height: 46px; flex: none; border-radius: 50%; background: linear-gradient(135deg, var(--primaire), var(--accent)); color: #fff; font-weight: 800; display: flex; align-items: center; justify-content: center; }
.conv-milieu { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 1px; }
.conv-haut { display: flex; justify-content: space-between; gap: 8px; }
.conv-haut b { font-size: 16px; }
.conv-date { color: var(--texte-2); flex: none; }
.conv-sous { color: var(--primaire); font-weight: 600; font-size: 12px; }
.conv-apercu { color: var(--texte-2); font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.conv.non-lu .conv-apercu { color: var(--texte); font-weight: 700; }
.conv.non-lu .conv-date { color: #16a34a; font-weight: 700; }
.msg-haut.sms { gap: 10px; }
.msg-haut.sms .av-contact { width: 40px; height: 40px; font-size: 14px; }
.msg-haut .qui { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.msg-haut .qui b { font-size: 16px; }
.msg-haut .qui small { color: var(--texte-2); font-size: 12px; }
.msg-retour { font-size: 26px !important; line-height: 1; }
.jour-sep { align-self: center; background: #e2e8f0; color: #334155; font-size: 12px; font-weight: 700; padding: 4px 12px; border-radius: 999px; margin: 6px 0; }
.msg-bandeau { text-align: left; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* ===================== Changement de chauffeur ===================== */
.conv-avis { background: #fef3c7; color: #92400e; border-radius: 12px; padding: 10px 12px; font-size: 13px; font-weight: 600; margin-top: 8px; }
.chauffeur-sep { align-self: stretch; text-align: center; font-size: 12px; font-weight: 700; color: #92400e; background: #fffbeb; border: 1px dashed #f59e0b; border-radius: 10px; padding: 6px 10px; margin: 6px 0; }
.bulle.ancien { background: #f1f5f9; opacity: .9; }
.qui-ecrit { font-size: 11px; color: #64748b; }
.tag-nouveau { font-size: 11px; font-weight: 800; color: #fff; background: #f59e0b; border-radius: 999px; padding: 1px 7px; vertical-align: middle; }

/* ===================== Finitions communes (refonte du design) ===================== */
.barre { background: radial-gradient(360px 120px at 0% 0%, color-mix(in srgb, var(--primaire) 35%, transparent), transparent 70%), linear-gradient(90deg, var(--nuit), var(--nuit-2)); transition: var(--transition-theme); }
.barre svg { width: 20px; height: 20px; }
.logo { background: var(--degrade); color: #fff; box-shadow: 0 4px 12px color-mix(in srgb, var(--primaire) 35%, transparent); }
.retour { color: #fff; }
.deconnexion { color: var(--nuit-texte); }
.deconnexion:hover { background: rgba(239,68,68,.22); color: #fecaca; }
.btn-boite { color: #fff; display: inline-flex; align-items: center; justify-content: center; }
.btn-boite:hover { background: rgba(255,255,255,.2); }
.contenu h1 { letter-spacing: -.4px; }
.carte-principale, .btn-principal, .btn-suivre { background: var(--degrade); }
.carte-principale { box-shadow: 0 10px 28px color-mix(in srgb, var(--primaire) 30%, transparent); }
.carte-principale.en-cours { background: linear-gradient(135deg, var(--vert), var(--accent)); }
.av-contact { background: var(--degrade); }
.coches.lu { color: var(--primaire); }
.resume, .arret, .trajet, .carte-enfant, .etape-corps, .entete-trajet, .fact, .carte-f, .vide, .note { box-shadow: 0 1px 2px rgba(15,23,42,.04); }
.btn:focus-visible, .case:focus-visible, .onglet:focus-visible { outline: 3px solid var(--anneau); outline-offset: 2px; }
/* Le bouton des couleurs (en bas à gauche) ne doit pas cacher le bandeau « nouveau message » */
body.avec-theme-flottant .msg-bandeau { left: 72px; }
body.avec-theme-flottant .contenu { padding-bottom: 84px; }

/* =====================================================================
   REFONTE v2 — Application parent / chauffeur
   Barre du haut + onglets (en bas sur téléphone), bandeau d'accueil,
   grille de cartes. Les couleurs viennent de theme.css.
   ===================================================================== */
body { background: var(--fond); }
.barre {
    position: sticky; top: 0; z-index: 30; gap: 14px; min-height: 68px;
    padding: 10px max(16px, calc((100% - 1160px) / 2));
    background: var(--degrade-nuit); box-shadow: 0 1px 0 rgba(255,255,255,.06), 0 8px 24px color-mix(in srgb, var(--nuit) 25%, transparent);
}
.app-marque { display: flex; align-items: center; gap: 11px; text-decoration: none; color: #fff; min-width: 0; }
.app-marque .logo { width: 40px; height: 40px; border-radius: 12px; }
.app-marque-texte b { display: block; font-size: 16px; letter-spacing: -.2px; white-space: nowrap; }
.app-marque-texte b em { font-style: normal; color: var(--accent-vif); }
.app-marque-texte small { display: block; font-size: 11px; letter-spacing: 1.2px; text-transform: uppercase; color: var(--nuit-texte-2); }
.onglets-app { display: flex; gap: 4px; margin: 0 auto; padding: 4px; border-radius: 14px; background: rgba(255,255,255,.06); }
.onglets-app a { display: flex; align-items: center; gap: 8px; padding: 9px 16px; border-radius: 10px; color: var(--nuit-texte); text-decoration: none; font-weight: 600; font-size: 14px; transition: background .15s, color .15s; }
.onglets-app a:hover { color: #fff; background: rgba(255,255,255,.08); }
.onglets-app a.actif { color: var(--nuit); background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,.15); }
.onglets-app a.actif svg { color: var(--primaire); }
.onglets-app svg { width: 18px; height: 18px; }
.app-moi { display: flex; align-items: center; gap: 9px; color: #fff; font-weight: 600; font-size: 14px; }
.app-ini { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 800; background: rgba(255,255,255,.14); border: 2px solid rgba(255,255,255,.25); }
.barre .retour { margin-right: -4px; }
.btn-boite, .deconnexion, .retour { width: 40px; height: 40px; border-radius: 12px; flex: none; }
.btn-boite { margin: 0; }
.barre-titre { display: none; }

/* Page */
.contenu { max-width: 760px; padding: 24px 16px 48px; }
.contenu.app-large { max-width: 1160px; padding: 28px max(16px, calc((100% - 1160px) / 2)) 56px; margin: 0; max-width: none; }

/* Bandeau d'accueil */
.accueil-app {
    position: relative; overflow: hidden; display: grid; grid-template-columns: 1.4fr 1fr; gap: 24px; align-items: center;
    padding: 30px 32px; border-radius: 24px; color: #fff; margin-bottom: 26px;
    background: radial-gradient(420px 260px at 100% 0%, color-mix(in srgb, var(--accent) 50%, transparent), transparent 70%), linear-gradient(125deg, var(--nuit-2), var(--primaire));
    box-shadow: 0 18px 44px color-mix(in srgb, var(--primaire) 28%, transparent);
}
.accueil-app::after { content: ''; position: absolute; width: 300px; height: 300px; left: -120px; bottom: -200px; border-radius: 50%; border: 46px solid rgba(255,255,255,.06); }
.accueil-texte { position: relative; z-index: 1; }
.accueil-date { display: inline-flex; align-items: center; gap: 7px; padding: 5px 12px; border-radius: 999px; background: rgba(255,255,255,.15); font-size: 13px; font-weight: 600; }
.accueil-date svg { width: 15px; height: 15px; }
.accueil-app h1 { font-size: clamp(26px, 4vw, 34px); letter-spacing: -.8px; margin: 14px 0 6px; color: #fff; }
.accueil-app p { margin: 0; color: rgba(255,255,255,.82); font-size: 15px; max-width: 420px; }
.accueil-chiffres { position: relative; z-index: 1; display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
.accueil-chiffres div { padding: 16px 12px; border-radius: 16px; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.16); backdrop-filter: blur(4px); text-align: center; }
.accueil-chiffres b { display: block; font-size: 22px; line-height: 1.15; letter-spacing: -.4px; white-space: nowrap; }
.accueil-chiffres span { font-size: 12px; color: rgba(255,255,255,.8); }
.accueil-app .btn-notif { width: auto; margin: 16px 0 0; display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; border: 1px solid rgba(255,255,255,.35); border-style: solid; background: rgba(255,255,255,.12); color: #fff; border-radius: 12px; }
.accueil-app .btn-notif svg { width: 18px; height: 18px; }
.accueil-app .btn-notif[hidden] { display: none; }

/* Grille : enfants à gauche, colonne latérale à droite */
.app-grille { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 24px; align-items: start; }
.titre-section { display: flex; align-items: center; gap: 10px; margin: 0 0 14px; font-size: 18px; letter-spacing: -.3px; text-transform: none; color: var(--texte); }
.titre-section svg { width: 22px; height: 22px; color: var(--primaire); }
.titre-section .compte { min-width: 26px; height: 26px; padding: 0 8px; border-radius: 999px; background: var(--primaire-clair-2); color: var(--primaire-sombre); font-size: 13px; display: inline-flex; align-items: center; justify-content: center; }

/* Cartes enfants */
.liste-enfants { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 16px; }
.carte-enfant {
    position: relative; display: flex; flex-direction: column; align-items: stretch; gap: 12px; padding: 18px; border-radius: 20px;
    background: #fff; border: 1px solid var(--bord); box-shadow: 0 1px 2px rgba(15,23,42,.04), 0 6px 18px rgba(15,23,42,.05);
    transition: transform .2s, box-shadow .2s, border-color .2s; overflow: hidden;
}
.carte-enfant::before { content: ''; position: absolute; left: 0; right: 0; top: 0; height: 4px; background: var(--degrade); }
.carte-enfant:hover { transform: translateY(-3px); box-shadow: var(--ombre-forte); border-color: var(--primaire-bord); }
.ce-haut { display: flex; align-items: center; gap: 14px; }
.carte-enfant .av { width: 58px; height: 58px; font-size: 19px; border: 3px solid #fff; box-shadow: 0 0 0 2px var(--primaire-bord); background: var(--degrade); }
.ce-infos b { display: block; font-size: 17px; letter-spacing: -.2px; text-transform: capitalize; }
.ce-classe { display: inline-flex; align-items: center; gap: 5px; margin-top: 4px; padding: 3px 9px; border-radius: 8px; background: var(--primaire-clair); color: var(--primaire-sombre); font-size: 12px; font-weight: 700; }
.ce-classe svg { width: 14px; height: 14px; }
.ce-arret { display: flex; align-items: center; gap: 8px; margin: 0; padding: 10px 12px; border-radius: 12px; background: var(--gris-fond); color: var(--texte-2); font-size: 14px; }
.ce-arret svg { width: 17px; height: 17px; color: var(--accent); flex: none; }
.ce-arret b { color: var(--texte); }
.carte-enfant .etat { align-self: flex-start; display: inline-flex; align-items: center; gap: 7px; padding: 5px 11px; font-size: 12.5px; }
.carte-enfant .etat::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
.etat.bleu { background: var(--primaire-clair-2); color: var(--primaire-sombre); }
.ce-actions { display: flex; flex-direction: row; gap: 8px; margin-top: auto; }
.btn-suivre { flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 14px; border-radius: 12px; font-weight: 700; box-shadow: 0 6px 16px color-mix(in srgb, var(--primaire) 28%, transparent); transition: transform .15s, filter .15s; }
.btn-suivre:hover { filter: brightness(1.06); transform: translateY(-1px); }
.btn-suivre svg { width: 18px; height: 18px; }
.btn-msg.petit { width: 48px; height: 46px; padding: 0; border-radius: 12px; }
.btn-msg.petit svg { width: 20px; height: 20px; }
.btn-msg .badge { position: absolute; top: -6px; right: -6px; }

/* Photo absente ou introuvable : les initiales restent visibles */
.av.av-photo { position: relative; display: flex; align-items: center; justify-content: center; overflow: hidden; color: #fff; font-weight: 700; background: var(--degrade); }
.av.av-photo::before { content: attr(data-ini); }
.av.av-photo img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }

/* Colonne latérale */
.app-cote { display: flex; flex-direction: column; gap: 16px; position: sticky; top: 92px; }
.panneau { background: #fff; border: 1px solid var(--bord); border-radius: 20px; padding: 18px; box-shadow: 0 6px 18px rgba(15,23,42,.05); }
.panneau h2 { margin: 0 0 12px; font-size: 16px; text-transform: none; letter-spacing: -.2px; color: var(--texte); }
.panneau .vide { margin: 0 0 12px; border: 0; background: var(--vert-fond); color: #047857; font-weight: 600; }
.panneau .fact { border-radius: 14px; box-shadow: none; background: var(--gris-fond); border-color: transparent; }
.lien-fleche { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 12px 14px; margin-top: 4px; border-radius: 12px; color: var(--primaire); font-weight: 700; text-decoration: none; background: var(--primaire-clair); }
.lien-fleche:hover { background: var(--primaire-clair-2); }
.lien-fleche svg, .carte-signal > svg { width: 18px; height: 18px; }
.carte-signal { display: flex; align-items: center; gap: 14px; padding: 16px; border-radius: 20px; text-decoration: none; color: var(--texte); background: #fff; border: 1px solid #fecaca; box-shadow: 0 6px 18px rgba(220,38,38,.06); transition: transform .15s; }
.carte-signal:hover { transform: translateY(-2px); }
.carte-signal .cs-ico { width: 44px; height: 44px; flex: none; border-radius: 14px; display: flex; align-items: center; justify-content: center; background: var(--rouge-fond); color: var(--rouge); }
.carte-signal .cs-ico svg { width: 22px; height: 22px; }
.carte-signal b { display: block; }
.carte-signal small { color: var(--texte-2); }
.carte-signal > svg { margin-left: auto; color: var(--texte-3); flex: none; }
.app-cote .petit { display: flex; gap: 8px; align-items: flex-start; text-align: left; margin: 0; padding: 0 4px; }
.app-cote .petit svg { width: 16px; height: 16px; flex: none; margin-top: 1px; }

/* Pages de détail (suivi, paiements, réclamation, chauffeur) : titres et cartes plus aérés */
.contenu > h1, .entete-trajet h1 { font-size: 24px; }
.contenu h2 { color: var(--texte-2); }
.alerte { border-radius: 14px; }

/* Téléphone : onglets en bas de l'écran, comme une application */
@media (max-width: 860px) {
    .app-grille { grid-template-columns: 1fr; }
    .app-cote { position: static; }
    .accueil-app { grid-template-columns: 1fr; padding: 24px 20px; }
    .app-nom { display: none; }
}
@media (max-width: 760px) {
    .barre { min-height: 60px; gap: 10px; }
    .app-marque-texte small { display: none; }
    .app-moi { display: none; }
    .barre .app-marque { margin-right: auto; }
    .onglets-app {
        position: fixed; left: 12px; right: 12px; bottom: 12px; z-index: 40; margin: 0; padding: 6px;
        display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; border-radius: 20px;
        background: #fff; border: 1px solid var(--bord); box-shadow: 0 10px 30px rgba(15,23,42,.18);
    }
    .onglets-app a { flex-direction: column; gap: 3px; padding: 8px 4px; font-size: 11.5px; color: var(--texte-2); }
    .onglets-app a:hover { background: var(--gris-fond); color: var(--texte); }
    .onglets-app a.actif { background: var(--primaire-clair); color: var(--primaire); box-shadow: none; }
    .onglets-app svg { width: 22px; height: 22px; }
    body:has(.onglets-app) .contenu { padding-bottom: 120px; }
    body:has(.onglets-app) .theme-flottant { bottom: 92px; }
    body:has(.onglets-app) .msg-bandeau { bottom: 92px; }
    .accueil-chiffres b { font-size: 18px; }
    .liste-enfants { grid-template-columns: 1fr; }
}
.ce-infos .ce-classe { align-self: flex-start; }
/* Bandeau de titre des pages + grille à deux colonnes */
.tete-app { display: flex; align-items: center; gap: 18px; padding: 24px 28px; margin-bottom: 24px; border-radius: 22px; color: #fff;
    background: radial-gradient(380px 200px at 100% 0%, color-mix(in srgb, var(--accent) 45%, transparent), transparent 70%), linear-gradient(125deg, var(--nuit-2), var(--primaire));
    box-shadow: 0 14px 36px color-mix(in srgb, var(--primaire) 25%, transparent); }
.tete-app.rouge { background: radial-gradient(380px 200px at 100% 0%, rgba(251,146,60,.45), transparent 70%), linear-gradient(125deg, #7f1d1d, #dc2626); box-shadow: 0 14px 36px rgba(220,38,38,.25); }
.tete-ico { width: 56px; height: 56px; flex: none; border-radius: 18px; display: flex; align-items: center; justify-content: center; background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.2); }
.tete-ico svg { width: 28px; height: 28px; }
.tete-app h1 { margin: 0 0 4px; color: #fff; font-size: 26px; letter-spacing: -.6px; }
.tete-app p { margin: 0; color: rgba(255,255,255,.85); }
.app-deux { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start; }
.panneau .carte-f { border: 0; padding: 0; margin: 0; background: none; box-shadow: none; }
.panneau .carte-f select, .panneau .carte-f input[type=number] { border-radius: 12px; }
.panneau .carte-f select:focus, .panneau .carte-f input:focus { outline: none; border-color: var(--primaire); box-shadow: 0 0 0 4px var(--anneau); }
.panneau .envoyer { border-radius: 14px; box-shadow: 0 8px 20px rgba(220,38,38,.25); }
.liste-hist .hist { padding: 14px 0; }
.panneau .vide { background: var(--gris-fond); color: var(--texte-2); }
@media (max-width: 860px) { .app-deux { grid-template-columns: 1fr; } .tete-app { padding: 20px; } .tete-app h1 { font-size: 22px; } .tete-ico { width: 48px; height: 48px; } }
.app-espace { flex: 1; }
/* Espace chauffeur : trajet en bandeau + arrêts en frise */
.entete-trajet { border: 0; border-radius: 22px; padding: 22px; color: #fff;
    background: radial-gradient(320px 180px at 100% 0%, color-mix(in srgb, var(--accent) 45%, transparent), transparent 70%), linear-gradient(125deg, var(--nuit-2), var(--primaire));
    box-shadow: 0 14px 36px color-mix(in srgb, var(--primaire) 25%, transparent); }
.entete-trajet h1 { color: #fff; font-size: 26px; letter-spacing: -.5px; }
.entete-trajet > p { color: rgba(255,255,255,.88); }
.entete-trajet .note { background: rgba(255,255,255,.14); border-color: rgba(255,255,255,.2); color: #fff; text-align: left; }
.entete-trajet .btn-principal { background: #fff; color: var(--primaire-sombre); box-shadow: 0 8px 20px rgba(0,0,0,.18); }
.entete-trajet .gps { background: rgba(255,255,255,.14); padding: 10px 12px; border-radius: 12px; color: #fff; }
.entete-trajet .btn-lien { color: #fff; }
.choix-sens a { border-radius: 16px; }
.choix-sens a.actif { border-color: var(--primaire); background: var(--primaire-clair); color: var(--primaire-sombre); }
.arrets { position: relative; padding-left: 22px; }
.arrets::before { content: ''; position: absolute; left: 8px; top: 20px; bottom: 20px; width: 4px; border-radius: 2px; background: linear-gradient(var(--primaire-bord), var(--vert)); }
.arret { position: relative; border-radius: 18px; padding: 14px; box-shadow: 0 4px 14px rgba(15,23,42,.05); }
.arret::before { content: ''; position: absolute; left: -20px; top: 22px; width: 12px; height: 12px; border-radius: 50%; background: #fff; border: 3px solid var(--primaire); }
.arret.ecole::before { border-color: var(--vert); background: var(--vert); }
.arret-titre .num { background: var(--degrade); box-shadow: 0 4px 10px color-mix(in srgb, var(--primaire) 30%, transparent); }
.arret.ecole .num { background: var(--vert); }
.rang { background: var(--primaire-clair); color: var(--primaire); }
.tab-eleves th { text-transform: uppercase; letter-spacing: .5px; font-size: 11px; color: var(--texte-3); }
.col-parent { background: var(--gris-fond); }
.voir-carte summary { border-radius: 14px; }
.btn-msg { background: var(--primaire); }
</style>
<?php }


// Ancien messagerie.js — messagerie des espaces parent et chauffeur
function js_messagerie(): void { ?>
<script>
// messagerie.js — Messagerie entre le chauffeur et les parents (dans le site, sans numéro), comme les SMS :
//   • une boîte de réception (bouton 💬 en haut) : une ligne par personne, avec le dernier message et sa date
//   • une conversation : le nom de la personne en haut (« Moussa Robleh — Chauffeur de mon enfant Ali »),
//     les messages par jour (Aujourd'hui, Hier, …), ✓ envoyé / ✓✓ bleu lu
//   • une notification avec son quand un message arrive, avec le nom de la personne qui écrit
// Utilisé par chauffeur_dash.php, parent_dash.php et suivi_bus.php.
// Sans connexion : le message est gardé dans le téléphone et envoyé dès que le réseau revient.
// ===== Son et notifications (partagés par les pages) =====
// Le navigateur n'autorise le son qu'après un premier appui sur l'écran : on prépare le son à ce moment-là.
let __audio = null;
document.addEventListener('pointerdown', () => {
    try { if (!__audio) __audio = new (window.AudioContext || window.webkitAudioContext)(); __audio.resume(); } catch (e) {}
}, { passive: true });
function jouerSon() {
    try {
        if (!__audio) __audio = new (window.AudioContext || window.webkitAudioContext)();
        [0, 0.18].forEach((t, i) => {                       // « ding-dong »
            const o = __audio.createOscillator(), g = __audio.createGain();
            o.frequency.value = i ? 660 : 880; g.gain.value = 0.25;
            o.connect(g); g.connect(__audio.destination);
            o.start(__audio.currentTime + t); o.stop(__audio.currentTime + t + 0.16);
        });
    } catch (e) {}
    if (navigator.vibrate) navigator.vibrate([200, 100, 200]);
}
// Notification : son + vibration + notification du téléphone (si autorisée et si la page n'est pas devant les yeux)
window.notifier = function (titre, texte) {
    jouerSon();
    try {
        if ('Notification' in window && Notification.permission === 'granted' && document.hidden) {
            new Notification(titre, { body: texte, icon: 'data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🚌</text></svg>' });
        }
    } catch (e) {}
};


// ----- Dates en français -----
const JOURS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
const isoJour = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
function nomDuJour(iso) {                        // « Aujourd'hui », « Hier », « lundi 3 novembre »
    const auj = new Date(), hier = new Date(Date.now() - 864e5);
    if (iso === isoJour(auj)) return "Aujourd'hui";
    if (iso === isoJour(hier)) return 'Hier';
    const [a, m, j] = iso.split('-').map(Number), d = new Date(a, m - 1, j);
    return `${JOURS[d.getDay()]} ${j} ${MOIS[m - 1]}${a !== auj.getFullYear() ? ' ' + a : ''}`;
}
function dateCourte(m) {                         // dans la boîte : 15:04, Hier, 03/11/2026
    if (m.date === isoJour(new Date())) return m.heure;
    if (m.date === isoJour(new Date(Date.now() - 864e5))) return 'Hier';
    const [a, mo, j] = m.date.split('-'); return `${j}/${mo}/${a}`;
}
const initiales = nom => nom.split(' ').filter(Boolean).slice(0, 2).map(x => x[0].toUpperCase()).join('');
const el = (tag, classe, texte) => { const e = document.createElement(tag); if (classe) e.className = classe; if (texte !== undefined) e.textContent = texte; return e; };

function demarrerMessagerie(cfg) {
    // cfg = { url, csrf, role: 'chauffeur' | 'parent', trajet }
    const CLE = 'messages_en_attente_' + cfg.role, CLE_VU = 'dernier_message_notifie_' + cfg.role;

    // ----- La fenêtre (créée ici, pour toutes les pages) -----
    document.body.insertAdjacentHTML('beforeend', `
      <button type="button" class="msg-bandeau" id="msgBandeau" hidden></button>
      <div class="msg-fond" id="msgFond" role="dialog" aria-modal="true" aria-label="Messages">
        <div class="msg-boite">
          <div class="vue-liste" id="vueListe">
            <div class="msg-haut"><b class="msg-titre-boite">💬 Messages</b><button type="button" class="msg-x" aria-label="Fermer">✕</button></div>
            <div class="conv-liste" id="convListe"></div>
          </div>
          <div class="vue-conv" id="vueConv" hidden>
            <div class="msg-haut sms">
              <button type="button" class="msg-retour" id="msgRetour" aria-label="Retour à la boîte de réception">‹</button>
              <div class="av-contact" id="convAv"></div>
              <div class="qui"><b id="convNom"></b><small id="convSous"></small></div>
              <button type="button" class="msg-x" aria-label="Fermer">✕</button>
            </div>
            <div class="conv-avis" id="convAvis" hidden></div>
            <div class="msg-fil" id="msgFil"></div>
            <div class="msg-rapides" id="msgRapides"></div>
            <form class="msg-form" id="msgForm"><input type="text" maxlength="500" placeholder="Écrire un message…" aria-label="Message"><button>Envoyer</button></form>
            <small class="msg-etat" id="msgEtat"></small>
          </div>
        </div>
      </div>`);
    const $ = id => document.getElementById(id);
    const fond = $('msgFond'), fil = $('msgFil'), form = $('msgForm'), champ = form.querySelector('input'), etat = $('msgEtat'), bandeau = $('msgBandeau');

    // Bouton 💬 (boîte de réception) dans la barre du haut, avec le nombre de messages non lus
    const barre = document.querySelector('.barre');
    if (barre) {
        const b = el('button', 'btn-boite'); b.type = 'button'; b.setAttribute('aria-label', 'Messages');
        b.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1h-9l-5 4v-4H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z"/><path d="M8 10h8M8 13h5"/></svg><span class="badge" id="badgeTotal" hidden>0</span>';
        barre.insertBefore(b, barre.querySelector('.deconnexion'));
        b.addEventListener('click', ouvrirBoite);
    }

    // Messages tout prêts de la page (bouton 💬 à côté de chaque élève / enfant)
    const rapidesPage = {};
    document.querySelectorAll('.btn-msg[data-avec]').forEach(b => {
        if (!rapidesPage[b.dataset.avec]) { try { rapidesPage[b.dataset.avec] = JSON.parse(b.dataset.rapides || '[]'); } catch (e) {} }
        b.addEventListener('click', () => { let r = []; try { r = JSON.parse(b.dataset.rapides || '[]'); } catch (e) {} ouvrirConversation(b.dataset.avec, r); });
    });

    let ouvertAvec = null, vue = null, dernierRecu = null;
    const lireAttente = () => { try { return JSON.parse(localStorage.getItem(CLE) || '[]'); } catch (e) { return []; } };
    const ecrireAttente = l => { try { localStorage.setItem(CLE, JSON.stringify(l)); } catch (e) {} };

    // ===== Boîte de réception =====
    function ouvrirBoite() {
        vue = 'liste'; ouvertAvec = null;
        $('vueListe').hidden = false; $('vueConv').hidden = true;
        fond.classList.add('ouvert');
        chargerBoite();
    }
    async function chargerBoite() {
        try {
            const d = await (await fetch(cfg.url + '?liste=1', { cache: 'no-store', credentials: 'same-origin' })).json();
            if (!d.ok) return;
            badges(d.nonlus);
            const liste = $('convListe');
            if (!d.conversations.length) { liste.replaceChildren(el('p', 'msg-vide', 'Aucune conversation pour le moment.')); return; }
            liste.replaceChildren(...d.conversations.map(c => {
                const ligne = el('button', 'conv' + (c.nonlus ? ' non-lu' : '')); ligne.type = 'button';
                const av = el('div', 'av-contact', initiales(c.nom));
                const milieu = el('div', 'conv-milieu');
                const haut = el('div', 'conv-haut');
                const nom = el('b', '', c.nom);
                if (c.nouveau) nom.append(' ', el('span', 'tag-nouveau', 'Nouveau'));
                haut.append(nom, el('small', 'conv-date', c.dernier ? dateCourte(c.dernier) : ''));
                const apercu = el('div', 'conv-apercu');
                if (c.dernier) {
                    if (c.dernier.moi) { const k = el('span', 'coches' + (c.dernier.lu ? ' lu' : ''), c.dernier.lu ? '✓✓' : '✓'); apercu.append(k, ' '); }
                    apercu.append(c.dernier.texte);
                } else { apercu.append(el('i', '', 'Écrire un message')); }
                milieu.append(haut, el('small', 'conv-sous', c.sous_titre), apercu);
                ligne.append(av, milieu);
                if (c.nonlus) ligne.append(el('span', 'badge', c.nonlus));
                ligne.addEventListener('click', () => ouvrirConversation(String(c.avec), rapidesPage[c.avec] || []));
                return ligne;
            }));
        } catch (e) { $('convListe').replaceChildren(el('p', 'msg-vide', 'Pas de connexion. Réessaie dans un instant.')); }
    }

    // ===== Conversation =====
    function ouvrirConversation(avec, rapides) {
        vue = 'conv'; ouvertAvec = String(avec); dernierRecu = null;
        $('vueListe').hidden = true; $('vueConv').hidden = false;
        $('convNom').textContent = '…'; $('convSous').textContent = ''; $('convAv').textContent = '';
        $('msgRapides').replaceChildren(...(rapides || []).map(t => {
            const r = el('button', 'rapide', t); r.type = 'button'; r.addEventListener('click', () => soumettre(t)); return r;
        }));
        etat.textContent = ''; fil.replaceChildren();
        fond.classList.add('ouvert');
        chargerConversation();
    }
    function afficher(messages) {
        const enAttente = lireAttente().filter(a => a.avec === ouvertAvec);
        const enBas = fil.scrollHeight - fil.scrollTop - fil.clientHeight < 60;
        const elements = []; let jour = null, chauffeur = null;
        messages.forEach(m => {
            if (m.date !== jour) { jour = m.date; elements.push(el('div', 'jour-sep', nomDuJour(m.date))); }   // séparateur de date
            if (chauffeur !== null && m.chauffeur !== chauffeur) {                                               // le chauffeur a changé
                elements.push(el('div', 'chauffeur-sep', `🔄 Changement de chauffeur : ${m.chauffeur} remplace ${chauffeur}`));
            }
            chauffeur = m.chauffeur;
            elements.push(bulle(m, false));
        });
        enAttente.forEach(a => elements.push(bulle({ moi: true, texte: a.texte }, true)));
        if (!elements.length) elements.push(el('p', 'msg-vide', 'Aucun message. Écris le premier !'));
        fil.replaceChildren(...elements);
        if (enBas || dernierRecu === null) fil.scrollTop = fil.scrollHeight;
    }
    function bulle(m, enAttente) {
        const d = el('div', 'bulle ' + (m.moi ? 'moi' : 'autre') + (enAttente ? ' attente' : '') + (m.ancien && m.auteur === 'chauffeur' ? ' ancien' : ''));
        if (m.ancien && m.auteur === 'chauffeur') d.append(el('b', 'qui-ecrit', m.chauffeur + ' · ancien chauffeur'));
        const h = el('small');
        if (enAttente) h.textContent = '⏳ en attente de connexion';
        else {
            h.textContent = m.heure;
            if (m.moi) { const c = el('span', 'coches' + (m.lu ? ' lu' : ''), m.lu ? '✓✓' : '✓'); c.title = m.lu ? 'Lu' : 'Envoyé'; h.append(' ', c); }   // ✓ envoyé, ✓✓ bleu lu
        }
        d.append(el('span', '', m.texte), h);
        return d;
    }
    async function chargerConversation() {
        if (!ouvertAvec) return;
        try {
            const rep = await fetch(cfg.url + '?avec=' + ouvertAvec, { cache: 'no-store', credentials: 'same-origin' });
            const d = await rep.json();
            if (!d.ok) { etat.textContent = d.message || 'Erreur.'; return; }
            $('convNom').textContent = d.contact.nom;              // le nom de la personne en haut, comme les SMS
            $('convSous').textContent = d.contact.sous_titre;      // « Chauffeur de mon enfant Ali » / « Parent de Hibo et Ilyas »
            $('convAv').textContent = initiales(d.contact.nom);
            form.hidden = !d.contact.peut_ecrire; $('msgRapides').hidden = !d.contact.peut_ecrire;
            if (!d.contact.peut_ecrire) etat.textContent = cfg.role === 'chauffeur'
                ? "Tu n'es plus le chauffeur de cet élève : tu peux seulement relire les messages."
                : "Ce chauffeur ne transporte plus vos enfants : vous pouvez seulement relire les messages.";
            // Nouveau chauffeur : un message en haut pour l'expliquer
            const avis = $('convAvis');
            avis.hidden = !d.contact.nouveau;
            if (d.contact.nouveau) {
                const avant = d.contact.precedents.join(', ');
                avis.textContent = cfg.role === 'chauffeur'
                    ? `🆕 Vous êtes le nouveau chauffeur de ${d.contact.enfants}. Voici les messages précédents de ce parent (avec ${avant}).`
                    : `🆕 Le chauffeur a changé : ${d.contact.nom} est maintenant le chauffeur de ${d.contact.enfants}. Vos anciens messages restent ci-dessous.`;
            }
            const recu = d.messages.filter(m => !m.moi).map(m => m.id).pop() || 0;
            if (dernierRecu !== null && recu > dernierRecu) jouerSon();
            afficher(d.messages);
            dernierRecu = recu;
            badges(d.nonlus);
            try { sessionStorage.setItem(CLE_VU, Math.max(recu, +sessionStorage.getItem(CLE_VU) || 0)); } catch (e) {}
        } catch (e) { /* pas de connexion */ }
    }

    // ===== Envoi (avec file d'attente sans connexion) =====
    async function envoyer(avec, texte) {
        const f = new FormData();
        f.append('csrf', cfg.csrf); f.append('avec', avec); f.append('texte', texte);
        if (cfg.trajet) f.append('trajet_id', cfg.trajet);
        const d = await (await fetch(cfg.url, { method: 'POST', body: f, credentials: 'same-origin' })).json();
        if (!d.ok) throw Object.assign(new Error(d.message), { refuse: true });
    }
    async function vider() {
        const liste = lireAttente();
        if (!liste.length || !navigator.onLine) return;
        const reste = [];
        for (const a of liste) { try { await envoyer(a.avec, a.texte); } catch (e) { if (!e.refuse) reste.push(a); } }
        ecrireAttente(reste);
        if (reste.length < liste.length && ouvertAvec) chargerConversation();
    }
    async function soumettre(texte) {
        texte = texte.trim();
        if (!texte || !ouvertAvec) return;
        champ.value = ''; etat.textContent = '';
        try { await envoyer(ouvertAvec, texte); chargerConversation(); }
        catch (e) {
            if (e.refuse) { etat.textContent = e.message; return; }
            ecrireAttente([...lireAttente(), { avec: ouvertAvec, texte }]);
            etat.textContent = 'Pas de connexion : le message partira tout seul dès le retour du réseau.';
            fil.querySelector('.msg-vide')?.remove();
            fil.append(bulle({ moi: true, texte }, true)); fil.scrollTop = fil.scrollHeight;
        }
    }

    // ===== Non lus, bandeau et notification (avec le nom de la personne) =====
    function badges(nonlus) {
        let total = 0;
        document.querySelectorAll('[data-badge]').forEach(b => { const n = nonlus[b.dataset.badge] || 0; b.textContent = n; b.hidden = n === 0; });
        Object.values(nonlus).forEach(n => total += n);
        const t = $('badgeTotal'); if (t) { t.textContent = total; t.hidden = total === 0; }
        if (!total) bandeau.hidden = true;
    }
    async function verifier() {
        try {
            const d = await (await fetch(cfg.url, { cache: 'no-store', credentials: 'same-origin' })).json();
            if (!d.ok) return;
            badges(d.nonlus);
            const m = d.dernier;
            if (!m || String(m.avec) === ouvertAvec) return;
            bandeau.textContent = `🔔 ${m.nom} : ${m.texte}`;
            bandeau.dataset.avec = m.avec;
            bandeau.hidden = false;
            let vu = null; try { vu = sessionStorage.getItem(CLE_VU); } catch (e) {}
            if (vu === null || m.id > +vu) {
                window.notifier(`💬 ${m.nom}`, `${m.sous_titre} : ${m.texte}`);   // ex. « 💬 Halima Farah » — « Parent de Hibo et Ilyas : … »
                try { sessionStorage.setItem(CLE_VU, m.id); } catch (e) {}
            }
            if (vue === 'liste') chargerBoite();
        } catch (e) { /* pas de connexion */ }
    }
    bandeau.addEventListener('click', () => { bandeau.hidden = true; ouvrirConversation(bandeau.dataset.avec, rapidesPage[bandeau.dataset.avec] || []); });

    // ----- Fermer, revenir à la boîte -----
    const fermer = () => { fond.classList.remove('ouvert'); ouvertAvec = null; vue = null; verifier(); };
    fond.querySelectorAll('.msg-x').forEach(b => b.addEventListener('click', fermer));
    fond.addEventListener('click', e => { if (e.target === fond) fermer(); });
    $('msgRetour').addEventListener('click', ouvrirBoite);
    form.addEventListener('submit', e => { e.preventDefault(); soumettre(champ.value); });

    // ----- Vérifications régulières -----
    verifier(); vider();
    const actif = () => !document.hidden || ('Notification' in window && Notification.permission === 'granted');
    setInterval(() => { if (actif() && vue !== 'conv') { verifier(); vider(); } }, 10000);
    setInterval(() => { if (!document.hidden && vue === 'conv') { chargerConversation(); vider(); } }, 4000);
    window.addEventListener('online', vider);
}

// ===== Parent : notification quand l'état d'un enfant change =====
// (le bus arrive à son arrêt, il est monté, il est arrivé). Appelée à chaque mise à jour (toutes les 10 s).
window.surveillerEnfants = function (donnees) {
    donnees.forEach(d => {
        const etat = (d.statut_enfant || 'attente') + (d.phrase.includes('arrive bientôt') ? '-proche' : '');
        const cle = 'etat_enfant_' + d.id;
        let avant = null;
        try { avant = sessionStorage.getItem(cle); sessionStorage.setItem(cle, etat); } catch (e) {}
        if (avant !== null && avant !== etat && etat !== 'attente') {
            const titre = d.statut_enfant === 'monte' ? '🚌 Dans le bus' : d.statut_enfant === 'descendu' ? '✅ Bien arrivé' : '🚌 Le bus arrive';
            window.notifier(titre, d.phrase);
        }
    });
};
</script>
<?php }
