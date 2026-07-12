<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
header('Content-Type: application/json');
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_id = (isset($_POST['client_id']) && $_POST['client_id'] !== '') ? intval($_POST['client_id']) : null;
    $make = trim($_POST['make'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $plate = trim($_POST['plate'] ?? '');
    $vin = trim($_POST['vin'] ?? '');
    
    if ($plate === '' && $vin === '') {
        echo json_encode(['success' => false, 'error' => 'Plaque ou VIN requis']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare('INSERT INTO vehicles (client_id, make, model, plate, vin, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
        $stmt->execute([$client_id, $make ?: null, $model ?: null, $plate ?: null, $vin ?: null]);
        $id = $pdo->lastInsertId();
        
        $label = trim(($plate ?: '') . ' — ' . trim(($make ?? '') . ' ' . ($model ?? '')));
        if ($label === '—') $label = ($vin ?? 'Véhicule #' . $id);
        
        echo json_encode(['success' => true, 'id' => $id, 'label' => $label, 'client_id' => $client_id]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Erreur : ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Méthode invalide']);
}
