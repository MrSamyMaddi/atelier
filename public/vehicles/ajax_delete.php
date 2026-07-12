<?php
// vehicles/ajax_delete.php - AJAX endpoint for deleting vehicles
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
        // Check if vehicle has interventions
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM interventions WHERE vehicle_id = ?');
        $stmt->execute([$id]);
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            json_response(false, "Impossible de supprimer ce véhicule car il a $count intervention(s) associée(s)");
        }
        
        $stmt = $pdo->prepare('DELETE FROM vehicles WHERE id = ?');
        $stmt->execute([$id]);
        
        if ($stmt->rowCount() > 0) {
            json_response(true, 'Véhicule supprimé avec succès');
        } else {
            json_response(false, 'Véhicule introuvable');
        }
    } catch (Exception $e) {
        json_response(false, 'Erreur: ' . $e->getMessage());
    }
}

json_response(false, 'Requête invalide');
