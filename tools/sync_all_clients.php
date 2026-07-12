<?php
/**
 * Script pour synchroniser tous les noms de clients depuis reprogrammations et vérifications
 */

require_once __DIR__ . '/../includes/db.php';

try {
    echo "Synchronisation complète des noms de clients...\n\n";
    
    $total_updated = 0;
    
    // 1. Synchroniser depuis les reprogrammations
    echo "=== REPROGRAMMATIONS ===\n";
    $stmt = $pdo->query("
        SELECT DISTINCT r.client_id, r.client_nom, r.client_prenom
        FROM reprogrammations r
        WHERE r.client_id IS NOT NULL 
        AND (r.client_prenom IS NOT NULL AND r.client_prenom != '')
    ");
    
    $reprogrammations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Trouvé " . count($reprogrammations) . " client(s) depuis reprogrammations.\n";
    
    foreach ($reprogrammations as $reprog) {
        $stmt = $pdo->prepare("SELECT id, name FROM clients WHERE id = ?");
        $stmt->execute([$reprog['client_id']]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$client) continue;
        
        $nom_complet = trim($reprog['client_nom'] . ' ' . $reprog['client_prenom']);
        
        if ($client['name'] !== $nom_complet) {
            $updateStmt = $pdo->prepare("UPDATE clients SET name = ? WHERE id = ?");
            $updateStmt->execute([$nom_complet, $reprog['client_id']]);
            echo "✓ Client #{$reprog['client_id']}: '{$client['name']}' → '{$nom_complet}'\n";
            $total_updated++;
        }
    }
    
    // 2. Synchroniser depuis les vérifications kilométrage
    echo "\n=== VERIFICATIONS KILOMETRAGE ===\n";
    $stmt2 = $pdo->query("
        SELECT DISTINCT v.client_id, v.client_nom, v.client_prenom
        FROM verifications_kilometrage v
        WHERE v.client_id IS NOT NULL 
        AND (v.client_prenom IS NOT NULL AND v.client_prenom != '')
    ");
    
    $verifications = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    echo "Trouvé " . count($verifications) . " client(s) depuis vérifications.\n";
    
    foreach ($verifications as $verif) {
        $stmt = $pdo->prepare("SELECT id, name FROM clients WHERE id = ?");
        $stmt->execute([$verif['client_id']]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$client) continue;
        
        $nom_complet = trim($verif['client_nom'] . ' ' . $verif['client_prenom']);
        
        if ($client['name'] !== $nom_complet) {
            $updateStmt = $pdo->prepare("UPDATE clients SET name = ? WHERE id = ?");
            $updateStmt->execute([$nom_complet, $verif['client_id']]);
            echo "✓ Client #{$verif['client_id']}: '{$client['name']}' → '{$nom_complet}'\n";
            $total_updated++;
        }
    }
    
    echo "\n===========================================\n";
    echo "Synchronisation complète terminée !\n";
    echo "Total mis à jour : $total_updated client(s)\n";
    echo "===========================================\n";
    
} catch (PDOException $e) {
    echo "Erreur lors de la synchronisation : " . $e->getMessage() . "\n";
    exit(1);
}
