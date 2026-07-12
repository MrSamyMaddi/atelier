<?php
// tools/add_subscription_start_date.php - Ajouter la date de début d'abonnement
require_once __DIR__ . '/../includes/db.php';

try {
    $sql = "ALTER TABLE assets 
            ADD COLUMN subscription_start_date DATE NULL 
            AFTER is_recurring";
    
    $pdo->exec($sql);
    
    echo "✅ Colonne 'subscription_start_date' ajoutée avec succès!\n";
    echo "Permet de suivre la date de début de chaque abonnement.\n";
    
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        echo "ℹ️ La colonne existe déjà.\n";
    } else {
        echo "❌ Erreur: " . $e->getMessage() . "\n";
    }
}
