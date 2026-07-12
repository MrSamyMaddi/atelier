<?php
// tools/create_assets_table.php - Création de la table des actifs (outils, équipements, abonnements)
require_once __DIR__ . '/../includes/db.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS assets (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL COMMENT 'Nom de l\'actif',
        category ENUM('tool', 'equipment', 'subscription', 'software', 'vehicle_tool', 'other') NOT NULL DEFAULT 'tool' COMMENT 'Catégorie',
        description TEXT NULL COMMENT 'Description détaillée',
        
        -- Informations financières
        purchase_price DECIMAL(12,2) NOT NULL COMMENT 'Prix d\'achat HT',
        purchase_date DATE NOT NULL COMMENT 'Date d\'achat',
        supplier VARCHAR(255) NULL COMMENT 'Fournisseur',
        invoice_number VARCHAR(100) NULL COMMENT 'Numéro de facture',
        
        -- Amortissement
        depreciation_method ENUM('linear', 'degressive', 'none') NOT NULL DEFAULT 'linear' COMMENT 'Méthode d\'amortissement',
        depreciation_years DECIMAL(4,1) NOT NULL DEFAULT 5.0 COMMENT 'Durée d\'amortissement en années',
        residual_value DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Valeur résiduelle',
        
        -- Abonnements spécifiques
        is_recurring BOOLEAN DEFAULT FALSE COMMENT 'Abonnement récurrent',
        recurring_amount DECIMAL(10,2) NULL COMMENT 'Montant mensuel si abonnement',
        next_payment_date DATE NULL COMMENT 'Prochaine échéance',
        
        -- Informations complémentaires
        serial_number VARCHAR(100) NULL COMMENT 'Numéro de série',
        warranty_end_date DATE NULL COMMENT 'Fin de garantie',
        maintenance_schedule VARCHAR(255) NULL COMMENT 'Périodicité maintenance',
        last_maintenance_date DATE NULL COMMENT 'Dernière maintenance',
        location VARCHAR(255) NULL COMMENT 'Emplacement',
        status ENUM('active', 'maintenance', 'sold', 'scrapped') NOT NULL DEFAULT 'active' COMMENT 'Statut',
        
        notes TEXT NULL COMMENT 'Notes diverses',
        
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        
        INDEX(category),
        INDEX(status),
        INDEX(purchase_date),
        INDEX(is_recurring)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    
    echo "✅ Table 'assets' créée avec succès!\n\n";
    echo "Colonnes créées:\n";
    echo "- Informations de base: name, category, description\n";
    echo "- Données financières: purchase_price, purchase_date, supplier, invoice_number\n";
    echo "- Amortissement: depreciation_method (linéaire/dégressif/aucun), depreciation_years, residual_value\n";
    echo "- Abonnements: is_recurring, recurring_amount, next_payment_date\n";
    echo "- Gestion: serial_number, warranty_end_date, maintenance info, location, status\n";
    echo "- Métadonnées: notes, created_at, updated_at\n\n";
    
    echo "Catégories disponibles:\n";
    echo "- tool: Outils manuels/électriques\n";
    echo "- equipment: Équipements lourds (pont, compresseur, etc.)\n";
    echo "- subscription: Abonnements (logiciels, diagnostics, etc.)\n";
    echo "- software: Logiciels ponctuels\n";
    echo "- vehicle_tool: Outillage spécifique véhicule\n";
    echo "- other: Autres actifs\n\n";
    
    echo "Méthodes d'amortissement:\n";
    echo "- linear: Amortissement linéaire (constant)\n";
    echo "- degressive: Amortissement dégressif (décroissant)\n";
    echo "- none: Pas d'amortissement (petits outils, consommables)\n\n";
    
    echo "Statuts:\n";
    echo "- active: En service\n";
    echo "- maintenance: En maintenance\n";
    echo "- sold: Vendu\n";
    echo "- scrapped: Mis au rebut\n";
    
} catch (PDOException $e) {
    echo "❌ Erreur lors de la création de la table: " . $e->getMessage() . "\n";
    exit(1);
}
