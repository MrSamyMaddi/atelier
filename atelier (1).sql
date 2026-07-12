-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : dim. 01 fév. 2026 à 21:24
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `atelier`
--

-- --------------------------------------------------------

--
-- Structure de la table `assets`
--

CREATE TABLE `assets` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL COMMENT 'Nom de l''actif',
  `category` enum('tool','equipment','subscription','software','vehicle_tool','other') NOT NULL DEFAULT 'tool' COMMENT 'Catégorie',
  `description` text DEFAULT NULL COMMENT 'Description détaillée',
  `purchase_price` decimal(12,2) NOT NULL COMMENT 'Prix d''achat HT',
  `purchase_date` date NOT NULL COMMENT 'Date d''achat',
  `supplier` varchar(255) DEFAULT NULL COMMENT 'Fournisseur',
  `invoice_number` varchar(100) DEFAULT NULL COMMENT 'Numéro de facture',
  `depreciation_method` enum('linear','degressive','none') NOT NULL DEFAULT 'linear' COMMENT 'Méthode d''amortissement',
  `depreciation_years` decimal(4,1) NOT NULL DEFAULT 5.0 COMMENT 'Durée d''amortissement en années',
  `residual_value` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Valeur résiduelle',
  `is_recurring` tinyint(1) DEFAULT 0 COMMENT 'Abonnement récurrent',
  `subscription_start_date` date DEFAULT NULL,
  `recurring_amount` decimal(10,2) DEFAULT NULL COMMENT 'Montant mensuel si abonnement',
  `recurring_period` enum('monthly','quarterly','biannual','annual') DEFAULT 'monthly',
  `next_payment_date` date DEFAULT NULL COMMENT 'Prochaine échéance',
  `serial_number` varchar(100) DEFAULT NULL COMMENT 'Numéro de série',
  `warranty_end_date` date DEFAULT NULL COMMENT 'Fin de garantie',
  `maintenance_schedule` varchar(255) DEFAULT NULL COMMENT 'Périodicité maintenance',
  `last_maintenance_date` date DEFAULT NULL COMMENT 'Dernière maintenance',
  `location` varchar(255) DEFAULT NULL COMMENT 'Emplacement',
  `status` enum('active','maintenance','sold','scrapped') NOT NULL DEFAULT 'active' COMMENT 'Statut',
  `notes` text DEFAULT NULL COMMENT 'Notes diverses',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `clients`
--

CREATE TABLE `clients` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `clients`
--

INSERT INTO `clients` (`id`, `name`, `phone`, `email`, `address`, `created_at`) VALUES
(17, 'Hichem', '', NULL, 'Pharmacie', '2026-02-01 16:38:21'),
(18, 'Nassim', '', NULL, '', '2026-02-01 16:39:24'),
(19, 'Ibrahim imamouine', '0558112444', NULL, NULL, '2026-02-01 17:35:11');

-- --------------------------------------------------------

--
-- Structure de la table `employees`
--

CREATE TABLE `employees` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(191) NOT NULL,
  `role` varchar(100) DEFAULT NULL,
  `default_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `employees`
--

INSERT INTO `employees` (`id`, `name`, `role`, `default_percent`, `created_at`) VALUES
(1, 'Saadine', 'mécanicien', 50.00, '2026-01-04 21:43:50'),
(2, 'Mohamed', 'Mécanicien', 0.00, '2026-01-14 15:52:05');

-- --------------------------------------------------------

--
-- Structure de la table `employee_salaries`
--

CREATE TABLE `employee_salaries` (
  `id` int(10) UNSIGNED NOT NULL,
  `employee_id` int(10) UNSIGNED DEFAULT NULL,
  `employee_name` varchar(191) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `category` varchar(150) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `expense_date` date DEFAULT curdate(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `category_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `expenses`
--

INSERT INTO `expenses` (`id`, `amount`, `category`, `note`, `expense_date`, `created_at`, `category_id`) VALUES
(18, 1000.00, 'Dépenses atelier', 'Dejeuner', '2026-02-01', '2026-02-01 17:38:33', 7);

-- --------------------------------------------------------

--
-- Structure de la table `expenses_categories`
--

CREATE TABLE `expenses_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `expenses_categories`
--

INSERT INTO `expenses_categories` (`id`, `name`, `created_at`) VALUES
(2, 'Loyer', '2026-01-04 12:00:50'),
(4, 'Salaires', '2026-01-04 12:00:50'),
(7, 'Dépenses atelier', '2026-01-04 12:10:46'),
(8, 'Pieces sur commande', '2026-01-04 12:12:17');

-- --------------------------------------------------------

--
-- Structure de la table `interventions`
--

CREATE TABLE `interventions` (
  `id` int(11) NOT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('pending','in-progress','completed','cancelled') DEFAULT 'pending',
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `total` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `category_id` int(11) DEFAULT NULL,
  `vehicle_plate` varchar(100) DEFAULT NULL,
  `vehicle_vin` varchar(100) DEFAULT NULL,
  `vehicle_client_name` varchar(200) DEFAULT NULL,
  `verification_id` int(11) DEFAULT NULL,
  `is_paid` tinyint(1) DEFAULT 0,
  `amount_paid` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `interventions`
--

INSERT INTO `interventions` (`id`, `vehicle_id`, `user_id`, `description`, `status`, `start_date`, `end_date`, `total`, `created_at`, `category_id`, `vehicle_plate`, `vehicle_vin`, `vehicle_client_name`, `verification_id`, `is_paid`, `amount_paid`) VALUES
(30, NULL, 1, 'Vérification kilométrage — Résultat: coherent', 'in-progress', '2026-02-01 17:38:21', NULL, 3000.00, '2026-02-01 16:38:21', 5, NULL, 'KMHJU81VDBU163944', 'Hichem', 11, 0, 0.00),
(31, 25, 1, '', 'pending', '2026-02-01 18:30:00', NULL, 0.00, '2026-02-01 17:36:00', NULL, '2014', NULL, 'Ibrahim imamouine', NULL, 0, 0.00),
(32, 26, 1, 'Damous', 'completed', '2026-02-01 18:36:00', NULL, 3000.00, '2026-02-01 17:37:02', NULL, '42', NULL, NULL, NULL, 0, 0.00),
(33, 27, 1, '', 'completed', '2026-02-01 18:37:00', NULL, 500.00, '2026-02-01 17:37:45', NULL, '42', NULL, NULL, NULL, 0, 0.00);

-- --------------------------------------------------------

--
-- Structure de la table `intervention_assignments`
--

CREATE TABLE `intervention_assignments` (
  `id` int(10) UNSIGNED NOT NULL,
  `intervention_id` int(11) NOT NULL,
  `employee_id` int(10) UNSIGNED NOT NULL,
  `percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `intervention_categories`
--

CREATE TABLE `intervention_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `intervention_categories`
--

INSERT INTO `intervention_categories` (`id`, `name`, `created_at`) VALUES
(1, 'Diagnostic', '2026-01-04 12:41:39'),
(2, 'Réparation générale', '2026-01-04 12:42:11'),
(3, 'Pneu', '2026-01-11 20:27:07'),
(4, 'dded', '2026-01-11 20:27:14'),
(5, 'Vérification kilométrage', '2026-01-12 16:41:19');

-- --------------------------------------------------------

--
-- Structure de la table `intervention_parts`
--

CREATE TABLE `intervention_parts` (
  `id` int(11) NOT NULL,
  `intervention_id` int(11) NOT NULL,
  `part_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `note` text DEFAULT NULL,
  `benefit` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `intervention_services`
--

CREATE TABLE `intervention_services` (
  `id` int(11) NOT NULL,
  `intervention_id` int(11) NOT NULL,
  `service_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `intervention_services`
--

INSERT INTO `intervention_services` (`id`, `intervention_id`, `service_id`, `name`, `unit_price`, `quantity`, `total`, `note`, `created_at`) VALUES
(40, 31, NULL, 'Changement carter d\'huile', 0.00, 1, 0.00, NULL, '2026-02-01 17:36:01'),
(41, 32, NULL, 'Changement pompe embrayage', 3000.00, 1, 3000.00, NULL, '2026-02-01 17:37:02'),
(42, 33, NULL, 'Changement plaquettes', 500.00, 1, 500.00, NULL, '2026-02-01 17:37:45');

-- --------------------------------------------------------

--
-- Structure de la table `parts`
--

CREATE TABLE `parts` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `sku` varchar(100) DEFAULT NULL,
  `quantity` int(11) DEFAULT 0,
  `price` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `provenance` varchar(255) DEFAULT NULL,
  `stockage` varchar(255) DEFAULT NULL,
  `code_oem` varchar(100) DEFAULT NULL,
  `stock` int(11) DEFAULT 0,
  `purchase_price` decimal(12,2) DEFAULT NULL,
  `sale_price` decimal(12,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `parts`
--

INSERT INTO `parts` (`id`, `name`, `sku`, `quantity`, `price`, `created_at`, `provenance`, `stockage`, `code_oem`, `stock`, `purchase_price`, `sale_price`) VALUES
(1, 'JOINT', NULL, 0, 0.00, '2026-01-04 23:56:16', 'BAB EZZOUAR', 'ATELIER', '0537282', 3, 1500.00, 1800.00);

-- --------------------------------------------------------

--
-- Structure de la table `parts_sold`
--

CREATE TABLE `parts_sold` (
  `id` int(10) UNSIGNED NOT NULL,
  `part_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'Référence au catalogue (optionnel)',
  `part_name` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_purchase_price` decimal(10,2) DEFAULT 0.00,
  `unit_sale_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `benefit` decimal(10,2) DEFAULT 0.00 COMMENT 'Bénéfice = (prix vente - prix achat) * quantité',
  `client_name` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `sold_at` datetime DEFAULT current_timestamp(),
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `reprogrammations`
--

CREATE TABLE `reprogrammations` (
  `id` int(11) NOT NULL,
  `client_id` int(11) DEFAULT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `client_nom` varchar(255) NOT NULL,
  `client_prenom` varchar(255) DEFAULT NULL,
  `client_telephone` varchar(50) DEFAULT NULL,
  `client_adresse` text DEFAULT NULL,
  `vehicule_marque` varchar(255) DEFAULT NULL,
  `vehicule_modele` varchar(255) DEFAULT NULL,
  `vehicule_annee` int(11) DEFAULT NULL,
  `vehicule_immatriculation` varchar(50) DEFAULT NULL,
  `vehicule_vin` varchar(100) DEFAULT NULL,
  `vehicule_type_moteur` varchar(255) DEFAULT NULL,
  `vehicule_puissance_origine` varchar(100) DEFAULT NULL,
  `vehicule_couple_origine` varchar(100) DEFAULT NULL,
  `type_intervention` varchar(100) NOT NULL,
  `type_intervention_autre` text DEFAULT NULL,
  `puissance_apres` varchar(100) DEFAULT NULL,
  `couple_apres` varchar(100) DEFAULT NULL,
  `gains_puissance` varchar(100) DEFAULT NULL,
  `gains_couple` varchar(100) DEFAULT NULL,
  `methode` varchar(100) DEFAULT NULL,
  `outil_utilise` varchar(255) DEFAULT NULL,
  `fichier_origine` varchar(255) DEFAULT NULL,
  `fichier_modifie` varchar(255) DEFAULT NULL,
  `observations` text DEFAULT NULL,
  `essai_routier` tinyint(1) DEFAULT 0,
  `essai_banc` tinyint(1) DEFAULT 0,
  `amount_paid` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `reprogrammations`
--

INSERT INTO `reprogrammations` (`id`, `client_id`, `vehicle_id`, `client_nom`, `client_prenom`, `client_telephone`, `client_adresse`, `vehicule_marque`, `vehicule_modele`, `vehicule_annee`, `vehicule_immatriculation`, `vehicule_vin`, `vehicule_type_moteur`, `vehicule_puissance_origine`, `vehicule_couple_origine`, `type_intervention`, `type_intervention_autre`, `puissance_apres`, `couple_apres`, `gains_puissance`, `gains_couple`, `methode`, `outil_utilise`, `fichier_origine`, `fichier_modifie`, `observations`, `essai_routier`, `essai_banc`, `amount_paid`, `created_at`, `updated_at`) VALUES
(9, 18, NULL, 'Nassim', 'Statham', '', '', '', '', NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 0, 0, 20000.00, '2026-02-01 16:39:24', '2026-02-01 16:39:24');

-- --------------------------------------------------------

--
-- Structure de la table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(200) DEFAULT NULL,
  `role` enum('admin','mechanic') DEFAULT 'mechanic',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `full_name`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$10$aP497a8ACHT/uGypBx6mlu2CxofjmTLHjuNJ7NTqMalD0hjNUjKw.', 'Administrateur', 'admin', '2026-01-04 10:31:10');

-- --------------------------------------------------------

--
-- Structure de la table `vehicles`
--

CREATE TABLE `vehicles` (
  `id` int(11) NOT NULL,
  `client_id` int(11) DEFAULT NULL,
  `make` varchar(100) DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `year` smallint(6) DEFAULT NULL,
  `vin` varchar(100) DEFAULT NULL,
  `plate` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `fees` decimal(10,2) NOT NULL DEFAULT 0.00,
  `fees_notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `vehicles`
--

INSERT INTO `vehicles` (`id`, `client_id`, `make`, `model`, `year`, `vin`, `plate`, `notes`, `created_at`, `total`, `fees`, `fees_notes`) VALUES
(24, 17, 'Hyundai', 'Tucson', 2011, 'KMHJU81VDBU163944', NULL, NULL, '2026-02-01 16:38:21', 0.00, 0.00, NULL),
(25, 19, 'Skoda', 'Octavia', NULL, NULL, '2014', NULL, '2026-02-01 17:35:35', 0.00, 0.00, NULL),
(26, NULL, 'Vw', 'Golf 4', NULL, NULL, '42', NULL, '2026-02-01 17:36:28', 0.00, 0.00, NULL),
(27, NULL, 'Seat', 'Ibiza', NULL, NULL, '42', NULL, '2026-02-01 17:37:26', 0.00, 0.00, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `verifications_kilometrage`
--

CREATE TABLE `verifications_kilometrage` (
  `id` int(11) NOT NULL,
  `client_id` int(11) DEFAULT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `client_nom` varchar(255) DEFAULT NULL,
  `client_prenom` varchar(255) DEFAULT NULL,
  `client_telephone` varchar(50) DEFAULT NULL,
  `client_adresse` text DEFAULT NULL,
  `vehicule_marque` varchar(255) DEFAULT NULL,
  `vehicule_modele` varchar(255) DEFAULT NULL,
  `vehicule_annee` varchar(10) DEFAULT NULL,
  `vehicule_immatriculation` varchar(50) DEFAULT NULL,
  `vehicule_vin` varchar(50) DEFAULT NULL,
  `vehicule_type_moteur` varchar(255) DEFAULT NULL,
  `km_compteur` varchar(50) DEFAULT NULL,
  `km_obd` varchar(50) DEFAULT NULL,
  `km_calculateur_moteur` varchar(50) DEFAULT NULL,
  `km_abs_bcm` varchar(50) DEFAULT NULL,
  `methode_obd` tinyint(1) DEFAULT 0,
  `methode_calculateurs` tinyint(1) DEFAULT 0,
  `methode_historique` tinyint(1) DEFAULT 0,
  `methode_usure` tinyint(1) DEFAULT 0,
  `methode_autre` tinyint(1) DEFAULT 0,
  `methode_autre_texte` text DEFAULT NULL,
  `resultat` varchar(50) DEFAULT NULL,
  `message_explicatif` text DEFAULT NULL,
  `data_json` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `prix` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `verifications_kilometrage`
--

INSERT INTO `verifications_kilometrage` (`id`, `client_id`, `vehicle_id`, `client_nom`, `client_prenom`, `client_telephone`, `client_adresse`, `vehicule_marque`, `vehicule_modele`, `vehicule_annee`, `vehicule_immatriculation`, `vehicule_vin`, `vehicule_type_moteur`, `km_compteur`, `km_obd`, `km_calculateur_moteur`, `km_abs_bcm`, `methode_obd`, `methode_calculateurs`, `methode_historique`, `methode_usure`, `methode_autre`, `methode_autre_texte`, `resultat`, `message_explicatif`, `data_json`, `created_at`, `prix`) VALUES
(11, 17, 24, 'Hichem', '', '', 'Pharmacie', 'Hyundai', 'Tucson', '2011', '', 'KMHJU81VDBU163944', '2.0 TCI-R', '64802', '64802', '64802', '', 1, 0, 0, 1, 0, '', 'coherent', 'Après analyse (Lecture OBD, Analyse de l\'etat d\'usure), les relevés (64802 compteur) (64802 OBD) (64802 calculateur moteur)  semblent cohérents entre eux. L\'état d\'usure est compatible avec le kilométrage affiché. Le kilométrage paraît authentique.', '{\"client\":{\"nom\":\"Hichem\",\"prenom\":\"\",\"telephone\":\"\",\"adresse\":\"Pharmacie\"},\"vehicule\":{\"marque\":\"Hyundai\",\"modele\":\"Tucson\",\"annee\":\"2011\",\"immatriculation\":\"\",\"vin\":\"KMHJU81VDBU163944\",\"type_moteur\":\"2.0 TCI-R\"},\"kilometrage\":{\"compteur\":\"64802\",\"obd\":\"64802\",\"calculateur_moteur\":\"64802\",\"abs_bcm\":\"\"},\"methodes\":{\"obd\":true,\"calculateurs\":false,\"historique\":false,\"usure\":true,\"autre\":false,\"autre_texte\":\"\"},\"resultat\":\"coherent\",\"message_explicatif\":\"Après analyse (Lecture OBD, Analyse de l\'etat d\'usure), les relevés (64802 compteur) (64802 OBD) (64802 calculateur moteur)  semblent cohérents entre eux. L\'état d\'usure est compatible avec le kilométrage affiché. Le kilométrage paraît authentique.\",\"date_verification\":\"2026-02-01 17:38:21\"}', '2026-02-01 17:38:21', 3000.00);

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `assets`
--
ALTER TABLE `assets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category` (`category`),
  ADD KEY `status` (`status`),
  ADD KEY `purchase_date` (`purchase_date`),
  ADD KEY `is_recurring` (`is_recurring`);

--
-- Index pour la table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `employee_salaries`
--
ALTER TABLE `employee_salaries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`),
  ADD KEY `payment_date` (`payment_date`);

--
-- Index pour la table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `expenses_categories`
--
ALTER TABLE `expenses_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Index pour la table `interventions`
--
ALTER TABLE `interventions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vehicle_id` (`vehicle_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Index pour la table `intervention_assignments`
--
ALTER TABLE `intervention_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `intervention_id` (`intervention_id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Index pour la table `intervention_categories`
--
ALTER TABLE `intervention_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Index pour la table `intervention_parts`
--
ALTER TABLE `intervention_parts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `intervention_id` (`intervention_id`),
  ADD KEY `part_id` (`part_id`);

--
-- Index pour la table `intervention_services`
--
ALTER TABLE `intervention_services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `intervention_id` (`intervention_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Index pour la table `parts`
--
ALTER TABLE `parts`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `parts_sold`
--
ALTER TABLE `parts_sold`
  ADD PRIMARY KEY (`id`),
  ADD KEY `part_id` (`part_id`),
  ADD KEY `sold_at` (`sold_at`);

--
-- Index pour la table `reprogrammations`
--
ALTER TABLE `reprogrammations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_client_id` (`client_id`),
  ADD KEY `idx_vehicle_id` (`vehicle_id`);

--
-- Index pour la table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Index pour la table `vehicles`
--
ALTER TABLE `vehicles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_vehicles_clients` (`client_id`);

--
-- Index pour la table `verifications_kilometrage`
--
ALTER TABLE `verifications_kilometrage`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_client_id` (`client_id`),
  ADD KEY `idx_vehicle_id` (`vehicle_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `assets`
--
ALTER TABLE `assets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT pour la table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `employee_salaries`
--
ALTER TABLE `employee_salaries`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT pour la table `expenses_categories`
--
ALTER TABLE `expenses_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT pour la table `interventions`
--
ALTER TABLE `interventions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT pour la table `intervention_assignments`
--
ALTER TABLE `intervention_assignments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `intervention_categories`
--
ALTER TABLE `intervention_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `intervention_parts`
--
ALTER TABLE `intervention_parts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=73;

--
-- AUTO_INCREMENT pour la table `intervention_services`
--
ALTER TABLE `intervention_services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT pour la table `parts`
--
ALTER TABLE `parts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `parts_sold`
--
ALTER TABLE `parts_sold`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `reprogrammations`
--
ALTER TABLE `reprogrammations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT pour la table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `vehicles`
--
ALTER TABLE `vehicles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT pour la table `verifications_kilometrage`
--
ALTER TABLE `verifications_kilometrage`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `interventions`
--
ALTER TABLE `interventions`
  ADD CONSTRAINT `interventions_ibfk_1` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `interventions_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `intervention_assignments`
--
ALTER TABLE `intervention_assignments`
  ADD CONSTRAINT `fk_ia_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ia_intervention` FOREIGN KEY (`intervention_id`) REFERENCES `interventions` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `intervention_parts`
--
ALTER TABLE `intervention_parts`
  ADD CONSTRAINT `intervention_parts_ibfk_1` FOREIGN KEY (`intervention_id`) REFERENCES `interventions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `intervention_parts_ibfk_2` FOREIGN KEY (`part_id`) REFERENCES `parts` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `intervention_services`
--
ALTER TABLE `intervention_services`
  ADD CONSTRAINT `intervention_services_ibfk_1` FOREIGN KEY (`intervention_id`) REFERENCES `interventions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `intervention_services_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `reprogrammations`
--
ALTER TABLE `reprogrammations`
  ADD CONSTRAINT `fk_reprog_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reprog_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `vehicles`
--
ALTER TABLE `vehicles`
  ADD CONSTRAINT `fk_vehicles_clients` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `verifications_kilometrage`
--
ALTER TABLE `verifications_kilometrage`
  ADD CONSTRAINT `fk_verif_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_verif_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
