<?php
// public/ajax_expenses_details.php
// Récupère les détails des dépenses générales

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

header('Content-Type: application/json');

try {
    $start_date = isset($_GET['start_date']) && $_GET['start_date'] !== '' ? $_GET['start_date'] : null;
    $end_date = isset($_GET['end_date']) && $_GET['end_date'] !== '' ? $_GET['end_date'] : null;
    
    // Vérifier si la table expense_categories existe
    $check_categories = $pdo->query("SHOW TABLES LIKE 'expenses_categories'");
    $has_categories = $check_categories->rowCount() > 0;
    
    // Requête pour récupérer les dépenses
    if ($has_categories) {
        $sql = "SELECT 
                    e.id,
                    e.note as description,
                    e.amount,
                    e.expense_date,
                    COALESCE(ec.name, e.category) as category_name
                FROM expenses e
                LEFT JOIN expenses_categories ec ON e.category_id = ec.id";
    } else {
        $sql = "SELECT 
                    id,
                    note as description,
                    amount,
                    expense_date,
                    category as category_name
                FROM expenses";
    }
    
    $params = [];
    
    if ($start_date !== null && $end_date !== null) {
        $sd = $start_date !== '' ? $start_date : '1970-01-01';
        $ed = $end_date !== '' ? $end_date : date('Y-m-d');
        if ($has_categories) {
            $sql .= " WHERE DATE(e.expense_date) BETWEEN ? AND ?";
        } else {
            $sql .= " WHERE DATE(expense_date) BETWEEN ? AND ?";
        }
        $params[] = $sd;
        $params[] = $ed;
    }
    
    if ($has_categories) {
        $sql .= " ORDER BY e.expense_date DESC";
    } else {
        $sql .= " ORDER BY expense_date DESC";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formater les données
    foreach ($expenses as &$expense) {
        $expense['expense_date'] = date('d/m/Y', strtotime($expense['expense_date']));
        $expense['amount'] = (float)$expense['amount'];
    }
    
    echo json_encode([
        'success' => true,
        'expenses' => $expenses,
        'count' => count($expenses)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
