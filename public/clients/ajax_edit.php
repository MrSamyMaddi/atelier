<?php
// clients/ajax_edit.php - AJAX endpoint for editing clients
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/modal_helpers.php';
require_login();

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    if (is_ajax()) {
        json_response(false, 'ID invalide');
    }
    exit('ID invalide');
}

// Fetch client
$stmt = $pdo->prepare('SELECT * FROM clients WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$client = $stmt->fetch();

if (!$client) {
    if (is_ajax()) {
        json_response(false, 'Client introuvable');
    }
    exit('Client introuvable');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_ajax()) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    if ($name === '') {
        json_response(false, 'Nom requis');
    }
    
    try {
        $stmt = $pdo->prepare('UPDATE clients SET name = ?, phone = ?, email = ?, address = ? WHERE id = ?');
        $stmt->execute([$name, $phone, $email, $address ?: null, $id]);
        
        // Synchroniser le nom du client dans les interventions liées via les véhicules
        try {
            $syncStmt = $pdo->prepare('
                UPDATE interventions i
                JOIN vehicles v ON i.vehicle_id = v.id
                SET i.vehicle_client_name = ?
                WHERE v.client_id = ?
            ');
            $syncStmt->execute([$name, $id]);
        } catch (Exception $e) {
            // Ignorer les erreurs de synchronisation pour ne pas bloquer la mise à jour du client
        }
        
        json_response(true, 'Client modifié avec succès');
    } catch (Exception $e) {
        json_response(false, 'Erreur: ' . $e->getMessage());
    }
}

// Return form HTML for modal
?>
<form data-ajax="true" method="post" action="<?=htmlspecialchars(BASE_URL . 'clients/ajax_edit.php?id=' . $id)?>">
  <div class="mb-3">
    <label class="form-label">Nom *</label>
    <input name="name" class="form-control" value="<?=htmlspecialchars($client['name'])?>" required autofocus>
  </div>
  <div class="mb-3">
    <label class="form-label">Téléphone</label>
    <input name="phone" class="form-control" type="tel" value="<?=htmlspecialchars($client['phone'] ?? '')?>">
  </div>
  <div class="mb-3">
    <label class="form-label">Email</label>
    <input name="email" class="form-control" type="email" value="<?=htmlspecialchars($client['email'] ?? '')?>">
  </div>
  <div class="mb-3">
    <label class="form-label">Adresse</label>
    <textarea name="address" class="form-control" rows="3"><?=htmlspecialchars($client['address'] ?? '')?></textarea>
  </div>
  <div class="d-flex justify-content-end gap-2">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
    <button type="submit" class="btn btn-primary">Modifier</button>
  </div>
</form>
