<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

$id = intval($_POST['id'] ?? 0);
$employee_id = $_POST['employee_id'] ?? null;
$employee_name = trim($_POST['employee_name'] ?? '');
$amount = trim($_POST['amount'] ?? '');
$payment_date = $_POST['payment_date'] ?? date('Y-m-d');
$note = trim($_POST['note'] ?? '');

// Validation
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID invalide']);
    exit;
}

// Si employee_id est fourni, récupérer le nom
if ($employee_id !== null && $employee_id !== '') {
    $emp_stmt = $pdo->prepare('SELECT name FROM employees WHERE id = ?');
    $emp_stmt->execute([intval($employee_id)]);
    $emp_row = $emp_stmt->fetch();
    if ($emp_row) {
        $employee_name = $emp_row['name'];
    }
}

if (empty($employee_name)) {
    echo json_encode(['success' => false, 'message' => 'Le nom de l\'employé est obligatoire']);
    exit;
}

// Normaliser le montant
$a = str_replace(' ', '', $amount);
$a = str_replace(',', '.', $a);
if ($a === '' || !is_numeric($a) || floatval($a) <= 0) {
    echo json_encode(['success' => false, 'message' => 'Le montant doit être supérieur à 0']);
    exit;
}
$amount_val = number_format((float)$a, 2, '.', '');

// Valider la date
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $payment_date)) {
    echo json_encode(['success' => false, 'message' => 'Date invalide']);
    exit;
}

// Vérifier que le salaire existe
$check = $pdo->prepare('SELECT id FROM employee_salaries WHERE id = ?');
$check->execute([$id]);
if (!$check->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Paiement introuvable']);
    exit;
}

try {
    $stmt = $pdo->prepare('UPDATE employee_salaries SET employee_id = ?, employee_name = ?, amount = ?, payment_date = ?, note = ? WHERE id = ?');
    $stmt->execute([
        $employee_id === '' ? null : intval($employee_id),
        $employee_name,
        $amount_val,
        $payment_date,
        $note ?: null,
        $id
    ]);
    
    // Récupérer les données mises à jour
    $result = $pdo->prepare('SELECT * FROM employee_salaries WHERE id = ?');
    $result->execute([$id]);
    $salary = $result->fetch();
    
    echo json_encode([
        'success' => true,
        'message' => 'Paiement modifié avec succès',
        'salary' => $salary
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la modification: ' . $e->getMessage()]);
}
