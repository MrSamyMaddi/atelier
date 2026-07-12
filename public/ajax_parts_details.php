<?php
// public/ajax_parts_details.php
// Récupère les détails des pièces vendues dans les interventions

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

header('Content-Type: application/json');

try {
    $start_date = isset($_GET['start_date']) && $_GET['start_date'] !== '' ? $_GET['start_date'] : null;
    $end_date = isset($_GET['end_date']) && $_GET['end_date'] !== '' ? $_GET['end_date'] : null;
    
    // Requête pour récupérer les pièces vendues dans les interventions terminées
    $sql = "SELECT 
                ip.id,
                ip.intervention_id,
                ip.name as part_name,
                ip.quantity,
                ip.unit_price,
                ip.total,
                COALESCE(ip.benefit, 0) as benefit,
                i.start_date as intervention_date,
                i.status,
                COALESCE(c.name, 'Client inconnu') as client_name,
                CONCAT(COALESCE(v.make, ''), ' ', COALESCE(v.model, ''), ' (', COALESCE(v.plate, ''), ')') as vehicle_info
            FROM intervention_parts ip
            JOIN interventions i ON ip.intervention_id = i.id
            LEFT JOIN vehicles v ON i.vehicle_id = v.id
            LEFT JOIN clients c ON v.client_id = c.id
            WHERE i.status = 'completed'";
    
    $params = [];
    
    if ($start_date !== null && $end_date !== null) {
        $sd = $start_date !== '' ? $start_date : '1970-01-01';
        $ed = $end_date !== '' ? $end_date : date('Y-m-d');
        $sql .= " AND DATE(i.start_date) BETWEEN ? AND ?";
        $params[] = $sd;
        $params[] = $ed;
    }
    
    $sql .= " ORDER BY i.start_date DESC, ip.id DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $parts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formater les données
    foreach ($parts as &$part) {
        $part['intervention_date'] = date('d/m/Y', strtotime($part['intervention_date']));
        $part['unit_price'] = (float)$part['unit_price'];
        $part['total'] = (float)$part['total'];
        $part['benefit'] = (float)$part['benefit'];
        $part['quantity'] = (int)$part['quantity'];
    }
    
    echo json_encode([
        'success' => true,
        'parts' => $parts,
        'count' => count($parts)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
