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
$expense_date = trim($_POST['expense_date'] ?? '');
$category_id = $_POST['category_id'] ?? null;
$amount = trim($_POST['amount'] ?? '');
$note = trim($_POST['note'] ?? '');

// Validation
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID invalide']);
    exit;
}

if (empty($expense_date)) {
    echo json_encode(['success' => false, 'message' => 'La date est obligatoire']);
    exit;
}

if (empty($amount) || !is_numeric($amount) || floatval($amount) <= 0) {
    echo json_encode(['success' => false, 'message' => 'Le montant doit être supérieur à 0']);
    exit;
}

// Vérifier que la dépense existe
$check = $pdo->prepare('SELECT id FROM expenses WHERE id = ?');
$check->execute([$id]);
if (!$check->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Dépense introuvable']);
    exit;
}

try {
    $stmt = $pdo->prepare('
        UPDATE expenses 
        SET expense_date = ?, category_id = ?, amount = ?, note = ?
        WHERE id = ?
    ');
    
    $stmt->execute([
        $expense_date,
        $category_id === '' ? null : intval($category_id),
        floatval($amount),
        $note,
        $id
    ]);
    
    // Récupérer les données mises à jour avec la catégorie
    $result = $pdo->prepare('
        SELECT e.*, c.name AS category_name
        FROM expenses e
        LEFT JOIN expenses_categories c ON e.category_id = c.id
        WHERE e.id = ?
    ');
    $result->execute([$id]);
    $expense = $result->fetch();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Dépense modifiée avec succès',
        'expense' => $expense
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la modification: ' . $e->getMessage()]);
}
