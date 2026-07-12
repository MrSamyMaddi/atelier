<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
header('Content-Type: application/json');
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    
    if ($name === '') {
        echo json_encode(['success' => false, 'error' => 'Nom requis']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare('INSERT INTO intervention_categories (name) VALUES (?)');
        $stmt->execute([$name]);
        $id = $pdo->lastInsertId();
        
        echo json_encode(['success' => true, 'id' => $id, 'name' => $name]);
    } catch (PDOException $e) {
        if (!empty($e->errorInfo[1]) && $e->errorInfo[1] == 1062) {
            echo json_encode(['success' => false, 'error' => 'Cette catégorie existe déjà']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Erreur : ' . $e->getMessage()]);
        }
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Méthode invalide']);
}
