<?php
/**
 * Script pour synchroniser les noms de clients dans les interventions
 * Met à jour vehicle_client_name avec les noms actuels de la table clients
 */

require_once __DIR__ . '/../includes/db.php';

try {
    echo "Synchronisation des noms de clients dans les interventions...\n\n";
    
    // Trouver toutes les interventions avec un vehicle_id lié à un client
    $stmt = $pdo->query("
        SELECT i.id, i.vehicle_id, i.vehicle_client_name, c.name AS current_client_name
        FROM interventions i
        JOIN vehicles v ON i.vehicle_id = v.id
        JOIN clients c ON v.client_id = c.id
        WHERE c.name IS NOT NULL
        AND (i.vehicle_client_name IS NULL OR i.vehicle_client_name != c.name)
    ");
    
    $interventions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($interventions) === 0) {
        echo "Aucune intervention à synchroniser. Tous les noms sont déjà à jour.\n";
        exit(0);
    }
    
    echo "Trouvé " . count($interventions) . " intervention(s) à synchroniser.\n\n";
    
    // Mettre à jour chaque intervention
    $updateStmt = $pdo->prepare("
        UPDATE interventions 
        SET vehicle_client_name = ?
        WHERE id = ?
    ");
    
    $updated = 0;
    foreach ($interventions as $intervention) {
        $updateStmt->execute([
            $intervention['current_client_name'],
            $intervention['id']
        ]);
        
        $old = $intervention['vehicle_client_name'] ?: '(vide)';
        $new = $intervention['current_client_name'];
        
        echo "✓ Intervention #{$intervention['id']}: '{$old}' → '{$new}'\n";
        $updated++;
    }
    
    echo "\n===========================================\n";
    echo "Synchronisation terminée avec succès !\n";
    echo "Total synchronisé : $updated intervention(s)\n";
    echo "===========================================\n";
    
} catch (PDOException $e) {
    echo "Erreur lors de la synchronisation : " . $e->getMessage() . "\n";
    exit(1);
}
