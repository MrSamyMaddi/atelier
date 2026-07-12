<?php
// Ajouter la colonne status à la table cash_transactions
require_once __DIR__ . '/../includes/db.php';

try {
    // Vérifier si la colonne existe déjà
    $check = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
                          WHERE TABLE_SCHEMA = '" . DB_NAME . "' 
                          AND TABLE_NAME = 'cash_transactions' 
                          AND COLUMN_NAME = 'status'");
    
    if ($check->fetchColumn() == 0) {
        $pdo->exec("ALTER TABLE cash_transactions 
                    ADD COLUMN status ENUM('in-progress', 'completed') NOT NULL DEFAULT 'in-progress' 
                    AFTER transaction_date");
        echo "✓ Colonne 'status' ajoutée avec succès!\n";
    } else {
        echo "✓ Colonne 'status' existe déjà.\n";
    }
    
} catch (PDOException $e) {
    die("Erreur: " . $e->getMessage() . "\n");
}
