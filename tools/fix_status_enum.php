<?php
require_once __DIR__ . '/../includes/db.php';

echo "=== Correction de l'ENUM status ===\n\n";

try {
    // Modify the ENUM to use 'in-progress' instead of 'in_progress'
    $sql = "ALTER TABLE interventions MODIFY COLUMN status ENUM('pending', 'in-progress', 'completed', 'cancelled') DEFAULT 'pending'";
    $pdo->exec($sql);
    echo "✓ Colonne status modifiée avec succès!\n";
    
    // Update any existing 'in_progress' values to 'in-progress'
    $stmt = $pdo->exec("UPDATE interventions SET status = 'in-progress' WHERE status = 'in_progress'");
    echo "✓ Valeurs existantes mises à jour ($stmt lignes)\n";
    
    echo "\n=== Nouvelle structure ===\n";
    $stmt = $pdo->query('DESCRIBE interventions');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        if ($col['Field'] === 'status') {
            print_r($col);
        }
    }
    
} catch (Exception $e) {
    echo "✗ Erreur: " . $e->getMessage() . "\n";
}
