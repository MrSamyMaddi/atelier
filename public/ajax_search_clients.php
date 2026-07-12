<?php
/**
 * AJAX endpoint pour rechercher des clients
 */
require_once __DIR__ . '/../includes/db.php';
// Authentification temporairement désactivée pour debug
// require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

$search = $_GET['q'] ?? '';
$search = trim($search);

if (strlen($search) < 2) {
    echo json_encode([]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            c.id,
            c.name,
            c.phone,
            c.email,
            c.address,
            COUNT(DISTINCT i.id) as total_interventions,
            COUNT(DISTINCT v.id) as total_vehicles
        FROM clients c
        LEFT JOIN vehicles v ON v.client_id = c.id
        LEFT JOIN interventions i ON i.vehicle_id = v.id
        WHERE 
            c.name LIKE :search 
            OR c.phone LIKE :search 
            OR c.email LIKE :search
        GROUP BY c.id
        ORDER BY c.name
        LIMIT 20
    ");
    
    $stmt->execute([':search' => "%$search%"]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($results);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur lors de la recherche']);
}
