<?php
// public/ajax_direct_sales_details.php
// Récupère les détails des ventes directes de pièces

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

header('Content-Type: application/json');

try {
    $start_date = isset($_GET['start_date']) && $_GET['start_date'] !== '' ? $_GET['start_date'] : null;
    $end_date = isset($_GET['end_date']) && $_GET['end_date'] !== '' ? $_GET['end_date'] : null;
    
    // Vérifier si la table existe
    $check = $pdo->query("SHOW TABLES LIKE 'parts_sold'");
    if ($check->rowCount() == 0) {
        echo json_encode(['success' => true, 'sales' => [], 'count' => 0]);
        exit;
    }
    
    // Requête pour récupérer les ventes directes
    $sql = "SELECT 
                id,
                part_name,
                quantity,
                unit_sale_price,
                total_price,
                COALESCE(benefit, 0) as benefit,
                client_name,
                sold_at
            FROM parts_sold";
    
    $params = [];
    
    if ($start_date !== null && $end_date !== null) {
        $sd = $start_date !== '' ? $start_date : '1970-01-01';
        $ed = $end_date !== '' ? $end_date : date('Y-m-d');
        $sql .= " WHERE DATE(sold_at) BETWEEN ? AND ?";
        $params[] = $sd;
        $params[] = $ed;
    }
    
    $sql .= " ORDER BY sold_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formater les données
    foreach ($sales as &$sale) {
        $sale['sold_date'] = date('d/m/Y H:i', strtotime($sale['sold_at']));
        $sale['unit_sale_price'] = (float)$sale['unit_sale_price'];
        $sale['total_price'] = (float)$sale['total_price'];
        $sale['benefit'] = (float)$sale['benefit'];
        $sale['quantity'] = (int)$sale['quantity'];
    }
    
    echo json_encode([
        'success' => true,
        'sales' => $sales,
        'count' => count($sales)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
