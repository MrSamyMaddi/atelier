<?php
/**
 * Script pour ajouter les colonnes client_id et vehicle_id aux tables
 * reprogrammations et verifications_kilometrage pour synchroniser avec
 * les tables clients et vehicles centralisées
 */

require_once __DIR__ . '/../includes/db.php';

try {
    echo "Ajout des colonnes client_id et vehicle_id...\n\n";
    
    // Ajouter les colonnes à reprogrammations
    echo "1. Modification de la table reprogrammations...\n";
    
    // Vérifier si client_id existe déjà
    $stmt = $pdo->query("SHOW COLUMNS FROM reprogrammations LIKE 'client_id'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE reprogrammations ADD COLUMN client_id INT(11) NULL AFTER id");
        echo "   - Colonne client_id ajoutée\n";
    } else {
        echo "   - Colonne client_id existe déjà\n";
    }
    
    // Vérifier si vehicle_id existe déjà
    $stmt = $pdo->query("SHOW COLUMNS FROM reprogrammations LIKE 'vehicle_id'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE reprogrammations ADD COLUMN vehicle_id INT(11) NULL AFTER client_id");
        echo "   - Colonne vehicle_id ajoutée\n";
    } else {
        echo "   - Colonne vehicle_id existe déjà\n";
    }
    
    // Ajouter les index et clés étrangères pour reprogrammations
    $pdo->exec("ALTER TABLE reprogrammations 
                ADD INDEX idx_client_id (client_id),
                ADD INDEX idx_vehicle_id (vehicle_id)");
    echo "   - Index ajoutés\n";
    
    // Ajouter les contraintes de clé étrangère (optionnel, peut causer des problèmes si données existantes)
    try {
        $pdo->exec("ALTER TABLE reprogrammations 
                    ADD CONSTRAINT fk_reprog_client 
                    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL");
        echo "   - Contrainte FK client_id ajoutée\n";
    } catch (PDOException $e) {
        echo "   - Contrainte FK client_id non ajoutée (peut déjà exister ou données incompatibles)\n";
    }
    
    try {
        $pdo->exec("ALTER TABLE reprogrammations 
                    ADD CONSTRAINT fk_reprog_vehicle 
                    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL");
        echo "   - Contrainte FK vehicle_id ajoutée\n";
    } catch (PDOException $e) {
        echo "   - Contrainte FK vehicle_id non ajoutée (peut déjà exister ou données incompatibles)\n";
    }
    
    echo "\n2. Modification de la table verifications_kilometrage...\n";
    
    // Vérifier si client_id existe déjà
    $stmt = $pdo->query("SHOW COLUMNS FROM verifications_kilometrage LIKE 'client_id'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE verifications_kilometrage ADD COLUMN client_id INT(11) NULL AFTER id");
        echo "   - Colonne client_id ajoutée\n";
    } else {
        echo "   - Colonne client_id existe déjà\n";
    }
    
    // Vérifier si vehicle_id existe déjà
    $stmt = $pdo->query("SHOW COLUMNS FROM verifications_kilometrage LIKE 'vehicle_id'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE verifications_kilometrage ADD COLUMN vehicle_id INT(11) NULL AFTER client_id");
        echo "   - Colonne vehicle_id ajoutée\n";
    } else {
        echo "   - Colonne vehicle_id existe déjà\n";
    }
    
    // Ajouter les index pour verifications_kilometrage
    $pdo->exec("ALTER TABLE verifications_kilometrage 
                ADD INDEX idx_client_id (client_id),
                ADD INDEX idx_vehicle_id (vehicle_id)");
    echo "   - Index ajoutés\n";
    
    // Ajouter les contraintes de clé étrangère
    try {
        $pdo->exec("ALTER TABLE verifications_kilometrage 
                    ADD CONSTRAINT fk_verif_client 
                    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL");
        echo "   - Contrainte FK client_id ajoutée\n";
    } catch (PDOException $e) {
        echo "   - Contrainte FK client_id non ajoutée (peut déjà exister ou données incompatibles)\n";
    }
    
    try {
        $pdo->exec("ALTER TABLE verifications_kilometrage 
                    ADD CONSTRAINT fk_verif_vehicle 
                    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL");
        echo "   - Contrainte FK vehicle_id ajoutée\n";
    } catch (PDOException $e) {
        echo "   - Contrainte FK vehicle_id non ajoutée (peut déjà exister ou données incompatibles)\n";
    }
    
    echo "\n✓ Script terminé avec succès!\n";
    echo "\nLes tables reprogrammations et verifications_kilometrage peuvent maintenant\n";
    echo "référencer les clients et véhicules de la base de données centralisée.\n";
    
} catch (PDOException $e) {
    echo "✗ ERREUR: " . $e->getMessage() . "\n";
    exit(1);
}
