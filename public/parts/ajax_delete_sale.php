<?php
// public/parts/ajax_delete_sale.php
// Supprimer une vente directe

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID invalide']);
    exit;
}

try {
    // Récupérer les infos de la vente avant suppression pour restaurer le stock
    $stmt = $pdo->prepare('SELECT part_id, quantity FROM parts_sold WHERE id = ?');
    $stmt->execute([$id]);
    $sale = $stmt->fetch();
    
    if (!$sale) {
        echo json_encode(['success' => false, 'message' => 'Vente introuvable']);
        exit;
    }
    
    // Restaurer le stock si la pièce est du catalogue
    if ($sale['part_id']) {
        $update_stock = $pdo->prepare('UPDATE parts SET stock = stock + ? WHERE id = ?');
        $update_stock->execute([$sale['quantity'], $sale['part_id']]);
    }
    
    // Supprimer la vente
    $delete = $pdo->prepare('DELETE FROM parts_sold WHERE id = ?');
    $delete->execute([$id]);
    
    echo json_encode(['success' => true, 'message' => 'Vente supprimée avec succès']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
