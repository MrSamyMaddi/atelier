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

$name = trim($_POST['name'] ?? '');
$role = trim($_POST['role'] ?? '');

// Validation
if (empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Le nom est obligatoire']);
    exit;
}

try {
    $stmt = $pdo->prepare('INSERT INTO employees (name, role, default_percent, created_at) VALUES (?, ?, 0, NOW())');
    $stmt->execute([$name, $role]);
    
    $id = $pdo->lastInsertId();
    
    // Récupérer les données insérées
    $result = $pdo->prepare('SELECT * FROM employees WHERE id = ?');
    $result->execute([$id]);
    $employee = $result->fetch();
    
    echo json_encode([
        'success' => true,
        'message' => 'Employé ajouté avec succès',
        'employee' => $employee
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'ajout: ' . $e->getMessage()]);
}
