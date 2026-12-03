# Muwaasala — Gestion du transport scolaire à Djibouti

Application web qui gère le transport scolaire de bout en bout : préinscription des élèves, itinéraires et arrêts, suivi du bus en temps réel, messagerie entre chauffeurs et parents, facturation et paiements.

🌐 **Site en ligne :** [muwaasala.ct.ws](http://muwaasala.ct.ws)

Projet universitaire réalisé à l'**Université de Djibouti** (Faculté des Sciences, L3 Informatique), dans le cadre du cours de gestion de projet.

---

## Fonctionnalités

L'application a un site public et **quatre espaces**, un par type d'utilisateur.

### Site public
- Présentation du service, page Services, page Contact
- Formulaire de **préinscription** en ligne pour les parents

### Administrateur
- Tableau de bord avec statistiques et graphiques
- Gestion des **élèves** (avec matricule unique), **parents**, **chauffeurs** et **véhicules**
- Gestion des **itinéraires**, des **arrêts** et des **trajets**
- Validation des préinscriptions : l'élève est créé, affecté à son itinéraire et rattaché à son parent (le compte parent est créé s'il n'existe pas)
- Lecture des messages envoyés depuis la page Contact

### Parent
- Liste de ses enfants et de leurs trajets
- **Suivi du bus sur une carte** (géolocalisation en temps réel)
- Factures, paiement et reçus
- Réclamations (absence, remboursement…)
- Messagerie avec le chauffeur

### Chauffeur
- Trajet du jour avec la liste des arrêts
- Appel des élèves
- Envoi de sa position GPS
- Messagerie avec les parents

### Financier
- Tableau de bord des paiements
- Factures, paiements, remboursements et traitement des réclamations

### Pour tout le monde
- 8 couleurs de thème au choix (gardées dans le navigateur)
- Affichage adapté au téléphone

> **Note :** le paiement en ligne (Waafi et CAC Pay) est **simulé**. Il faut un contrat marchand et des identifiants fournis par ces services pour l'activer.

---

## Technologies

| Partie | Outils |
|---|---|
| Serveur | PHP 8 (PDO) |
| Base de données | MySQL / MariaDB |
| Interface | HTML, CSS, JavaScript |
| Graphiques | Chart.js |
| Cartes | Leaflet + OpenStreetMap |
| Développement local | WampServer |
| Hébergement | InfinityFree |

---

## Installation en local (WampServer)

1. Copier le dossier du projet dans `www/` (WampServer) ou `htdocs/` (XAMPP), par exemple sous le nom `gestion_transport`.
2. Ouvrir **phpMyAdmin**, créer une base nommée `gestion_transport`, puis importer le script SQL de la base.
3. Vérifier les réglages de connexion dans `config.php` (en local : hôte `localhost`, port `3308`, utilisateur `root`, sans mot de passe).
4. Ouvrir [http://localhost/gestion_transport](http://localhost/gestion_transport) dans le navigateur.

Les réglages de connexion peuvent aussi être donnés par des variables d'environnement : `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`.

---

## Organisation des fichiers

Tous les fichiers sont à la racine du projet.

| Fichiers | Rôle |
|---|---|
| `accueil.php`, `presentation.php`, `services.php`, `contact.php`, `preinscription.php` | Site public |
| `login.php`, `logout.php`, `securite.php` | Connexion et sécurité |
| `admin_dash.php`, `gestion_*.php`, `ajouter_*.php`, `modifier_*.php`, `supprimer_*.php` | Espace administrateur |
| `parent_*.php`, `suivi_bus.php`, `espace_parent.php` | Espace parent |
| `chauffeur_dash.php`, `espace_chauffeur.php`, `appel_trajet.php`, `envoyer_position.php` | Espace chauffeur |
| `financier_*.php` | Espace financier |
| `commun.php`, `commun_eleve.php`, `site_commun.php`, `app_commun.php` | Mise en page commune |
| `config.php`, `config_paiement.php`, `passerelles.php` | Base de données et paiements |

Les styles (CSS) et les scripts du thème sont intégrés dans les fichiers PHP :
- `securite.php` : couleurs du thème (`css_theme()`, `js_theme()`) et style de l'administration (`css_transport()`)
- `app_commun.php` : style des espaces parent et chauffeur (`css_app()`) et messagerie (`js_messagerie()`)
- `site_commun.php` : style du site public

---

## Sécurité

- Mots de passe hachés, protection CSRF des formulaires, blocage après plusieurs connexions ratées
- Session sécurisée et en-têtes de sécurité (Content-Security-Policy, etc.)
- **Aucun mot de passe réel ni clé de paiement ne doit être publié dans ce dépôt** : utiliser des variables d'environnement

---

## Équipe

Projet encadré par **Dr Moubarek Barre Hassan**.

| Membre | Rôle |
|---|---|
| Deksan Osman Guelleh | Cheffe de projet, responsable des risques |
| Fardouza | Analyste fonctionnelle |
| Fatouma | Responsable technique |
| Fatoumo | Responsable qualité |

---

## Licence

Ce projet est sous licence **MIT** : voir le fichier [LICENSE](LICENSE).
