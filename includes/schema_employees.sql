-- Schema additions: employees and intervention_assignments
-- Exécutez ce fichier une fois via phpMyAdmin ou la CLI MySQL
CREATE TABLE IF NOT EXISTS `employees` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `role` VARCHAR(100) DEFAULT NULL,
  `default_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `intervention_assignments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `intervention_id` INT NOT NULL,
  `employee_id` INT UNSIGNED NOT NULL,
  `percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX (`intervention_id`),
  INDEX (`employee_id`),
  CONSTRAINT `fk_ia_intervention` FOREIGN KEY (`intervention_id`) REFERENCES `interventions`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ia_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Note: adaptez les noms si votre préfixe de tables est différent.