<?php
/**
 * AJAX endpoint pour récupérer les détails d'un client
 */
require_once __DIR__ . '/../includes/db.php';
// Authentification temporairement désactivée pour debug
// require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

$client_id = $_GET['id'] ?? null;

if (!$client_id || !is_numeric($client_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'ID client invalide']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            c.id,
            c.name,
            c.phone,
            c.email,
            c.address
        FROM clients c
        WHERE c.id = :id
        LIMIT 1
    ");
    
    $stmt->execute([':id' => $client_id]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($client) {
        echo json_encode($client);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Client non trouvé']);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur lors de la récupération des données']);
}
