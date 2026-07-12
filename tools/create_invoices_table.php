<?php
require_once __DIR__ . '/../includes/db.php';

try {
    $sql = "
    CREATE TABLE IF NOT EXISTS invoices (
        id INT PRIMARY KEY AUTO_INCREMENT,
        invoice_number VARCHAR(50) UNIQUE NOT NULL,
        invoice_date DATE NOT NULL,
        atelier_name VARCHAR(255),
        atelier_address TEXT,
        atelier_id VARCHAR(100),
        atelier_nif VARCHAR(50),
        atelier_nis VARCHAR(50),
        atelier_rib VARCHAR(100),
        atelier_rc VARCHAR(50),
        client_name VARCHAR(255),
        vehicle_make VARCHAR(100),
        vehicle_model VARCHAR(100),
        vehicle_plate VARCHAR(50),
        vat_rate DECIMAL(5,2),
        article_ai VARCHAR(50),
        payment_method VARCHAR(50),
        design_template VARCHAR(50),
        subtotal DECIMAL(10,2),
        tax DECIMAL(10,2),
        total DECIMAL(10,2),
        lines_json LONGTEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (invoice_number),
        INDEX (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $pdo->exec($sql);
    echo "✓ Table 'invoices' créée avec succès.\n";
} catch (PDOException $e) {
    echo "✗ Erreur: " . $e->getMessage() . "\n";
}
