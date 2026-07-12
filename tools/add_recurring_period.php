<?php
// tools/add_recurring_period.php - Ajouter la colonne recurring_period
require_once __DIR__ . '/../includes/db.php';

try {
    $sql = "ALTER TABLE assets 
            ADD COLUMN recurring_period ENUM('monthly', 'quarterly', 'biannual', 'annual') 
            DEFAULT 'monthly' 
            AFTER recurring_amount";
    
    $pdo->exec($sql);
    
    echo "✅ Colonne 'recurring_period' ajoutée avec succès!\n\n";
    echo "Périodes disponibles:\n";
    echo "- monthly: Mensuel\n";
    echo "- quarterly: Trimestriel\n";
    echo "- biannual: Semestriel\n";
    echo "- annual: Annuel\n";
    
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        echo "ℹ️ La colonne existe déjà.\n";
    } else {
        echo "❌ Erreur: " . $e->getMessage() . "\n";
    }
}
