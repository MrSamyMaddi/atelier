<?php
// parts/ajax_delete.php - AJAX endpoint for deleting parts
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/modal_helpers.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_ajax()) {
    $id = intval($_POST['id'] ?? 0);
    
    if ($id <= 0) {
        json_response(false, 'ID invalide');
    }
    
    try {
        $stmt = $pdo->prepare('DELETE FROM parts WHERE id = ?');
        $stmt->execute([$id]);
        
        if ($stmt->rowCount() > 0) {
            json_response(true, 'Pièce supprimée avec succès');
        } else {
            json_response(false, 'Pièce introuvable');
        }
    } catch (Exception $e) {
        json_response(false, 'Erreur: ' . $e->getMessage());
    }
}

json_response(false, 'Requête invalide');
