<?php
// public/ajax_salaries_details.php
// Récupère les détails de la masse salariale

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

header('Content-Type: application/json');

try {
    $start_date = isset($_GET['start_date']) && $_GET['start_date'] !== '' ? $_GET['start_date'] : null;
    $end_date = isset($_GET['end_date']) && $_GET['end_date'] !== '' ? $_GET['end_date'] : null;
    
    // Vérifier si la table existe
    $check = $pdo->query("SHOW TABLES LIKE 'employee_salaries'");
    if ($check->rowCount() == 0) {
        echo json_encode(['success' => true, 'salaries' => [], 'count' => 0]);
        exit;
    }
    
    // Requête pour récupérer les salaires
    $sql = "SELECT 
                id,
                employee_name,
                amount,
                payment_date,
                note
            FROM employee_salaries";
    
    $params = [];
    
    if ($start_date !== null && $end_date !== null) {
        $sd = $start_date !== '' ? $start_date : '1970-01-01';
        $ed = $end_date !== '' ? $end_date : date('Y-m-d');
        $sql .= " WHERE DATE(payment_date) BETWEEN ? AND ?";
        $params[] = $sd;
        $params[] = $ed;
    }
    
    $sql .= " ORDER BY payment_date DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $salaries = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formater les données
    foreach ($salaries as &$salary) {
        $salary['payment_date'] = date('d/m/Y', strtotime($salary['payment_date']));
        $salary['amount'] = (float)$salary['amount'];
    }
    
    echo json_encode([
        'success' => true,
        'salaries' => $salaries,
        'count' => count($salaries)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
