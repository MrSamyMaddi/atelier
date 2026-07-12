<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
header('Content-Type: application/json');
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    if ($name === '') {
        echo json_encode(['success' => false, 'error' => 'Nom requis']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare('INSERT INTO clients (name, phone, address, created_at) VALUES (?, ?, ?, NOW())');
        $stmt->execute([$name, $phone ?: null, $address ?: null]);
        $id = $pdo->lastInsertId();
        
        echo json_encode(['success' => true, 'id' => $id, 'name' => $name]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Erreur : ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Méthode invalide']);
}
