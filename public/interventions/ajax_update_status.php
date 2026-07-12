<?php
// interventions/ajax_update_status.php - AJAX endpoint for updating intervention status
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/modal_helpers.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_ajax()) {
    $id = intval($_POST['id'] ?? 0);
    $status = trim($_POST['status'] ?? '');
    
    if ($id <= 0) {
        json_response(false, 'ID invalide');
    }
    
    $allowed_statuses = ['pending', 'in-progress', 'completed', 'cancelled'];
    if (!in_array($status, $allowed_statuses)) {
        json_response(false, 'Statut invalide');
    }
    
    try {
        $stmt = $pdo->prepare('UPDATE interventions SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
        
        if ($stmt->rowCount() > 0) {
            json_response(true, 'Statut mis à jour', ['status' => $status]);
        } else {
            json_response(false, 'Intervention introuvable');
        }
    } catch (Exception $e) {
        json_response(false, 'Erreur: ' . $e->getMessage());
    }
}

json_response(false, 'Requête invalide');
