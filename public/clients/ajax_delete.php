<?php
// clients/ajax_delete.php - AJAX endpoint for deleting clients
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
        // Check if client has vehicles
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM vehicles WHERE client_id = ?');
        $stmt->execute([$id]);
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            json_response(false, "Impossible de supprimer ce client car il a $count véhicule(s) associé(s)");
        }
        
        $stmt = $pdo->prepare('DELETE FROM clients WHERE id = ?');
        $stmt->execute([$id]);
        
        if ($stmt->rowCount() > 0) {
            json_response(true, 'Client supprimé avec succès');
        } else {
            json_response(false, 'Client introuvable');
        }
    } catch (Exception $e) {
        json_response(false, 'Erreur: ' . $e->getMessage());
    }
}

json_response(false, 'Requête invalide');
