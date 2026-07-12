<?php
// Script pour créer la table des transactions de caisse (avances & débours)
require_once __DIR__ . '/../includes/db.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS cash_transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        transaction_date DATE NOT NULL,
        type ENUM('advance', 'disbursement') NOT NULL COMMENT 'advance=avance client, disbursement=débours atelier',
        amount DECIMAL(10,2) NOT NULL,
        description TEXT,
        intervention_id INT DEFAULT NULL,
        client_id INT DEFAULT NULL,
        paid_to VARCHAR(255) DEFAULT NULL COMMENT 'À qui on a payé (fournisseur, etc.)',
        payment_method ENUM('cash', 'check', 'bank_transfer', 'other') DEFAULT 'cash',
        receipt_number VARCHAR(100) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        user_id INT DEFAULT NULL,
        FOREIGN KEY (intervention_id) REFERENCES interventions(id) ON DELETE SET NULL,
        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    echo "✓ Table 'cash_transactions' créée avec succès!\n";
    
    // Vérifier la structure
    $stmt = $pdo->query("DESCRIBE cash_transactions");
    echo "\nStructure de la table:\n";
    while ($row = $stmt->fetch()) {
        echo "  - {$row['Field']} ({$row['Type']})\n";
    }
    
} catch (PDOException $e) {
    die("Erreur: " . $e->getMessage() . "\n");
}
