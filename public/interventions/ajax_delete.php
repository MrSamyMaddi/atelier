<?php
// interventions/ajax_delete.php - AJAX endpoint for deleting interventions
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
        $pdo->beginTransaction();
        
        // Delete related records first
        $pdo->prepare('DELETE FROM intervention_parts WHERE intervention_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM intervention_services WHERE intervention_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM intervention_assignments WHERE intervention_id = ?')->execute([$id]);
        
        // Delete intervention
        $stmt = $pdo->prepare('DELETE FROM interventions WHERE id = ?');
        $stmt->execute([$id]);
        
        if ($stmt->rowCount() > 0) {
            $pdo->commit();
            json_response(true, 'Intervention supprimée avec succès');
        } else {
            $pdo->rollBack();
            json_response(false, 'Intervention introuvable');
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        json_response(false, 'Erreur: ' . $e->getMessage());
    }
}

json_response(false, 'Requête invalide');
