<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

header('Content-Type: application/json');

// Authentification temporairement désactivée pour debug
// require_login();

$client_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($client_id <= 0) {
    echo json_encode(['error' => 'ID client invalide']);
    exit;
}

try {
    // Récupérer les informations du client
    $stmt = $pdo->prepare('SELECT * FROM clients WHERE id = ? LIMIT 1');
    $stmt->execute([$client_id]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$client) {
        echo json_encode(['error' => 'Client non trouvé']);
        exit;
    }
    
    // Récupérer les véhicules du client
    $stmt = $pdo->prepare('SELECT * FROM vehicles WHERE client_id = ? ORDER BY created_at DESC');
    $stmt->execute([$client_id]);
    $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les interventions
    $interventions = [];
    try {
        // Via vehicle_id
        $stmt = $pdo->prepare('
            SELECT i.*, ic.name as category_name 
            FROM interventions i 
            LEFT JOIN intervention_categories ic ON i.category_id = ic.id
            WHERE i.vehicle_id IN (SELECT id FROM vehicles WHERE client_id = ?)
            ORDER BY i.start_date DESC
        ');
        $stmt->execute([$client_id]);
        $interventions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Ignore si la table n'existe pas
    }
    
    // Récupérer les reprogrammations
    $reprogrammations = [];
    try {
        $stmt = $pdo->prepare('
            SELECT * FROM reprogrammations 
            WHERE client_id = ? OR vehicle_id IN (SELECT id FROM vehicles WHERE client_id = ?)
            ORDER BY created_at DESC
        ');
        $stmt->execute([$client_id, $client_id]);
        $reprogrammations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Ignore si la table n'existe pas
    }
    
    // Récupérer les vérifications kilométriques
    $verifications = [];
    try {
        $stmt = $pdo->prepare('
            SELECT * FROM verifications_kilometrage 
            WHERE client_id = ? OR vehicle_id IN (SELECT id FROM vehicles WHERE client_id = ?)
            ORDER BY created_at DESC
        ');
        $stmt->execute([$client_id, $client_id]);
        $verifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Ignore si la table n'existe pas
    }
    
    echo json_encode([
        'success' => true,
        'client' => $client,
        'vehicles' => $vehicles,
        'interventions' => $interventions,
        'reprogrammations' => $reprogrammations,
        'verifications' => $verifications,
        'totals' => [
            'vehicles' => count($vehicles),
            'interventions' => count($interventions),
            'reprogrammations' => count($reprogrammations),
            'verifications' => count($verifications)
        ]
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Erreur: ' . $e->getMessage()]);
}
