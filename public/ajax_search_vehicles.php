<?php
/**
 * AJAX endpoint pour rechercher des véhicules
 */
require_once __DIR__ . '/../includes/db.php';
// Authentification temporairement désactivée pour debug
// require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

$search = $_GET['q'] ?? '';
$client_id = $_GET['client_id'] ?? null;
$search = trim($search);

try {
    if ($client_id && is_numeric($client_id)) {
        // Rechercher les véhicules d'un client spécifique
        $stmt = $pdo->prepare("
            SELECT 
                v.id,
                v.client_id,
                v.plate,
                v.make,
                v.model,
                v.year,
                v.vin,
                c.name as client_name,
                COUNT(DISTINCT i.id) as total_interventions
            FROM vehicles v
            LEFT JOIN clients c ON c.id = v.client_id
            LEFT JOIN interventions i ON i.vehicle_id = v.id
            WHERE v.client_id = :client_id
            GROUP BY v.id
            ORDER BY v.plate
        ");
        $stmt->execute([':client_id' => $client_id]);
    } else if (strlen($search) >= 2) {
        // Recherche générale de véhicules
        $stmt = $pdo->prepare("
            SELECT 
                v.id,
                v.client_id,
                v.plate,
                v.make,
                v.model,
                v.year,
                v.vin,
                c.name as client_name,
                COUNT(DISTINCT i.id) as total_interventions
            FROM vehicles v
            LEFT JOIN clients c ON c.id = v.client_id
            LEFT JOIN interventions i ON i.vehicle_id = v.id
            WHERE 
                v.plate LIKE :search 
                OR v.vin LIKE :search 
                OR v.make LIKE :search 
                OR v.model LIKE :search
                OR c.name LIKE :search
            GROUP BY v.id
            ORDER BY v.plate
            LIMIT 20
        ");
        $stmt->execute([':search' => "%$search%"]);
    } else {
        echo json_encode([]);
        exit;
    }
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($results);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur lors de la recherche']);
}
