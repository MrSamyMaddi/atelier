<?php
// Script pour créer la table reprogrammations
require_once __DIR__ . '/../includes/db.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS reprogrammations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        
        -- Informations client
        client_nom VARCHAR(255) NOT NULL,
        client_prenom VARCHAR(255),
        client_telephone VARCHAR(50),
        client_adresse TEXT,
        
        -- Informations véhicule
        vehicule_marque VARCHAR(255),
        vehicule_modele VARCHAR(255),
        vehicule_annee INT,
        vehicule_immatriculation VARCHAR(50),
        vehicule_vin VARCHAR(100),
        vehicule_type_moteur VARCHAR(255),
        vehicule_puissance_origine VARCHAR(100),
        vehicule_couple_origine VARCHAR(100),
        
        -- Type d'intervention
        type_intervention VARCHAR(100) NOT NULL,
        type_intervention_autre TEXT,
        
        -- Reprogrammation effectuée
        puissance_apres VARCHAR(100),
        couple_apres VARCHAR(100),
        gains_puissance VARCHAR(100),
        gains_couple VARCHAR(100),
        
        -- Méthodes et outils
        methode VARCHAR(100),
        outil_utilise VARCHAR(255),
        fichier_origine VARCHAR(255),
        fichier_modifie VARCHAR(255),
        
        -- Observations et résultats
        observations TEXT,
        essai_routier BOOLEAN DEFAULT FALSE,
        essai_banc BOOLEAN DEFAULT FALSE,
        
        -- Prix
        amount_paid DECIMAL(10,2) DEFAULT 0.00,
        
        -- Métadonnées
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    
    echo "✅ Table 'reprogrammations' créée avec succès!\n";
    echo "\nStructure de la table:\n";
    echo "- Informations client (nom, prénom, téléphone, adresse)\n";
    echo "- Informations véhicule (marque, modèle, année, immat, VIN, type moteur, puissance/couple origine)\n";
    echo "- Type d'intervention (Stage 1, Stage 2, Stage 3, EGR OFF, FAP OFF, DTC OFF, E85, Autre)\n";
    echo "- Résultats (puissance/couple après, gains)\n";
    echo "- Méthodes (OBD, BDM, BOOT, Autre)\n";
    echo "- Outils et fichiers\n";
    echo "- Observations et tests\n";
    echo "- Prix\n";
    echo "- Dates de création/modification\n";
    
} catch (PDOException $e) {
    echo "❌ Erreur lors de la création de la table: " . $e->getMessage() . "\n";
    exit(1);
}
