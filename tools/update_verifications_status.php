<?php
/**
 * Script pour mettre à jour le statut des interventions de vérification kilométrage
 * Change le statut de 'pending' à 'completed' et définit end_date
 */

require_once __DIR__ . '/../includes/db.php';

try {
    echo "Mise à jour des vérifications kilométrage existantes...\n\n";
    
    // Trouver toutes les interventions liées aux vérifications kilométrage avec statut 'pending'
    $stmt = $pdo->prepare("
        SELECT id, start_date 
        FROM interventions 
        WHERE verification_id IS NOT NULL 
        AND status = 'pending'
    ");
    $stmt->execute();
    $interventions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($interventions) === 0) {
        echo "Aucune vérification à mettre à jour.\n";
        exit(0);
    }
    
    echo "Trouvé " . count($interventions) . " vérification(s) à mettre à jour.\n\n";
    
    // Mettre à jour chaque intervention
    $updateStmt = $pdo->prepare("
        UPDATE interventions 
        SET status = 'completed', 
            end_date = COALESCE(end_date, start_date, NOW())
        WHERE id = ?
    ");
    
    $updated = 0;
    foreach ($interventions as $intervention) {
        $updateStmt->execute([$intervention['id']]);
        $updated++;
        echo "✓ Intervention #{$intervention['id']} mise à jour (statut: terminé)\n";
    }
    
    echo "\n===========================================\n";
    echo "Mise à jour terminée avec succès !\n";
    echo "Total mis à jour : $updated intervention(s)\n";
    echo "===========================================\n";
    
} catch (PDOException $e) {
    echo "Erreur lors de la mise à jour : " . $e->getMessage() . "\n";
    exit(1);
}
