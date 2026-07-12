<?php
/**
 * AJAX endpoint pour récupérer les détails d'un véhicule
 */
require_once __DIR__ . '/../includes/db.php';
// Authentification temporairement désactivée pour debug
// require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

$vehicle_id = $_GET['id'] ?? null;

if (!$vehicle_id || !is_numeric($vehicle_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'ID véhicule invalide']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            v.id,
            v.client_id,
            v.plate,
            v.make,
            v.model,
            v.year,
            v.vin,
            v.notes,
            c.name as client_name,
            c.phone as client_phone,
            c.email as client_email,
            c.address as client_address
        FROM vehicles v
        LEFT JOIN clients c ON c.id = v.client_id
        WHERE v.id = :id
        LIMIT 1
    ");
    
    $stmt->execute([':id' => $vehicle_id]);
    $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($vehicle) {
        echo json_encode($vehicle);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Véhicule non trouvé']);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur lors de la récupération des données']);
}
