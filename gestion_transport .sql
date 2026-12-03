-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3308
-- Généré le : lun. 30 nov. 2026 à 12:38
-- Version du serveur : 9.1.0
-- Version de PHP : 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `gestion_transport`
--

-- --------------------------------------------------------

--
-- Structure de la table `affectations_eleves`
--

DROP TABLE IF EXISTS `affectations_eleves`;
CREATE TABLE IF NOT EXISTS `affectations_eleves` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `eleve_id` int UNSIGNED NOT NULL,
  `itineraire_id` int UNSIGNED NOT NULL,
  `arret_montee_id` int UNSIGNED DEFAULT NULL,
  `arret_descente_id` int UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_affectation` (`eleve_id`,`itineraire_id`),
  KEY `idx_aff_itineraire` (`itineraire_id`),
  KEY `idx_aff_montee` (`arret_montee_id`),
  KEY `idx_aff_descente` (`arret_descente_id`)
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `affectations_eleves`
--

INSERT INTO `affectations_eleves` (`id`, `eleve_id`, `itineraire_id`, `arret_montee_id`, `arret_descente_id`) VALUES
(1, 1, 1, 1, 4),
(5, 3, 2, 5, 8),
(6, 4, 2, 6, 8),
(7, 7, 2, 6, 8),
(8, 8, 1, 3, 4),
(9, 9, 2, 5, 8),
(10, 10, 1, 2, 4),
(11, 11, 2, 6, 8),
(12, 12, 1, 1, 4),
(13, 13, 2, 5, 8),
(26, 16, 1, 1, 3),
(27, 17, 4, 10, 14),
(28, 18, 4, 10, 14),
(29, 19, 4, 11, 14),
(30, 20, 4, 12, 14),
(31, 21, 4, 12, 14),
(32, 22, 4, 13, 14),
(34, 15, 4, 10, 14),
(49, 36, 1, 1, 4);

-- --------------------------------------------------------

--
-- Structure de la table `arrets`
--

DROP TABLE IF EXISTS `arrets`;
CREATE TABLE IF NOT EXISTS `arrets` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `itineraire_id` int UNSIGNED NOT NULL,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `ordre` smallint UNSIGNED NOT NULL,
  `heure_passage` time DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_arrets_ordre` (`itineraire_id`,`ordre`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `arrets`
--

INSERT INTO `arrets` (`id`, `itineraire_id`, `nom`, `latitude`, `longitude`, `ordre`, `heure_passage`) VALUES
(1, 1, 'Balbala - Carrefour', 11.54360000, 43.09220000, 1, '06:45:00'),
(2, 1, 'Balbala - Marché', 11.54800000, 43.10500000, 2, '06:55:00'),
(3, 1, 'Ambouli', 11.55000000, 43.13500000, 3, '07:10:00'),
(4, 1, 'École', 11.57000000, 43.14000000, 4, '07:30:00'),
(5, 2, 'Héron - Rond-point', 11.56100000, 43.15000000, 1, '06:30:00'),
(6, 2, 'Héron - Mosquée', 11.56500000, 43.14800000, 2, '06:45:00'),
(7, 2, 'Centre-ville', 11.58860000, 43.14560000, 3, '07:05:00'),
(8, 2, 'École', 11.57000000, 43.14000000, 4, '07:25:00'),
(9, 3, 'marcxhe de balbala', 30.00000000, 20.00000000, 1, '07:30:00'),
(10, 4, 'Marché de Balbala', 11.55600000, 43.11000000, 1, '06:30:00'),
(11, 4, 'Cheikh Moussa', 11.56250000, 43.12100000, 2, '06:40:00'),
(12, 4, 'Hayableh', 11.56900000, 43.13300000, 3, '06:50:00'),
(13, 4, 'Quartier 7', 11.58200000, 43.14200000, 4, '07:00:00'),
(14, 4, 'École', 11.58900000, 43.14600000, 5, '07:15:00');

-- --------------------------------------------------------

--
-- Structure de la table `chauffeurs`
--

DROP TABLE IF EXISTS `chauffeurs`;
CREATE TABLE IF NOT EXISTS `chauffeurs` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `utilisateur_id` int UNSIGNED NOT NULL,
  `numero_permis` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_expiration_permis` date DEFAULT NULL,
  `disponible` tinyint(1) NOT NULL DEFAULT '1',
  `motif_indisponibilite` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_chauffeurs_utilisateur` (`utilisateur_id`),
  UNIQUE KEY `uq_chauffeurs_permis` (`numero_permis`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `chauffeurs`
--

INSERT INTO `chauffeurs` (`id`, `utilisateur_id`, `numero_permis`, `date_expiration_permis`, `disponible`, `motif_indisponibilite`) VALUES
(1, 2, 'PERM-0001', '2028-06-30', 1, NULL),
(2, 3, 'PERM-0002', '2027-12-31', 1, NULL),
(3, 8, 'TEST-PERMIS-01', '2028-11-08', 1, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `classes`
--

DROP TABLE IF EXISTS `classes`;
CREATE TABLE IF NOT EXISTS `classes` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `niveau` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_classes_nom` (`nom`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `classes`
--

INSERT INTO `classes` (`id`, `nom`, `niveau`) VALUES
(1, 'CP1', 'Primaire'),
(2, 'CM2', 'Primaire'),
(3, '6eme A', 'Collège'),
(4, 'CE1', 'Primaire'),
(5, '5eme A', 'Collège');

-- --------------------------------------------------------

--
-- Structure de la table `eleves`
--

DROP TABLE IF EXISTS `eleves`;
CREATE TABLE IF NOT EXISTS `eleves` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_naissance` date DEFAULT NULL,
  `classe_id` int UNSIGNED DEFAULT NULL,
  `adresse` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `matricule` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_eleves_matricule` (`matricule`),
  KEY `idx_eleves_classe` (`classe_id`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `eleves`
--

INSERT INTO `eleves` (`id`, `nom`, `prenom`, `date_naissance`, `classe_id`, `adresse`, `actif`, `photo`, `matricule`) VALUES
(1, 'Ali', 'Yasmine', '2019-03-12', 1, 'Balbala', 1, NULL, 'ELV-2026-0001'),
(3, 'Ibrahim', 'Amina', '2013-01-20', 3, 'Héron', 1, NULL, 'ELV-2026-0002'),
(4, 'Ibrahim', 'Khadar', '2018-07-14', 1, 'Héron', 1, NULL, 'ELV-2026-0003'),
(7, 'Houssein', 'Fatouma', '2018-04-02', 1, 'Balbala', 1, NULL, 'ELV-2026-0004'),
(8, 'Daher', 'Mahad', '2017-08-19', 4, 'Héron', 1, NULL, 'ELV-2026-0005'),
(9, 'Waberi', 'Ilyas', '2014-02-11', 2, 'Ambouli', 1, NULL, 'ELV-2026-0006'),
(10, 'Osman', 'Hodan', '2013-10-25', 3, 'Balbala', 1, NULL, 'ELV-2026-0007'),
(11, 'Ali', 'Rayan', '2012-06-30', 5, 'Héron', 1, NULL, 'ELV-2026-0008'),
(12, 'Moussa', 'Kadra', '2018-12-07', 1, 'Ambouli', 0, NULL, 'ELV-2026-0009'),
(13, 'Omar', 'Yahya', '2011-09-14', 5, 'Balbala', 1, NULL, 'ELV-2026-0010'),
(15, 'moussa', 'fatouma', '2006-06-06', 3, 'Wahle-Daba', 1, 'uploads/eleves/eleve_15_17f35137.jpg', 'ELV-2026-0011'),
(16, 'moussa', 'fatouma', '2006-06-06', 2, 'Wahle-Daba', 1, 'uploads/eleves/eleve_16_14cee7b5.jpg', 'ELV-2026-0012'),
(17, 'Farah', 'Ilyas', '2015-03-12', 1, 'TEST', 1, NULL, 'ELV-2026-0013'),
(18, 'Djama', 'Hibo', '2016-06-02', 1, 'TEST', 1, NULL, 'ELV-2026-0014'),
(19, 'Hassan', 'Amina', '2015-11-20', 1, 'TEST', 1, NULL, 'ELV-2026-0015'),
(20, 'Ali', 'Yonis', '2014-09-08', 1, 'TEST', 1, NULL, 'ELV-2026-0016'),
(21, 'Omar', 'Sara', '2016-01-25', 1, 'TEST', 1, NULL, 'ELV-2026-0017'),
(22, 'Ismaël', 'Kadra', '2015-07-14', 1, 'TEST', 1, NULL, 'ELV-2026-0018'),
(36, 'moussa', 'mariam', '2009-02-02', 3, 'wahli-daba', 1, NULL, 'TS1462');

-- --------------------------------------------------------

--
-- Structure de la table `factures`
--

DROP TABLE IF EXISTS `factures`;
CREATE TABLE IF NOT EXISTS `factures` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` int NOT NULL,
  `eleve_id` int NOT NULL,
  `periode` char(7) COLLATE utf8mb4_unicode_ci NOT NULL,
  `libelle` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `montant` decimal(12,2) NOT NULL,
  `date_echeance` date NOT NULL,
  `statut` enum('impayee','payee','annulee') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'impayee',
  `date_creation` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_facture_eleve_periode` (`eleve_id`,`periode`),
  KEY `idx_factures_parent` (`parent_id`,`statut`)
) ENGINE=InnoDB AUTO_INCREMENT=85 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `factures`
--

INSERT INTO `factures` (`id`, `parent_id`, `eleve_id`, `periode`, `libelle`, `montant`, `date_echeance`, `statut`, `date_creation`) VALUES
(1, 5, 19, '2026-11', 'Transport scolaire - Amina Hassan - TEST', 5000.00, '2026-11-10', 'impayee', '2026-11-22 20:41:40'),
(2, 5, 17, '2026-11', 'Transport scolaire - Ilyas Farah - TEST', 5000.00, '2026-11-10', 'impayee', '2026-11-22 20:41:40'),
(3, 2, 4, '2026-11', 'Transport scolaire - Khadar Ibrahim - TEST', 5000.00, '2026-11-10', 'impayee', '2026-11-22 20:41:40'),
(4, 2, 3, '2026-11', 'Transport scolaire - Amina Ibrahim - TEST', 5000.00, '2026-11-10', 'impayee', '2026-11-22 20:41:40'),
(5, 1, 22, '2026-11', 'Transport scolaire - Kadra Ismaël - TEST', 5000.00, '2026-11-10', 'payee', '2026-11-22 20:41:40'),
(6, 1, 16, '2026-11', 'Transport scolaire - fatouma moussa - TEST', 5000.00, '2026-11-10', 'payee', '2026-11-22 20:41:40'),
(7, 1, 15, '2026-11', 'Transport scolaire - fatouma moussa - TEST', 5000.00, '2026-11-10', 'payee', '2026-11-22 20:41:40'),
(8, 1, 8, '2026-11', 'Transport scolaire - Mahad Daher - TEST', 5000.00, '2026-11-10', 'payee', '2026-11-22 20:41:40'),
(9, 1, 1, '2026-11', 'Transport scolaire - Yasmine Ali - TEST', 5000.00, '2026-11-10', 'payee', '2026-11-22 20:41:40'),
(10, 5, 19, '2026-10', 'Transport scolaire - Amina Hassan - TEST', 5000.00, '2026-10-10', 'payee', '2026-11-22 20:41:40'),
(11, 5, 17, '2026-10', 'Transport scolaire - Ilyas Farah - TEST', 5000.00, '2026-10-10', 'payee', '2026-11-22 20:41:40'),
(12, 2, 4, '2026-10', 'Transport scolaire - Khadar Ibrahim - TEST', 5000.00, '2026-10-10', 'payee', '2026-11-22 20:41:40'),
(13, 2, 3, '2026-10', 'Transport scolaire - Amina Ibrahim - TEST', 5000.00, '2026-10-10', 'payee', '2026-11-22 20:41:40'),
(14, 1, 22, '2026-10', 'Transport scolaire - Kadra Ismaël - TEST', 5000.00, '2026-10-10', 'payee', '2026-11-22 20:41:40'),
(15, 1, 16, '2026-10', 'Transport scolaire - fatouma moussa - TEST', 5000.00, '2026-10-10', 'payee', '2026-11-22 20:41:40'),
(16, 1, 15, '2026-10', 'Transport scolaire - fatouma moussa - TEST', 5000.00, '2026-10-10', 'payee', '2026-11-22 20:41:40'),
(17, 1, 8, '2026-10', 'Transport scolaire - Mahad Daher - TEST', 5000.00, '2026-10-10', 'payee', '2026-11-22 20:41:40'),
(18, 1, 1, '2026-10', 'Transport scolaire - Yasmine Ali - TEST', 5000.00, '2026-10-10', 'payee', '2026-11-22 20:41:40'),
(19, 5, 19, '2026-09', 'Transport scolaire - Amina Hassan - TEST', 5000.00, '2026-09-10', 'payee', '2026-11-22 20:41:40'),
(20, 5, 17, '2026-09', 'Transport scolaire - Ilyas Farah - TEST', 5000.00, '2026-09-10', 'payee', '2026-11-22 20:41:40'),
(21, 2, 4, '2026-09', 'Transport scolaire - Khadar Ibrahim - TEST', 5000.00, '2026-09-10', 'payee', '2026-11-22 20:41:40'),
(22, 2, 3, '2026-09', 'Transport scolaire - Amina Ibrahim - TEST', 5000.00, '2026-09-10', 'payee', '2026-11-22 20:41:40'),
(23, 1, 22, '2026-09', 'Transport scolaire - Kadra Ismaël - TEST', 5000.00, '2026-09-10', 'payee', '2026-11-22 20:41:40'),
(24, 1, 16, '2026-09', 'Transport scolaire - fatouma moussa - TEST', 5000.00, '2026-09-10', 'payee', '2026-11-22 20:41:40'),
(25, 1, 15, '2026-09', 'Transport scolaire - fatouma moussa - TEST', 5000.00, '2026-09-10', 'payee', '2026-11-22 20:41:40'),
(26, 1, 8, '2026-09', 'Transport scolaire - Mahad Daher - TEST', 5000.00, '2026-09-10', 'payee', '2026-11-22 20:41:40'),
(27, 1, 1, '2026-09', 'Transport scolaire - Yasmine Ali - TEST', 5000.00, '2026-09-10', 'payee', '2026-11-22 20:41:40'),
(28, 5, 19, '2026-08', 'Transport scolaire - Amina Hassan - TEST', 5000.00, '2026-08-10', 'payee', '2026-11-22 20:41:40'),
(29, 5, 17, '2026-08', 'Transport scolaire - Ilyas Farah - TEST', 5000.00, '2026-08-10', 'payee', '2026-11-22 20:41:40'),
(30, 2, 4, '2026-08', 'Transport scolaire - Khadar Ibrahim - TEST', 5000.00, '2026-08-10', 'payee', '2026-11-22 20:41:40'),
(31, 2, 3, '2026-08', 'Transport scolaire - Amina Ibrahim - TEST', 5000.00, '2026-08-10', 'payee', '2026-11-22 20:41:40'),
(32, 1, 22, '2026-08', 'Transport scolaire - Kadra Ismaël - TEST', 5000.00, '2026-08-10', 'payee', '2026-11-22 20:41:40'),
(33, 1, 16, '2026-08', 'Transport scolaire - fatouma moussa - TEST', 5000.00, '2026-08-10', 'payee', '2026-11-22 20:41:40'),
(34, 1, 15, '2026-08', 'Transport scolaire - fatouma moussa - TEST', 5000.00, '2026-08-10', 'payee', '2026-11-22 20:41:40'),
(35, 1, 8, '2026-08', 'Transport scolaire - Mahad Daher - TEST', 5000.00, '2026-08-10', 'payee', '2026-11-22 20:41:40'),
(36, 1, 1, '2026-08', 'Transport scolaire - Yasmine Ali - TEST', 5000.00, '2026-08-10', 'payee', '2026-11-22 20:41:40'),
(37, 5, 19, '2026-07', 'Transport scolaire - Amina Hassan - TEST', 5000.00, '2026-07-10', 'payee', '2026-11-22 20:41:40'),
(38, 5, 17, '2026-07', 'Transport scolaire - Ilyas Farah - TEST', 5000.00, '2026-07-10', 'payee', '2026-11-22 20:41:40'),
(39, 2, 4, '2026-07', 'Transport scolaire - Khadar Ibrahim - TEST', 5000.00, '2026-07-10', 'payee', '2026-11-22 20:41:40'),
(40, 2, 3, '2026-07', 'Transport scolaire - Amina Ibrahim - TEST', 5000.00, '2026-07-10', 'payee', '2026-11-22 20:41:40'),
(41, 1, 22, '2026-07', 'Transport scolaire - Kadra Ismaël - TEST', 5000.00, '2026-07-10', 'payee', '2026-11-22 20:41:40'),
(42, 1, 16, '2026-07', 'Transport scolaire - fatouma moussa - TEST', 5000.00, '2026-07-10', 'payee', '2026-11-22 20:41:40'),
(43, 1, 15, '2026-07', 'Transport scolaire - fatouma moussa - TEST', 5000.00, '2026-07-10', 'payee', '2026-11-22 20:41:40'),
(44, 1, 8, '2026-07', 'Transport scolaire - Mahad Daher - TEST', 5000.00, '2026-07-10', 'payee', '2026-11-22 20:41:40'),
(45, 1, 1, '2026-07', 'Transport scolaire - Yasmine Ali - TEST', 5000.00, '2026-07-10', 'payee', '2026-11-22 20:41:40'),
(73, 2, 3, '2026-06', '[TEST] Transport scolaire 06/2026', 6000.00, '2026-06-10', 'payee', '2026-06-01 08:00:00'),
(74, 1, 1, '2026-06', '[TEST] Transport scolaire 06/2026', 5000.00, '2026-06-10', 'payee', '2026-06-01 08:00:00'),
(84, 4, 36, '2026-11', 'Transport scolaire · novembre 2026 · moussa mari', 5000.00, '2026-11-30', 'impayee', '2026-11-28 17:50:13');

-- --------------------------------------------------------

--
-- Structure de la table `financiers`
--

DROP TABLE IF EXISTS `financiers`;
CREATE TABLE IF NOT EXISTS `financiers` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `utilisateur_id` int NOT NULL,
  `poste` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_financiers_utilisateur` (`utilisateur_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `financiers`
--

INSERT INTO `financiers` (`id`, `utilisateur_id`, `poste`) VALUES
(1, 11, 'Responsable financier');

-- --------------------------------------------------------

--
-- Structure de la table `horaires`
--

DROP TABLE IF EXISTS `horaires`;
CREATE TABLE IF NOT EXISTS `horaires` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `itineraire_id` int UNSIGNED NOT NULL,
  `jour_semaine` tinyint UNSIGNED NOT NULL COMMENT '1=lundi ... 7=dimanche',
  `type` enum('matin','soir') COLLATE utf8mb4_unicode_ci NOT NULL,
  `heure_depart` time NOT NULL,
  `heure_arrivee` time NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_horaires` (`itineraire_id`,`jour_semaine`,`type`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `horaires`
--

INSERT INTO `horaires` (`id`, `itineraire_id`, `jour_semaine`, `type`, `heure_depart`, `heure_arrivee`) VALUES
(1, 1, 1, 'matin', '06:45:00', '07:30:00'),
(2, 1, 1, 'soir', '16:30:00', '17:15:00'),
(3, 1, 2, 'matin', '06:45:00', '07:30:00'),
(4, 1, 2, 'soir', '16:30:00', '17:15:00'),
(5, 1, 3, 'matin', '06:45:00', '07:30:00'),
(6, 1, 3, 'soir', '16:30:00', '17:15:00'),
(7, 1, 4, 'matin', '06:45:00', '07:30:00'),
(8, 1, 4, 'soir', '16:30:00', '17:15:00'),
(9, 1, 5, 'matin', '06:45:00', '07:30:00'),
(10, 1, 5, 'soir', '16:30:00', '17:15:00'),
(11, 2, 1, 'matin', '06:30:00', '07:25:00'),
(12, 2, 1, 'soir', '16:30:00', '17:25:00'),
(13, 2, 2, 'matin', '06:30:00', '07:25:00'),
(14, 2, 2, 'soir', '16:30:00', '17:25:00'),
(15, 2, 3, 'matin', '06:30:00', '07:25:00'),
(16, 2, 3, 'soir', '16:30:00', '17:25:00'),
(17, 2, 4, 'matin', '06:30:00', '07:25:00'),
(18, 2, 4, 'soir', '16:30:00', '17:25:00'),
(19, 2, 5, 'matin', '06:30:00', '07:25:00'),
(20, 2, 5, 'soir', '16:30:00', '17:25:00');

-- --------------------------------------------------------

--
-- Structure de la table `incidents`
--

DROP TABLE IF EXISTS `incidents`;
CREATE TABLE IF NOT EXISTS `incidents` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `trajet_id` int UNSIGNED NOT NULL,
  `type` enum('panne','accident','retard','autre') COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `date_heure` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_incidents_trajet` (`trajet_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `incidents`
--

INSERT INTO `incidents` (`id`, `trajet_id`, `type`, `description`, `date_heure`) VALUES
(1, 2, 'retard', 'Circulation dense à Ambouli, environ 5 minutes de retard.', '2026-10-01 08:52:48'),
(2, 4, 'retard', 'Circulation dense, environ 10 minutes de retard', '2026-10-07 07:11:47'),
(3, 9, 'retard', 'Attente prolongée à un arrêt, retard de 5 minutes', '2026-10-06 09:11:47');

-- --------------------------------------------------------

--
-- Structure de la table `itineraires`
--

DROP TABLE IF EXISTS `itineraires`;
CREATE TABLE IF NOT EXISTS `itineraires` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `chauffeur_id` int UNSIGNED DEFAULT NULL,
  `vehicule_id` int UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_itineraires_nom` (`nom`),
  KEY `idx_itineraires_chauffeur` (`chauffeur_id`),
  KEY `idx_itineraires_vehicule` (`vehicule_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `itineraires`
--

INSERT INTO `itineraires` (`id`, `nom`, `description`, `chauffeur_id`, `vehicule_id`) VALUES
(1, 'Ligne Balbala - École', 'Balbala vers l\'école en passant par Ambouli', NULL, NULL),
(2, 'Ligne Héron - École', 'Quartier Héron vers l\'école', NULL, NULL),
(3, 'LIGNE_heron', NULL, 1, 1),
(4, 'TEST - Ligne Balbala', 'Itinéraire de test', 3, 7);

-- --------------------------------------------------------

--
-- Structure de la table `messages`
--

DROP TABLE IF EXISTS `messages`;
CREATE TABLE IF NOT EXISTS `messages` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `chauffeur_id` int NOT NULL,
  `parent_id` int NOT NULL,
  `trajet_id` int DEFAULT NULL,
  `auteur` enum('chauffeur','parent') NOT NULL,
  `texte` varchar(500) NOT NULL,
  `date_envoi` datetime NOT NULL,
  `lu` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_messages_conversation` (`chauffeur_id`,`parent_id`,`date_envoi`)
) ENGINE=MyISAM AUTO_INCREMENT=67 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `messages`
--

INSERT INTO `messages` (`id`, `chauffeur_id`, `parent_id`, `trajet_id`, `auteur`, `texte`, `date_envoi`, `lu`) VALUES
(1, 3, 1, 107, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 14:58:07', 1),
(2, 3, 1, 107, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 14:58:33', 1),
(3, 3, 1, 107, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 14:58:34', 1),
(4, 3, 1, 107, 'chauffeur', 'slt', '2026-11-08 14:58:44', 1),
(5, 3, 1, NULL, 'parent', 'fatouma ne prend pas le bus aujourd\'hui.', '2026-11-08 15:10:20', 1),
(6, 3, 1, NULL, 'parent', 'J\'arrive dans 2 minutes, merci d\'attendre.', '2026-11-08 15:10:22', 1),
(7, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:23', 1),
(8, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:25', 1),
(9, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:26', 1),
(10, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:27', 1),
(11, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:28', 1),
(12, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:29', 1),
(13, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:29', 1),
(14, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:29', 1),
(15, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:29', 1),
(16, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:29', 1),
(17, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:29', 1),
(18, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:29', 1),
(19, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:29', 1),
(20, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:29', 1),
(21, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:29', 1),
(22, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:29', 1),
(23, 3, 1, 108, 'chauffeur', 'cc', '2026-11-08 16:14:29', 1),
(24, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:29', 1),
(25, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:29', 1),
(26, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:30', 1),
(27, 3, 1, 108, 'chauffeur', 'cc', '2026-11-08 16:14:30', 1),
(28, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:30', 1),
(29, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:30', 1),
(30, 3, 1, 108, 'chauffeur', 'cc', '2026-11-08 16:14:30', 1),
(31, 3, 1, 108, 'chauffeur', 'cc', '2026-11-08 16:14:30', 1),
(32, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:30', 1),
(33, 3, 1, 108, 'chauffeur', 'fatouma est bien monté(e) dans le bus.', '2026-11-08 16:14:30', 1),
(34, 3, 1, 108, 'chauffeur', 'cc', '2026-11-08 16:14:30', 1),
(35, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:30', 1),
(36, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:30', 1),
(37, 3, 1, 108, 'chauffeur', 'fatouma est bien monté(e) dans le bus.', '2026-11-08 16:14:30', 1),
(38, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:30', 1),
(39, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:30', 1),
(40, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:30', 1),
(41, 3, 1, 108, 'chauffeur', 'fatouma est bien monté(e) dans le bus.', '2026-11-08 16:14:30', 1),
(42, 3, 1, 108, 'chauffeur', 'fatouma est bien monté(e) dans le bus.', '2026-11-08 16:14:30', 1),
(43, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:30', 1),
(44, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:30', 1),
(45, 3, 1, 108, 'chauffeur', 'fatouma est bien monté(e) dans le bus.', '2026-11-08 16:14:30', 1),
(46, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:30', 1),
(47, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:30', 1),
(48, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:31', 1),
(49, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:31', 1),
(50, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:31', 1),
(51, 3, 1, 108, 'chauffeur', 'cc', '2026-11-08 16:14:31', 1),
(52, 3, 1, 108, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer fatouma.', '2026-11-08 16:14:31', 1),
(53, 3, 1, 108, 'chauffeur', 'fatouma est bien monté(e) dans le bus.', '2026-11-08 16:14:31', 1),
(54, 3, 1, 108, 'chauffeur', 'Je suis à l\'arrêt « Marché de Balbala », j\'attends fatouma.', '2026-11-08 16:14:31', 1),
(55, 3, 1, 108, 'chauffeur', 'Le bus arrive bientôt à « École ». Merci d\'être à l\'arrêt.', '2026-11-08 16:14:31', 1),
(56, 3, 5, 109, 'chauffeur', 'slt prepare les enfants', '2026-11-09 08:29:55', 0),
(57, 3, 1, 109, 'chauffeur', 'slt prepare les enfants', '2026-11-09 08:30:23', 1),
(58, 3, 1, NULL, 'parent', 'daccord chauffeur', '2026-11-09 08:31:20', 1),
(59, 3, 5, 109, 'chauffeur', 'Le bus arrive à l\'arrêt « Marché de Balbala ». Merci de préparer Ilyas.', '2026-11-09 08:43:43', 0),
(60, 3, 1, 109, 'chauffeur', 'fatouma est bien arrivé(e) à l\'école.', '2026-11-09 08:46:36', 1),
(61, 3, 1, 109, 'chauffeur', 'Le bus a environ 10 minutes de retard.', '2026-11-09 09:36:52', 1),
(62, 3, 1, 109, 'chauffeur', 'Le bus a environ 10 minutes de retard.', '2026-11-09 09:37:10', 1),
(63, 1, 1, NULL, 'parent', 'slt', '2026-11-19 21:19:35', 1),
(64, 1, 1, NULL, 'parent', 'slt', '2026-11-19 21:19:54', 1),
(65, 1, 1, NULL, 'parent', 'salut', '2026-11-29 11:52:55', 1),
(66, 1, 1, 57, 'chauffeur', 'wesh je viens mtn', '2026-11-29 11:54:07', 1);

-- --------------------------------------------------------

--
-- Structure de la table `messages_contact`
--

DROP TABLE IF EXISTS `messages_contact`;
CREATE TABLE IF NOT EXISTS `messages_contact` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `sujet` varchar(150) DEFAULT NULL,
  `message` text NOT NULL,
  `lu` tinyint(1) NOT NULL DEFAULT '0',
  `date_envoi` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `utilisateur_id` int UNSIGNED NOT NULL,
  `trajet_id` int UNSIGNED DEFAULT NULL,
  `type` enum('depart','retard','changement_itineraire','arrivee','incident','autre') COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lue` tinyint(1) NOT NULL DEFAULT '0',
  `date_envoi` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_utilisateur` (`utilisateur_id`,`lue`),
  KEY `idx_notif_trajet` (`trajet_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `notifications`
--

INSERT INTO `notifications` (`id`, `utilisateur_id`, `trajet_id`, `type`, `message`, `lue`, `date_envoi`) VALUES
(1, 4, 1, 'arrivee', 'Le bus est arrivé à l\'école, vos enfants sont descendus.', 1, '2026-10-01 09:00:48'),
(3, 4, 2, 'depart', 'Le bus a quitté Balbala - Carrefour.', 0, '2026-10-01 09:00:48');

-- --------------------------------------------------------

--
-- Structure de la table `paiements`
--

DROP TABLE IF EXISTS `paiements`;
CREATE TABLE IF NOT EXISTS `paiements` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `facture_id` int NOT NULL,
  `parent_id` int NOT NULL,
  `montant` decimal(12,2) NOT NULL,
  `devise` char(3) COLLATE utf8mb4_unicode_ci NOT NULL,
  `methode` enum('carte','waafi','dmoney','cacpay','especes') COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_client` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `transaction_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `compte_payeur` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `libelle` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `statut` enum('en_attente','reussi','echoue','rembourse_partiel','rembourse') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  `message` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_creation` datetime NOT NULL,
  `date_paiement` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_paiements_reference` (`reference`),
  KEY `idx_paiements_facture` (`facture_id`),
  KEY `idx_paiements_parent` (`parent_id`),
  KEY `idx_paiements_date` (`date_paiement`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `paiements`
--

INSERT INTO `paiements` (`id`, `facture_id`, `parent_id`, `montant`, `devise`, `methode`, `reference`, `reference_client`, `transaction_id`, `compte_payeur`, `libelle`, `statut`, `message`, `date_creation`, `date_paiement`) VALUES
(1, 73, 2, 6000.00, 'DJF', 'cacpay', 'TEST-73', 'SMS000073', 'TXN-TEST-73', '77123456', 'CAC Pay · 77123456', 'reussi', 'Paiement validé par le service financier', '2026-06-03 09:30:00', '2026-06-03 09:30:00'),
(2, 74, 1, 5000.00, 'DJF', 'especes', 'TEST-74', NULL, 'TXN-TEST-74', NULL, 'Espèces au bureau', 'reussi', 'Paiement validé par le service financier', '2026-06-04 09:30:00', '2026-06-04 09:30:00'),
(3, 6, 1, 5000.00, 'DJF', 'waafi', 'TS261128182826F76EB7', 'TXT02145', NULL, '77526100', 'Waafi · 77526100', 'reussi', 'Validé par le financier depuis le tableau de bord', '2026-11-28 18:28:26', '2026-11-28 18:35:29'),
(4, 7, 1, 5000.00, 'DJF', 'dmoney', 'TS2611281829274C8A79', '7TFG', NULL, '77526100', 'D-Money · 77526100', 'reussi', 'Validé par le financier depuis le tableau de bord', '2026-11-28 18:29:27', '2026-11-28 18:35:34'),
(5, 8, 1, 5000.00, 'DJF', 'carte', 'TS261128183400A6ACBB', NULL, NULL, NULL, 'Carte bancaire •••• 4242', 'rembourse_partiel', 'Validé par le financier depuis le tableau de bord', '2026-11-28 18:34:00', '2026-11-28 18:37:29'),
(6, 9, 1, 5000.00, 'DJF', 'especes', 'TS261129114546598A29', NULL, NULL, NULL, 'Espèces au bureau', 'reussi', 'Validé par le financier depuis le tableau de bord', '2026-11-29 11:45:46', '2026-11-29 11:48:44');

-- --------------------------------------------------------

--
-- Structure de la table `parents`
--

DROP TABLE IF EXISTS `parents`;
CREATE TABLE IF NOT EXISTS `parents` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `utilisateur_id` int UNSIGNED NOT NULL,
  `adresse` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_parents_utilisateur` (`utilisateur_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `parents`
--

INSERT INTO `parents` (`id`, `utilisateur_id`, `adresse`) VALUES
(1, 4, 'Balbala, Djibouti'),
(2, 5, 'Héron'),
(4, 7, 'Arta'),
(5, 9, 'Balbala cadi');

-- --------------------------------------------------------

--
-- Structure de la table `parent_eleve`
--

DROP TABLE IF EXISTS `parent_eleve`;
CREATE TABLE IF NOT EXISTS `parent_eleve` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` int UNSIGNED NOT NULL,
  `eleve_id` int UNSIGNED NOT NULL,
  `lien` enum('pere','mere','tuteur') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tuteur',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_parent_eleve` (`parent_id`,`eleve_id`),
  KEY `idx_parent_eleve_eleve` (`eleve_id`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `parent_eleve`
--

INSERT INTO `parent_eleve` (`id`, `parent_id`, `eleve_id`, `lien`) VALUES
(1, 1, 1, 'mere'),
(3, 2, 3, 'mere'),
(4, 2, 4, 'mere'),
(9, 1, 8, 'mere'),
(10, 1, 16, 'mere'),
(11, 5, 17, 'mere'),
(12, 5, 19, 'mere'),
(14, 1, 15, 'mere'),
(15, 1, 22, 'mere'),
(30, 4, 36, 'pere');

-- --------------------------------------------------------

--
-- Structure de la table `positions_bus`
--

DROP TABLE IF EXISTS `positions_bus`;
CREATE TABLE IF NOT EXISTS `positions_bus` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `trajet_id` int UNSIGNED NOT NULL,
  `latitude` decimal(9,6) NOT NULL,
  `longitude` decimal(9,6) NOT NULL,
  `precision_m` smallint UNSIGNED DEFAULT NULL,
  `date_heure` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_positions_trajet` (`trajet_id`,`date_heure`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `positions_bus`
--

INSERT INTO `positions_bus` (`id`, `trajet_id`, `latitude`, `longitude`, `precision_m`, `date_heure`) VALUES
(1, 42, 11.560900, 43.122400, 11722, '2026-11-08 13:39:15'),
(2, 107, 11.560900, 43.122400, 11722, '2026-11-08 14:12:47'),
(3, 107, 11.560900, 43.122400, 11722, '2026-11-08 14:14:01'),
(4, 107, 11.560900, 43.122400, 11722, '2026-11-08 14:16:24'),
(5, 107, 11.560900, 43.122400, 11722, '2026-11-08 14:16:29'),
(6, 107, 11.560900, 43.122400, 11722, '2026-11-08 14:16:34'),
(7, 107, 11.560900, 43.122400, 11722, '2026-11-08 14:17:09'),
(8, 108, 11.560900, 43.122400, 11722, '2026-11-08 14:18:03'),
(9, 108, 11.560900, 43.122400, 11722, '2026-11-08 14:18:43'),
(10, 108, 11.560900, 43.122400, 11722, '2026-11-08 14:18:51'),
(11, 108, 11.560900, 43.122400, 11722, '2026-11-08 14:18:58'),
(12, 108, 11.560900, 43.122400, 11722, '2026-11-08 14:19:04'),
(13, 108, 11.560900, 43.122400, 11722, '2026-11-08 14:19:09'),
(14, 108, 11.560900, 43.122400, 11722, '2026-11-08 14:19:17');

-- --------------------------------------------------------

--
-- Structure de la table `positions_gps`
--

DROP TABLE IF EXISTS `positions_gps`;
CREATE TABLE IF NOT EXISTS `positions_gps` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `trajet_id` int UNSIGNED NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `vitesse` decimal(5,2) DEFAULT NULL COMMENT 'km/h',
  `date_heure` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gps_trajet_date` (`trajet_id`,`date_heure`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `positions_gps`
--

INSERT INTO `positions_gps` (`id`, `trajet_id`, `latitude`, `longitude`, `vitesse`, `date_heure`) VALUES
(1, 2, 11.54360000, 43.09220000, 0.00, '2026-10-01 08:40:48'),
(2, 2, 11.54500000, 43.09900000, 32.50, '2026-10-01 08:45:48'),
(3, 2, 11.54800000, 43.10500000, 28.00, '2026-10-01 08:50:48'),
(4, 2, 11.54900000, 43.12000000, 41.00, '2026-10-01 08:55:48'),
(5, 2, 11.55000000, 43.13500000, 35.00, '2026-10-01 09:00:48');

-- --------------------------------------------------------

--
-- Structure de la table `preinscriptions`
--

DROP TABLE IF EXISTS `preinscriptions`;
CREATE TABLE IF NOT EXISTS `preinscriptions` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference` varchar(20) DEFAULT NULL,
  `parent_nom` varchar(100) NOT NULL,
  `parent_prenom` varchar(100) NOT NULL,
  `parent_lien` enum('pere','mere','tuteur') NOT NULL DEFAULT 'mere',
  `parent_email` varchar(150) NOT NULL,
  `parent_telephone` varchar(30) NOT NULL,
  `adresse` varchar(255) DEFAULT NULL,
  `eleve_nom` varchar(100) NOT NULL,
  `eleve_prenom` varchar(100) NOT NULL,
  `date_naissance` date NOT NULL,
  `classe_id` int DEFAULT NULL,
  `itineraire_id` int DEFAULT NULL,
  `arret_souhaite` varchar(150) DEFAULT NULL,
  `remarques` varchar(500) DEFAULT NULL,
  `statut` enum('nouvelle','en_cours','acceptee','refusee') NOT NULL DEFAULT 'nouvelle',
  `ip` varchar(45) DEFAULT NULL,
  `date_creation` datetime NOT NULL,
  `matricule` varchar(30) DEFAULT NULL,
  `eleve_id` int UNSIGNED DEFAULT NULL,
  `parent_id` int UNSIGNED DEFAULT NULL,
  `traite_par` int UNSIGNED DEFAULT NULL,
  `date_traitement` datetime DEFAULT NULL,
  `motif_refus` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pre_statut` (`statut`,`date_creation`),
  KEY `idx_pre_email` (`parent_email`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `preinscriptions`
--

INSERT INTO `preinscriptions` (`id`, `reference`, `parent_nom`, `parent_prenom`, `parent_lien`, `parent_email`, `parent_telephone`, `adresse`, `eleve_nom`, `eleve_prenom`, `date_naissance`, `classe_id`, `itineraire_id`, `arret_souhaite`, `remarques`, `statut`, `ip`, `date_creation`, `matricule`, `eleve_id`, `parent_id`, `traite_par`, `date_traitement`, `motif_refus`) VALUES
(1, 'PRE-2026-00001', 'moussa', 'houssein', 'pere', 'moussa@gmail.com', '77526100', 'wahli-daba', 'mari', 'moussa', '2009-02-02', 3, 1, 'devant le marché', NULL, '', '::1', '2026-11-22 23:29:23', 'TS1462', 36, 4, 1, '2026-11-28 17:22:27', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `presences`
--

DROP TABLE IF EXISTS `presences`;
CREATE TABLE IF NOT EXISTS `presences` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `trajet_id` int UNSIGNED NOT NULL,
  `eleve_id` int UNSIGNED NOT NULL,
  `arret_id` int UNSIGNED DEFAULT NULL,
  `statut` enum('monte','descendu','absent') COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_heure` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_presences_trajet` (`trajet_id`),
  KEY `idx_presences_eleve` (`eleve_id`),
  KEY `idx_presences_arret` (`arret_id`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `presences`
--

INSERT INTO `presences` (`id`, `trajet_id`, `eleve_id`, `arret_id`, `statut`, `date_heure`) VALUES
(1, 1, 1, 1, 'monte', '2026-09-30 09:00:48'),
(5, 1, 1, 4, 'descendu', '2026-09-30 09:00:48'),
(8, 2, 1, 1, 'monte', '2026-10-01 08:40:48'),
(11, 107, 18, 10, 'monte', '2026-11-08 11:16:24'),
(12, 107, 17, 10, 'monte', '2026-11-08 11:16:25'),
(13, 107, 20, 12, 'monte', '2026-11-08 11:16:29'),
(14, 107, 22, 13, 'monte', '2026-11-08 11:16:32'),
(15, 107, 20, 14, 'descendu', '2026-11-08 11:16:34'),
(16, 107, 18, 14, 'descendu', '2026-11-08 11:16:34'),
(17, 107, 17, 14, 'descendu', '2026-11-08 11:16:34'),
(18, 107, 22, 14, 'descendu', '2026-11-08 11:16:34'),
(19, 108, 21, 14, 'monte', '2026-11-08 11:18:03'),
(21, 108, 18, 14, 'monte', '2026-11-08 11:18:40'),
(22, 108, 20, 14, 'monte', '2026-11-08 11:18:51'),
(23, 108, 17, 14, 'monte', '2026-11-08 11:18:51'),
(24, 108, 19, 14, 'monte', '2026-11-08 11:18:51'),
(25, 108, 22, 14, 'monte', '2026-11-08 11:18:51'),
(26, 108, 22, 13, 'descendu', '2026-11-08 11:18:57'),
(27, 108, 20, 12, 'descendu', '2026-11-08 11:19:00'),
(28, 108, 18, 10, 'descendu', '2026-11-08 11:19:03'),
(29, 108, 19, 11, 'descendu', '2026-11-08 11:19:06'),
(30, 108, 21, 12, 'descendu', '2026-11-08 11:19:09'),
(31, 108, 17, 10, 'descendu', '2026-11-08 11:19:13');

-- --------------------------------------------------------

--
-- Structure de la table `reclamations`
--

DROP TABLE IF EXISTS `reclamations`;
CREATE TABLE IF NOT EXISTS `reclamations` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` int NOT NULL,
  `eleve_id` int NOT NULL,
  `chauffeur_id` int NOT NULL,
  `facture_id` int NOT NULL,
  `jours_absence` tinyint UNSIGNED NOT NULL,
  `statut` enum('en_attente','remboursee','rejetee') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  `remboursement_id` int DEFAULT NULL,
  `date_creation` datetime NOT NULL,
  `date_traitement` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_reclamations_statut` (`statut`),
  KEY `idx_reclamations_parent` (`parent_id`),
  KEY `idx_reclamations_chauffeur` (`chauffeur_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `reclamations`
--

INSERT INTO `reclamations` (`id`, `parent_id`, `eleve_id`, `chauffeur_id`, `facture_id`, `jours_absence`, `statut`, `remboursement_id`, `date_creation`, `date_traitement`) VALUES
(1, 1, 22, 3, 5, 4, 'en_attente', NULL, '2026-11-22 22:27:06', NULL),
(2, 1, 16, 1, 15, 10, 'en_attente', NULL, '2026-11-23 08:15:25', NULL),
(3, 1, 8, 2, 17, 10, 'en_attente', NULL, '2026-11-28 18:05:53', NULL),
(4, 1, 8, 2, 8, 3, 'remboursee', 1, '2026-11-28 18:38:20', '2026-11-28 18:42:56');

-- --------------------------------------------------------

--
-- Structure de la table `remboursements`
--

DROP TABLE IF EXISTS `remboursements`;
CREATE TABLE IF NOT EXISTS `remboursements` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `paiement_id` int NOT NULL,
  `montant` decimal(12,2) NOT NULL,
  `motif` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `detail_calcul` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `statut` enum('en_cours','effectue','a_faire_manuellement','echoue') COLLATE utf8mb4_unicode_ci NOT NULL,
  `transaction_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `financier_id` int NOT NULL,
  `date_creation` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_remboursements_paiement` (`paiement_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `remboursements`
--

INSERT INTO `remboursements` (`id`, `paiement_id`, `montant`, `motif`, `detail_calcul`, `statut`, `transaction_id`, `message`, `financier_id`, `date_creation`) VALUES
(1, 5, 500.00, 'Réclamation n°4 : chauffeur Moussa Hassan absent 3 jour(s)', '5 000 FDJ ÷ 30 = 167 FDJ par jour × 3 jours = 500 FDJ', 'a_faire_manuellement', NULL, 'À envoyer au parent : Carte bancaire •••• 4242', 11, '2026-11-28 18:42:56');

-- --------------------------------------------------------

--
-- Structure de la table `tentatives_connexion`
--

DROP TABLE IF EXISTS `tentatives_connexion`;
CREATE TABLE IF NOT EXISTS `tentatives_connexion` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_essai` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tentatives_ip` (`ip`,`date_essai`),
  KEY `idx_tentatives_email` (`email`,`date_essai`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `tentatives_connexion`
--

INSERT INTO `tentatives_connexion` (`id`, `ip`, `email`, `date_essai`) VALUES
(13, '::1', 'parent@test.com', '2026-11-28 18:27:00'),
(14, '::1', 'parent@test.com', '2026-11-28 18:27:06');

-- --------------------------------------------------------

--
-- Structure de la table `trajets`
--

DROP TABLE IF EXISTS `trajets`;
CREATE TABLE IF NOT EXISTS `trajets` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `itineraire_id` int UNSIGNED NOT NULL,
  `vehicule_id` int UNSIGNED NOT NULL,
  `chauffeur_id` int UNSIGNED NOT NULL,
  `date_trajet` date NOT NULL,
  `heure_debut` time DEFAULT NULL,
  `heure_fin` time DEFAULT NULL,
  `statut` enum('prevu','en_cours','termine','annule') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'prevu',
  PRIMARY KEY (`id`),
  KEY `idx_trajets_date` (`date_trajet`,`statut`),
  KEY `idx_trajets_itineraire` (`itineraire_id`),
  KEY `idx_trajets_vehicule` (`vehicule_id`),
  KEY `idx_trajets_chauffeur` (`chauffeur_id`)
) ENGINE=InnoDB AUTO_INCREMENT=110 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `trajets`
--

INSERT INTO `trajets` (`id`, `itineraire_id`, `vehicule_id`, `chauffeur_id`, `date_trajet`, `heure_debut`, `heure_fin`, `statut`) VALUES
(1, 1, 1, 1, '2026-09-30', '06:45:00', '07:32:00', 'termine'),
(2, 1, 1, 1, '2026-10-01', '06:45:00', NULL, 'en_cours'),
(3, 2, 2, 2, '2026-10-02', NULL, NULL, 'prevu'),
(4, 1, 1, 1, '2026-10-07', '06:45:00', '07:32:00', 'termine'),
(5, 2, 2, 2, '2026-10-07', '07:00:00', NULL, 'en_cours'),
(6, 1, 1, 1, '2026-10-07', '16:00:00', NULL, 'prevu'),
(7, 2, 4, 2, '2026-10-07', '16:15:00', NULL, 'prevu'),
(8, 1, 4, 1, '2026-10-07', '12:00:00', NULL, 'annule'),
(9, 1, 1, 1, '2026-10-06', '06:45:00', '07:30:00', 'termine'),
(10, 2, 2, 2, '2026-10-06', '07:00:00', '07:50:00', 'termine'),
(11, 1, 1, 1, '2026-10-06', '16:00:00', '16:45:00', 'termine'),
(12, 1, 1, 1, '2026-10-05', '06:45:00', '07:28:00', 'termine'),
(13, 2, 2, 2, '2026-10-05', '07:00:00', '07:48:00', 'termine'),
(14, 1, 1, 1, '2026-10-05', '16:00:00', '16:40:00', 'termine'),
(15, 2, 2, 2, '2026-10-05', '16:15:00', '17:00:00', 'termine'),
(16, 1, 1, 1, '2026-10-04', '06:45:00', '07:35:00', 'termine'),
(17, 2, 2, 2, '2026-10-04', '07:00:00', '07:52:00', 'termine'),
(18, 1, 1, 1, '2026-10-03', '06:45:00', '07:30:00', 'termine'),
(19, 1, 1, 1, '2026-10-03', '16:00:00', '16:42:00', 'termine'),
(20, 2, 2, 2, '2026-10-03', '16:15:00', '17:05:00', 'termine'),
(21, 2, 4, 2, '2026-10-03', '12:00:00', '12:40:00', 'termine'),
(22, 1, 1, 1, '2026-10-02', '06:45:00', '07:33:00', 'termine'),
(23, 2, 2, 2, '2026-10-01', '07:00:00', '07:49:00', 'termine'),
(24, 1, 1, 1, '2026-10-01', '16:00:00', '16:44:00', 'termine'),
(25, 1, 1, 1, '2026-10-10', '06:45:00', '07:30:00', 'prevu'),
(26, 1, 1, 1, '2026-10-10', '07:30:00', '08:15:00', 'en_cours'),
(27, 1, 1, 1, '2026-10-10', '12:30:00', '13:15:00', 'termine'),
(28, 1, 1, 1, '2026-10-09', '06:45:00', '07:30:00', 'termine'),
(29, 1, 1, 1, '2026-10-09', '12:30:00', '13:15:00', 'termine'),
(30, 1, 1, 1, '2026-10-08', '06:45:00', '07:30:00', 'termine'),
(31, 1, 1, 1, '2026-10-07', '06:45:00', '07:30:00', 'termine'),
(32, 1, 1, 1, '2026-10-06', '06:45:00', '07:30:00', 'annule'),
(33, 1, 1, 1, '2026-10-05', '06:45:00', '07:30:00', 'termine'),
(38, 1, 1, 1, '2026-10-12', '07:00:00', '08:00:00', 'prevu'),
(39, 1, 2, 2, '2026-10-12', '08:00:00', '09:00:00', 'en_cours'),
(40, 1, 3, 1, '2026-10-12', '12:00:00', '13:00:00', 'termine'),
(41, 1, 4, 2, '2026-10-12', '16:00:00', '17:00:00', 'annule'),
(42, 3, 1, 1, '2026-11-08', '07:30:00', '09:30:00', 'termine'),
(43, 3, 1, 1, '2026-11-09', '07:30:00', '09:30:00', 'prevu'),
(44, 3, 1, 1, '2026-11-10', '07:30:00', '09:30:00', 'prevu'),
(45, 3, 1, 1, '2026-11-11', '07:30:00', '09:30:00', 'prevu'),
(46, 3, 1, 1, '2026-11-12', '07:30:00', '09:30:00', 'prevu'),
(47, 3, 1, 1, '2026-11-15', '07:30:00', '09:30:00', 'prevu'),
(48, 3, 1, 1, '2026-11-16', '07:30:00', '09:30:00', 'prevu'),
(49, 3, 1, 1, '2026-11-17', '07:30:00', '09:30:00', 'prevu'),
(50, 3, 1, 1, '2026-11-18', '07:30:00', '09:30:00', 'prevu'),
(51, 3, 1, 1, '2026-11-19', '07:30:00', '09:30:00', 'prevu'),
(52, 3, 1, 1, '2026-11-22', '07:30:00', '09:30:00', 'prevu'),
(53, 3, 1, 1, '2026-11-23', '07:30:00', '09:30:00', 'prevu'),
(54, 3, 1, 1, '2026-11-24', '07:30:00', '09:30:00', 'prevu'),
(55, 3, 1, 1, '2026-11-25', '07:30:00', '09:30:00', 'prevu'),
(56, 3, 1, 1, '2026-11-26', '07:30:00', '09:30:00', 'prevu'),
(57, 3, 1, 1, '2026-11-29', '07:30:00', '09:30:00', 'prevu'),
(58, 3, 1, 1, '2026-11-30', '07:30:00', '09:30:00', 'prevu'),
(59, 3, 1, 1, '2026-12-01', '07:30:00', '09:30:00', 'prevu'),
(60, 3, 1, 1, '2026-12-02', '07:30:00', '09:30:00', 'prevu'),
(61, 3, 1, 1, '2026-12-03', '07:30:00', '09:30:00', 'prevu'),
(62, 3, 1, 1, '2026-12-06', '07:30:00', '09:30:00', 'prevu'),
(63, 3, 1, 1, '2026-12-07', '07:30:00', '09:30:00', 'prevu'),
(64, 3, 1, 1, '2026-12-08', '07:30:00', '09:30:00', 'prevu'),
(65, 3, 1, 1, '2026-12-09', '07:30:00', '09:30:00', 'prevu'),
(66, 3, 1, 1, '2026-12-10', '07:30:00', '09:30:00', 'prevu'),
(67, 3, 1, 1, '2026-12-13', '07:30:00', '09:30:00', 'prevu'),
(68, 3, 1, 1, '2026-12-14', '07:30:00', '09:30:00', 'prevu'),
(69, 3, 1, 1, '2026-12-15', '07:30:00', '09:30:00', 'prevu'),
(70, 3, 1, 1, '2026-12-16', '07:30:00', '09:30:00', 'prevu'),
(71, 3, 1, 1, '2026-12-17', '07:30:00', '09:30:00', 'prevu'),
(72, 3, 1, 1, '2026-12-20', '07:30:00', '09:30:00', 'prevu'),
(73, 3, 1, 1, '2026-12-21', '07:30:00', '09:30:00', 'prevu'),
(74, 3, 1, 1, '2026-12-22', '07:30:00', '09:30:00', 'prevu'),
(75, 3, 1, 1, '2026-12-23', '07:30:00', '09:30:00', 'prevu'),
(76, 3, 1, 1, '2026-12-24', '07:30:00', '09:30:00', 'prevu'),
(77, 3, 1, 1, '2026-12-27', '07:30:00', '09:30:00', 'prevu'),
(78, 3, 1, 1, '2026-12-28', '07:30:00', '09:30:00', 'prevu'),
(79, 3, 1, 1, '2026-12-29', '07:30:00', '09:30:00', 'prevu'),
(80, 3, 1, 1, '2026-12-30', '07:30:00', '09:30:00', 'prevu'),
(81, 3, 1, 1, '2026-12-31', '07:30:00', '09:30:00', 'prevu'),
(82, 3, 1, 1, '2027-01-03', '07:30:00', '09:30:00', 'prevu'),
(83, 3, 1, 1, '2027-01-04', '07:30:00', '09:30:00', 'prevu'),
(84, 3, 1, 1, '2027-01-05', '07:30:00', '09:30:00', 'prevu'),
(85, 3, 1, 1, '2027-01-06', '07:30:00', '09:30:00', 'prevu'),
(86, 3, 1, 1, '2027-01-07', '07:30:00', '09:30:00', 'prevu'),
(87, 3, 1, 1, '2027-01-10', '07:30:00', '09:30:00', 'prevu'),
(88, 3, 1, 1, '2027-01-11', '07:30:00', '09:30:00', 'prevu'),
(89, 3, 1, 1, '2027-01-12', '07:30:00', '09:30:00', 'prevu'),
(90, 3, 1, 1, '2027-01-13', '07:30:00', '09:30:00', 'prevu'),
(91, 3, 1, 1, '2027-01-14', '07:30:00', '09:30:00', 'prevu'),
(92, 3, 1, 1, '2027-01-17', '07:30:00', '09:30:00', 'prevu'),
(93, 3, 1, 1, '2027-01-18', '07:30:00', '09:30:00', 'prevu'),
(94, 3, 1, 1, '2027-01-19', '07:30:00', '09:30:00', 'prevu'),
(95, 3, 1, 1, '2027-01-20', '07:30:00', '09:30:00', 'prevu'),
(96, 3, 1, 1, '2027-01-21', '07:30:00', '09:30:00', 'prevu'),
(97, 3, 1, 1, '2027-01-24', '07:30:00', '09:30:00', 'prevu'),
(98, 3, 1, 1, '2027-01-25', '07:30:00', '09:30:00', 'prevu'),
(99, 3, 1, 1, '2027-01-26', '07:30:00', '09:30:00', 'prevu'),
(100, 3, 1, 1, '2027-01-27', '07:30:00', '09:30:00', 'prevu'),
(101, 3, 1, 1, '2027-01-28', '07:30:00', '09:30:00', 'prevu'),
(102, 3, 1, 1, '2027-01-31', '07:30:00', '09:30:00', 'prevu'),
(103, 3, 1, 1, '2027-02-01', '07:30:00', '09:30:00', 'prevu'),
(104, 3, 1, 1, '2027-02-02', '07:30:00', '09:30:00', 'prevu'),
(105, 3, 1, 1, '2027-02-03', '07:30:00', '09:30:00', 'prevu'),
(106, 3, 1, 1, '2027-02-04', '07:30:00', '09:30:00', 'prevu'),
(107, 4, 7, 3, '2026-11-08', '06:30:00', '07:15:00', 'termine'),
(108, 4, 7, 3, '2026-11-08', '12:30:00', '13:15:00', 'termine'),
(109, 4, 7, 3, '2026-11-09', '06:30:00', '07:15:00', 'prevu');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

DROP TABLE IF EXISTS `utilisateurs`;
CREATE TABLE IF NOT EXISTS `utilisateurs` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telephone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mot_de_passe` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','chauffeur','parent','financier') COLLATE utf8mb4_unicode_ci NOT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `date_creation` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_utilisateurs_email` (`email`),
  KEY `idx_utilisateurs_role` (`role`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id`, `nom`, `prenom`, `email`, `telephone`, `mot_de_passe`, `role`, `actif`, `date_creation`) VALUES
(1, 'Admin', 'Principal', 'admin@test.com', '77000001', '$2y$10$CkbCXkEa8SeZwhS87JHoouT68oPuZyKL.qMAPsU2CYswNocUsCy8O', 'admin', 1, '2026-10-01 09:00:47'),
(2, 'Omar', 'Ahmed', 'chauffeur1@test.com', '77000002', '$2y$10$CkbCXkEa8SeZwhS87JHoouT68oPuZyKL.qMAPsU2CYswNocUsCy8O', 'chauffeur', 1, '2026-10-01 09:00:47'),
(3, 'Hassan', 'Moussa', 'chauffeur2@test.com', '77000003', '$2y$10$EVb5JoVqf1wP8s.vSaUJ3uqO7WqcZsxT8XMGxfbm/GngbyU1Co9/e', 'chauffeur', 0, '2026-10-01 09:00:47'),
(4, 'Ali', 'Fatouma', 'parent1@test.com', '77000004', '$2y$10$CkbCXkEa8SeZwhS87JHoouT68oPuZyKL.qMAPsU2CYswNocUsCy8O', 'parent', 1, '2026-10-01 09:00:47'),
(5, 'Ibrahim', 'Sahra', 'parent2@test.com', '77000005', '$2y$10$CkbCXkEa8SeZwhS87JHoouT68oPuZyKL.qMAPsU2CYswNocUsCy8O', 'parent', 1, '2026-10-01 09:00:47'),
(7, 'moussa', 'houssein', 'moussa@gmail.com', '77526100', '$2y$10$BRTMS2ZdjVcDeJqs1EYw4uIMu.Xf1iJNjuHmRQ579NsHdUDUOvJni', 'parent', 1, '2026-11-04 11:36:32'),
(8, 'Robleh', 'Moussa', 'chauffeur.test@transport.dj', '77 10 20 30', '$2y$10$xhXxi9QC7P3fJw.whTsGheKGOe0XSayKHYJsv0VNSJSDVqP/CoBvO', 'chauffeur', 1, '2026-11-08 11:07:15'),
(9, 'Farah', 'Halima', 'parent.test@transport.dj', '77 12 34 56', '$2y$10$xhXxi9QC7P3fJw.whTsGheKGOe0XSayKHYJsv0VNSJSDVqP/CoBvO', 'parent', 1, '2026-11-08 11:07:15'),
(10, 'ali', 'med', 'finance@gmail', '77052123', '$2y$10$z1kG4Pj807aanoCm0Sizn.0xy2njFiILoyspMic9KH5syfE0BHvfG', 'financier', 1, '2026-11-21 13:39:00'),
(11, 'Financier', 'Compte', 'financier@transport.dj', '+253 77 00 00 00', '$2y$10$z1kG4Pj807aanoCm0Sizn.0xy2njFiILoyspMic9KH5syfE0BHvfG', 'financier', 1, '2026-11-22 10:10:41');

-- --------------------------------------------------------

--
-- Structure de la table `vehicules`
--

DROP TABLE IF EXISTS `vehicules`;
CREATE TABLE IF NOT EXISTS `vehicules` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `immatriculation` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `marque` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `capacite` smallint UNSIGNED NOT NULL,
  `etat` enum('disponible','en_service','en_maintenance','hors_service') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'disponible',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vehicules_immat` (`immatriculation`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `vehicules`
--

INSERT INTO `vehicules` (`id`, `immatriculation`, `marque`, `capacite`, `etat`) VALUES
(1, 'DJ-1001-A', 'Toyota Coaster', 30, 'en_service'),
(2, 'DJ-1002-B', 'Mitsubishi Rosa', 25, 'disponible'),
(3, 'DJ-1003-C', 'Toyota Hiace', 15, 'en_maintenance'),
(4, 'DJ-1004-D', 'toyota', 12, 'disponible'),
(5, 'DJ-1005-E', 'Isuzu Journey', 20, 'hors_service'),
(6, 'SI253', 'IZUZU', 15, 'disponible'),
(7, 'TEST 001', 'Toyota Coaster', 30, 'disponible');

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `affectations_eleves`
--
ALTER TABLE `affectations_eleves`
  ADD CONSTRAINT `fk_aff_descente` FOREIGN KEY (`arret_descente_id`) REFERENCES `arrets` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_aff_eleve` FOREIGN KEY (`eleve_id`) REFERENCES `eleves` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_aff_itineraire` FOREIGN KEY (`itineraire_id`) REFERENCES `itineraires` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_aff_montee` FOREIGN KEY (`arret_montee_id`) REFERENCES `arrets` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Contraintes pour la table `arrets`
--
ALTER TABLE `arrets`
  ADD CONSTRAINT `fk_arrets_itineraire` FOREIGN KEY (`itineraire_id`) REFERENCES `itineraires` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `chauffeurs`
--
ALTER TABLE `chauffeurs`
  ADD CONSTRAINT `fk_chauffeurs_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `eleves`
--
ALTER TABLE `eleves`
  ADD CONSTRAINT `fk_eleves_classe` FOREIGN KEY (`classe_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Contraintes pour la table `horaires`
--
ALTER TABLE `horaires`
  ADD CONSTRAINT `fk_horaires_itineraire` FOREIGN KEY (`itineraire_id`) REFERENCES `itineraires` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `incidents`
--
ALTER TABLE `incidents`
  ADD CONSTRAINT `fk_incidents_trajet` FOREIGN KEY (`trajet_id`) REFERENCES `trajets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `itineraires`
--
ALTER TABLE `itineraires`
  ADD CONSTRAINT `fk_itineraires_chauffeurs` FOREIGN KEY (`chauffeur_id`) REFERENCES `chauffeurs` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_itineraires_vehicule` FOREIGN KEY (`vehicule_id`) REFERENCES `vehicules` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notif_trajet` FOREIGN KEY (`trajet_id`) REFERENCES `trajets` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notif_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `parents`
--
ALTER TABLE `parents`
  ADD CONSTRAINT `fk_parents_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `parent_eleve`
--
ALTER TABLE `parent_eleve`
  ADD CONSTRAINT `fk_pe_eleve` FOREIGN KEY (`eleve_id`) REFERENCES `eleves` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pe_parent` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `positions_gps`
--
ALTER TABLE `positions_gps`
  ADD CONSTRAINT `fk_gps_trajet` FOREIGN KEY (`trajet_id`) REFERENCES `trajets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `presences`
--
ALTER TABLE `presences`
  ADD CONSTRAINT `fk_presences_arret` FOREIGN KEY (`arret_id`) REFERENCES `arrets` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_presences_eleve` FOREIGN KEY (`eleve_id`) REFERENCES `eleves` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_presences_trajet` FOREIGN KEY (`trajet_id`) REFERENCES `trajets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `trajets`
--
ALTER TABLE `trajets`
  ADD CONSTRAINT `fk_trajets_chauffeur` FOREIGN KEY (`chauffeur_id`) REFERENCES `chauffeurs` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_trajets_itineraire` FOREIGN KEY (`itineraire_id`) REFERENCES `itineraires` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_trajets_vehicule` FOREIGN KEY (`vehicule_id`) REFERENCES `vehicules` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
