<?php
// login.php — Connexion à l'application de gestion du transport scolaire
// Un seul formulaire pour les trois rôles ; chacun est envoyé vers SON tableau de bord :
//   admin → admin_dash.php   ·   chauffeur → chauffeur_dash.php   ·   parent → parent_dash.php   ·   financier → financier_dash.php
require_once __DIR__ . '/securite.php';   // session sécurisée + en-têtes
require_once 'config.php';   // crée $pdo
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

const TABLEAUX = ['admin' => 'admin_dash.php', 'chauffeur' => 'chauffeur_dash.php', 'parent' => 'parent_dash.php', 'financier' => 'financier_dash.php'];
function h($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }

// Déjà connecté : on va directement au bon tableau de bord
if (!empty($_SESSION['id']) && isset(TABLEAUX[$_SESSION['role'] ?? ''])) {
    header('Location: ' . TABLEAUX[$_SESSION['role']]);
    exit;
}

// Jeton anti-falsification (CSRF)
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }

$erreur = '';
$email  = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $mdp   = (string) ($_POST['mot_de_passe'] ?? '');

    // Après 5 essais ratés (session), ou trop d'échecs pour cette adresse IP / cet e-mail (base de données) : il faut attendre
    $essais = $_SESSION['essais'] ?? ['n' => 0, 't' => 0];
    if ($essais['n'] >= 5 && time() - $essais['t'] < 120) {
        $erreur = 'Trop de tentatives. Réessaie dans ' . (120 - (time() - $essais['t'])) . ' secondes.';
    } elseif (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $erreur = 'La page a expiré, réessaie.';
    } elseif ($email === '' || $mdp === '' || mb_strlen($email) > 150 || strlen($mdp) > 200) {
        $erreur = 'Saisis ton e-mail et ton mot de passe.';
    } elseif (connexion_bloquee($pdo, $email)) {
        $erreur = 'Trop de tentatives échouées. Réessaie dans quelques minutes.';
    } else {
        $st = $pdo->prepare('SELECT id, nom, prenom, email, mot_de_passe, role, actif FROM utilisateurs WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $u = $st->fetch();

        // Même durée de calcul que l'e-mail existe ou non (on ne révèle pas quels comptes existent)
        $hash = $u['mot_de_passe'] ?? '$2y$10$g10Ck.zu3tZ.2kb3qhJE9./HEwmgJnu7dB23ccgl0x.e5XIB8rLn6';
        $mdpOk = password_verify($mdp, $hash) && $u;

        if (!$mdpOk) {
            $erreur = 'E-mail ou mot de passe incorrect.';
            $_SESSION['essais'] = ['n' => ($essais['n'] >= 5 ? 0 : $essais['n']) + 1, 't' => time()];
            connexion_rate($pdo, $email);
        } elseif (!$u['actif']) {
            $erreur = "Ton compte est désactivé. Contacte l'administration.";
        } elseif (!isset(TABLEAUX[$u['role']])) {
            $erreur = "Ce compte n'a pas de rôle reconnu (admin, chauffeur, parent ou financier).";
        } else {
            // Connexion réussie
            session_regenerate_id(true);
            unset($_SESSION['essais']);
            connexion_reussie($pdo, $email);
            if (password_needs_rehash($u['mot_de_passe'], PASSWORD_DEFAULT)) {   // met le mot de passe à niveau si l'algorithme a évolué
                $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?')->execute([password_hash($mdp, PASSWORD_DEFAULT), $u['id']]);
            }
            $_SESSION['id']     = (int) $u['id'];     // id de la table utilisateurs (utilisé par les 3 tableaux de bord)
            $_SESSION['role']   = $u['role'];
            $_SESSION['nom']    = $u['nom'];
            $_SESSION['prenom'] = $u['prenom'] ?? '';
            $_SESSION['email']  = $u['email'];
            $_SESSION['csrf']   = bin2hex(random_bytes(16));
            header('Location: ' . TABLEAUX[$u['role']]);
            exit;
        }
    }
}
$deconnecte = isset($_GET['deconnecte']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1b3f">
    <title>Connexion · Gestion du transport scolaire</title>
    <!-- Mêmes couleurs que l'accueil : les variables viennent de css_theme() (securite.php) -->
    <?php css_theme(); ?>
    <?php js_theme(); ?>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; font-family: var(--police); color: var(--texte); background: var(--fond); line-height: 1.5; display: grid; grid-template-columns: 1.15fr 1fr; transition: var(--transition-theme); }
        :focus-visible { outline: 3px solid color-mix(in srgb, var(--primaire) 45%, transparent); outline-offset: 2px; }

        /* ===== Partie gauche : photo du bus (inchangée) ===== */
        .visuel { position: relative; background: var(--nuit) url('im1.jpg') center / cover no-repeat; display: flex; align-items: flex-end; padding: 48px; color: #fff; }
        .visuel::before { content: ''; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(11, 27, 63, .25) 0%, rgba(11, 27, 63, .92) 75%); }
        .visuel-texte { position: relative; max-width: 460px; }
        .visuel-texte h2 { font-size: 30px; line-height: 1.25; margin: 0 0 12px; }
        .visuel-texte h2 em { font-style: normal; color: #fcd34d; }
        .visuel-texte p { margin: 0; color: #cbd5f0; line-height: 1.6; }
        .roles { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 20px; }
        .roles span { background: rgba(255, 255, 255, .12); border: 1px solid rgba(255, 255, 255, .2); padding: 6px 12px; border-radius: 999px; font-size: 13px; font-weight: 600; }

        /* ===== Partie droite : formulaire embelli aux couleurs de l'accueil ===== */
        .zone { position: relative; z-index: 1; overflow: hidden; display: flex; align-items: center; justify-content: center; padding: 40px 48px; box-shadow: -18px 0 40px -20px rgba(11, 27, 63, .45);
                background: radial-gradient(560px 420px at 100% 0%, color-mix(in srgb, var(--primaire) 30%, transparent), transparent 70%),
                            radial-gradient(520px 400px at 0% 100%, color-mix(in srgb, var(--accent) 28%, transparent), transparent 70%),
                            linear-gradient(160deg, color-mix(in srgb, var(--primaire) 12%, var(--blanc)) 0%, color-mix(in srgb, var(--accent) 10%, var(--blanc)) 100%); }
        .zone::before { content: ''; position: absolute; inset: 0; pointer-events: none; opacity: .6;
                        background-image: radial-gradient(color-mix(in srgb, var(--primaire) 30%, transparent) 1px, transparent 1px); background-size: 22px 22px;
                        -webkit-mask-image: radial-gradient(ellipse at center, transparent 35%, #000 80%); mask-image: radial-gradient(ellipse at center, transparent 35%, #000 80%); }
        .zone::after { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 5px; background: linear-gradient(180deg, var(--primaire), var(--accent)); }
        .boite { position: relative; width: 100%; max-width: 410px; animation: monte .5s ease both; }
        @keyframes monte { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
        .logo-pastille { width: 46px; height: 46px; border-radius: 13px; flex: none; display: flex; align-items: center; justify-content: center; color: #fff; background: linear-gradient(135deg, var(--accent), var(--primaire)); box-shadow: 0 8px 18px color-mix(in srgb, var(--primaire) 32%, transparent); }
        .logo-pastille svg { width: 25px; height: 25px; }
        .marque { display: flex; align-items: center; gap: 12px; margin-bottom: 26px; }
        .marque b { display: block; font-size: 17px; }
        .marque b em { font-style: normal; color: var(--primaire); }
        .marque small { color: var(--texte-2); }
        .badge { display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 999px; font-size: 12px; font-weight: 700; color: var(--primaire-fonce); background: var(--primaire-clair); margin-bottom: 12px; }
        .badge svg { width: 14px; height: 14px; }
        h1 { font-size: 28px; margin: 0 0 6px; letter-spacing: -.3px; }
        h1 span { background: linear-gradient(90deg, var(--primaire), var(--accent)); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .sous-titre { color: var(--texte-2); margin: 0 0 24px; }
        label { display: block; font-weight: 600; font-size: 14px; margin-bottom: 6px; }
        .champ { margin-bottom: 16px; }
        .saisie { position: relative; }
        .saisie > svg { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 19px; height: 19px; color: var(--texte-3); pointer-events: none; transition: color .15s; }
        .saisie:focus-within > svg { color: var(--primaire); }
        input { width: 100%; font: inherit; font-size: 16px; padding: 13px 14px 13px 44px; border: 1px solid color-mix(in srgb, var(--primaire) 22%, #cbd5e1); box-shadow: 0 2px 6px rgba(15,23,42,.04); border-radius: 12px; background: var(--blanc); color: var(--texte); transition: border-color .15s, box-shadow .15s; }
        input:hover { border-color: color-mix(in srgb, var(--primaire) 40%, #cbd5e1); }
        input:focus { outline: none; border-color: var(--primaire); box-shadow: 0 0 0 4px var(--anneau); }
        #mdp { padding-right: 78px; }
        .voir { position: absolute; right: 7px; top: 50%; transform: translateY(-50%); border: 0; background: var(--primaire-clair); color: var(--primaire-fonce); border-radius: 8px; padding: 6px 10px; cursor: pointer; font: inherit; font-size: 13px; font-weight: 700; }
        .voir:hover { filter: brightness(.96); }
        .btn-primaire { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; margin-top: 8px; padding: 14px; border: 0; border-radius: 12px; font: inherit; font-size: 16px; font-weight: 700; color: #fff; cursor: pointer;
                        background: linear-gradient(90deg, var(--primaire), var(--primaire-fonce)); box-shadow: 0 10px 22px color-mix(in srgb, var(--primaire) 34%, transparent); transition: box-shadow .15s, transform .15s, filter .15s; }
        .btn-primaire svg { width: 18px; height: 18px; transition: transform .15s; }
        .btn-primaire:hover { transform: translateY(-1px); filter: brightness(1.06); box-shadow: 0 14px 28px color-mix(in srgb, var(--primaire) 42%, transparent); }
        .btn-primaire:hover svg { transform: translateX(3px); }
        .alerte { display: flex; gap: 10px; align-items: center; padding: 12px 14px; border-radius: 12px; margin-bottom: 18px; font-size: 14px; font-weight: 600; }
        .alerte svg { width: 18px; height: 18px; flex: none; }
        .alerte.err { background: var(--rouge-fond); color: var(--rouge); border: 1px solid #fecaca; }
        .alerte.ok { background: var(--vert-fond); color: #047857; border: 1px solid #a7f3d0; }
        .separateur { display: flex; align-items: center; gap: 10px; margin: 22px 0 14px; color: var(--texte-3); font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
        .separateur::before, .separateur::after { content: ''; flex: 1; height: 1px; background: color-mix(in srgb, var(--primaire) 25%, var(--bord)); }
        .espaces { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
        .espaces span { display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 9px 4px; border-radius: 12px; background: var(--blanc); box-shadow: 0 2px 8px rgba(15,23,42,.05); border: 1px solid var(--bord); font-size: 11.5px; font-weight: 600; color: var(--texte-2); }
        .espaces b { font-size: 18px; line-height: 1; }
        .aide { margin: 20px 0 0; font-size: 13px; color: var(--texte-3); text-align: center; }
        .aide a { color: var(--primaire); font-weight: 700; text-decoration: none; }
        .aide a:hover { text-decoration: underline; }

        @media (max-width: 860px) {
            body { grid-template-columns: 1fr; }
            .visuel { min-height: 220px; padding: 24px; }
            .visuel-texte h2 { font-size: 22px; }
            .roles { display: none; }
            .zone { padding: 32px 20px 40px; box-shadow: 0 -18px 40px -20px rgba(11, 27, 63, .45); }
            .zone::after { left: 0; right: 0; bottom: auto; width: auto; height: 5px; background: linear-gradient(90deg, var(--primaire), var(--accent)); }
        }
        @media (prefers-reduced-motion: reduce) { .boite { animation: none; } }
    </style>
</head>
<body>
    <section class="visuel" aria-hidden="true">
        <div class="visuel-texte">
            <h2>Chaque matin, un trajet sûr.<br>Chaque soir, <em>un retour serein.</em></h2>
            <p>Suivez le bus en temps réel, échangez avec le chauffeur et réglez en ligne : tout le transport scolaire dans une seule application.</p>
            <div class="roles"><span>🗂️ Administration</span><span>🧑‍✈️ Chauffeurs</span><span>👨‍👩‍👧 Parents</span><span>💰 Finances</span></div>
        </div>
    </section>

    <main class="zone">
        <div class="boite">
            <div class="marque">
                <span class="logo-pastille"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="3" width="16" height="15" rx="3"/><path d="M4 11h16M8 18v2M16 18v2"/><circle cx="8" cy="14.5" r="1"/><circle cx="16" cy="14.5" r="1"/></svg></span>
                <div><b>Transport <em>Scolaire</em></b><small>Gestion et suivi des bus</small></div>
            </div>
            <span class="badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>Espace sécurisé</span>
                  <center><p class="sous-titre">BIENVENU SUR TON ESPACE PRIVEE.</p></center> 
            <p class="sous-titre">Connecte-toi avec ton e-mail et ton mot de passe.</p>

            <?php if ($erreur): ?>
                <div class="alerte err" role="alert"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg><span><?= h($erreur) ?></span></div>
            <?php elseif ($deconnecte): ?>
                <div class="alerte ok" role="status"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg><span>Tu es bien déconnecté. À bientôt !</span></div>
            <?php endif; ?>

            <form method="post" autocomplete="on">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                <div class="champ">
                    <label for="email">E-mail</label>
                    <div class="saisie"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                    <input type="email" id="email" name="email" value="<?= h($email) ?>" required autofocus autocomplete="username" placeholder="exemple@transport.dj"></div>
                </div>
                <div class="champ">
                    <label for="mdp">Mot de passe</label>
                    <div class="saisie"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                    <input type="password" id="mdp" name="mot_de_passe" required autocomplete="current-password" placeholder="••••••••">
                    <button type="button" class="voir" id="voir" aria-label="Afficher le mot de passe">Voir</button></div>
                </div>
                <button class="btn-primaire">Se connecter <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
            </form>
            <div class="separateur">Un accès pour chaque espace</div>
            <div class="espaces"><span><b>🗂️</b>Admin</span><span><b>🧑‍✈️</b>Chauffeur</span><span><b>👨‍👩‍👧</b>Parent</span><span><b>💰</b>Finances</span></div>
            <p class="aide">Mot de passe oublié ? Contacte l'administration.<br>Pas encore inscrit ? <a href="accueil.php">Retour à l'accueil</a></p>
        </div>
    </main>

    <script>
        // Afficher / masquer le mot de passe
        const mdp = document.getElementById('mdp'), voir = document.getElementById('voir');
        voir.addEventListener('click', () => {
            const cache = mdp.type === 'password';
            mdp.type = cache ? 'text' : 'password';
            voir.textContent = cache ? 'Cacher' : 'Voir';
            voir.setAttribute('aria-label', cache ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        });
    </script>
</body>
</html>
