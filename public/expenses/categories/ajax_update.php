<?php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

$id = intval($_POST['id'] ?? 0);
$name = trim($_POST['name'] ?? '');

// Validation
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID invalide']);
    exit;
}

if (empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Le nom de la catégorie est obligatoire']);
    exit;
}

// Vérifier que la catégorie existe
$check = $pdo->prepare('SELECT id FROM expenses_categories WHERE id = ?');
$check->execute([$id]);
if (!$check->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Catégorie introuvable']);
    exit;
}

// Vérifier qu'aucune autre catégorie n'a déjà ce nom
$checkName = $pdo->prepare('SELECT id FROM expenses_categories WHERE name = ? AND id != ?');
$checkName->execute([$name, $id]);
if ($checkName->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Une catégorie avec ce nom existe déjà']);
    exit;
}

try {
    $stmt = $pdo->prepare('UPDATE expenses_categories SET name = ? WHERE id = ?');
    $stmt->execute([$name, $id]);
    
    // Récupérer les données mises à jour
    $result = $pdo->prepare('SELECT * FROM expenses_categories WHERE id = ?');
    $result->execute([$id]);
    $category = $result->fetch();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Catégorie modifiée avec succès',
        'category' => $category
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la modification: ' . $e->getMessage()]);
}
