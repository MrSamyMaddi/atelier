<?php
// clients/ajax_create.php - AJAX endpoint for creating clients
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/modal_helpers.php';
require_login();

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
        $stmt = $pdo->prepare('INSERT INTO clients (name, phone, email, address, created_at) VALUES (?, ?, ?, ?, NOW())');
        $stmt->execute([$name, $phone, $email, $address ?: null]);
        json_response(true, 'Client ajouté avec succès', ['id' => $pdo->lastInsertId()]);
    } catch (Exception $e) {
        json_response(false, 'Erreur: ' . $e->getMessage());
    }
}

// Return form HTML for modal
?>
<form data-ajax="true" method="post" action="<?=htmlspecialchars(BASE_URL . 'clients/ajax_create.php')?>">
  <div class="mb-3">
    <label class="form-label">Nom *</label>
    <input name="name" class="form-control" required autofocus>
  </div>
  <div class="mb-3">
    <label class="form-label">Téléphone</label>
    <input name="phone" class="form-control" type="tel">
  </div>
  <div class="mb-3">
    <label class="form-label">Email</label>
    <input name="email" class="form-control" type="email">
  </div>
  <div class="mb-3">
    <label class="form-label">Adresse</label>
    <textarea name="address" class="form-control" rows="3"></textarea>
  </div>
  <div class="d-flex justify-content-end gap-2">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
    <button type="submit" class="btn btn-success">Enregistrer</button>
  </div>
</form>
