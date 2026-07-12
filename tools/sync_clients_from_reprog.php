<?php
/**
 * Script pour synchroniser les noms/prénoms des clients depuis les reprogrammations
 * Met à jour la table clients avec les noms complets
 */

require_once __DIR__ . '/../includes/db.php';

try {
    echo "Synchronisation des noms de clients depuis les reprogrammations...\n\n";
    
    // Trouver toutes les reprogrammations avec client_id et un prénom renseigné
    $stmt = $pdo->query("
        SELECT DISTINCT r.client_id, r.client_nom, r.client_prenom
        FROM reprogrammations r
        WHERE r.client_id IS NOT NULL 
        AND r.client_prenom IS NOT NULL 
        AND r.client_prenom != ''
    ");
    
    $reprogrammations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($reprogrammations) === 0) {
        echo "Aucune reprogrammation avec prénom à synchroniser.\n";
        exit(0);
    }
    
    echo "Trouvé " . count($reprogrammations) . " client(s) à vérifier.\n\n";
    
    $updated = 0;
    foreach ($reprogrammations as $reprog) {
        // Récupérer le client actuel
        $stmt = $pdo->prepare("SELECT id, name FROM clients WHERE id = ?");
        $stmt->execute([$reprog['client_id']]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$client) {
            echo "⚠ Client ID {$reprog['client_id']} n'existe pas, ignoré.\n";
            continue;
        }
        
        $nom_complet = trim($reprog['client_nom'] . ' ' . $reprog['client_prenom']);
        
        // Si le nom actuel ne contient pas le prénom, mettre à jour
        if ($client['name'] !== $nom_complet) {
            $updateStmt = $pdo->prepare("UPDATE clients SET name = ? WHERE id = ?");
            $updateStmt->execute([$nom_complet, $reprog['client_id']]);
            
            echo "✓ Client #{$reprog['client_id']}: '{$client['name']}' → '{$nom_complet}'\n";
            $updated++;
        }
    }
    
    echo "\n===========================================\n";
    echo "Synchronisation terminée !\n";
    echo "Total mis à jour : $updated client(s)\n";
    echo "===========================================\n";
    
} catch (PDOException $e) {
    echo "Erreur lors de la synchronisation : " . $e->getMessage() . "\n";
    exit(1);
}
