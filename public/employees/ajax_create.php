<?php
// employees/ajax_create.php - AJAX endpoint for creating employees
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/modal_helpers.php';
require_login();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_ajax()) {
    $name = trim($_POST['name'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $default_percent = trim($_POST['default_percent'] ?? '0');
    
    if ($name === '') {
        json_response(false, 'Nom requis');
    }
    
    // Normalize percentage
    $dp = str_replace(',', '.', $default_percent);
    if (!is_numeric($dp)) {
        json_response(false, 'Pourcentage invalide');
    }
    $dp = number_format((float)$dp, 2, '.', '');
    
    try {
        $stmt = $pdo->prepare('INSERT INTO employees (name, role, default_percent, created_at) VALUES (?, ?, ?, NOW())');
        $stmt->execute([$name, $role, $dp]);
        json_response(true, 'Employé ajouté avec succès', ['id' => $pdo->lastInsertId()]);
    } catch (Exception $e) {
        json_response(false, 'Erreur: ' . $e->getMessage());
    }
}

// Return form HTML for modal
?>
<form data-ajax="true" method="post" action="<?=htmlspecialchars(BASE_URL . 'employees/ajax_create.php')?>">
  <div class="mb-3">
    <label class="form-label">Nom *</label>
    <input name="name" class="form-control" required autofocus>
  </div>
  <div class="mb-3">
    <label class="form-label">Rôle</label>
    <input name="role" class="form-control" placeholder="Ex: Mécanicien, Chef d'atelier...">
  </div>
  <div class="mb-3">
    <label class="form-label">Pourcentage par défaut (%)</label>
    <input name="default_percent" class="form-control" type="text" value="0.00">
    <div class="form-text">Ce pourcentage ne sera plus appliqué automatiquement.</div>
  </div>
  <div class="d-flex justify-content-end gap-2">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
    <button type="submit" class="btn btn-success">Enregistrer</button>
  </div>
</form>
