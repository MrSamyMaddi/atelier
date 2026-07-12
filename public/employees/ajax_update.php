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
$name = trim($_POST['name'] ?? '');
$role = trim($_POST['role'] ?? '');

// Validation
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID invalide']);
    exit;
}

if (empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Le nom est obligatoire']);
    exit;
}

// Vérifier que l'employé existe
$check = $pdo->prepare('SELECT id FROM employees WHERE id = ?');
$check->execute([$id]);
if (!$check->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Employé introuvable']);
    exit;
}

try {
    $stmt = $pdo->prepare('UPDATE employees SET name = ?, role = ? WHERE id = ?');
    $stmt->execute([$name, $role, $id]);
    
    // Récupérer les données mises à jour
    $result = $pdo->prepare('SELECT * FROM employees WHERE id = ?');
    $result->execute([$id]);
    $employee = $result->fetch();
    
    echo json_encode([
        'success' => true,
        'message' => 'Employé modifié avec succès',
        'employee' => $employee
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la modification: ' . $e->getMessage()]);
}
