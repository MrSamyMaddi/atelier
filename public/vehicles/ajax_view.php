<?php
// vehicles/ajax_view.php - AJAX endpoint for viewing vehicle details
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/modal_helpers.php';
require_login();

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    if (is_ajax()) json_response(false, 'ID invalide');
    exit('ID invalide');
}

// Fetch vehicle with client info
$stmt = $pdo->prepare('SELECT v.*, c.name AS client_name FROM vehicles v LEFT JOIN clients c ON v.client_id = c.id WHERE v.id = ? LIMIT 1');
$stmt->execute([$id]);
$v = $stmt->fetch();

if (!$v) {
    if (is_ajax()) json_response(false, 'Véhicule introuvable');
    exit('Véhicule introuvable');
}

// Get interventions count
$stmt = $pdo->prepare('SELECT COUNT(*) FROM interventions WHERE vehicle_id = ?');
$stmt->execute([$id]);
$interventionsCount = $stmt->fetchColumn();

$formatDA = function($n) {
    return number_format((float)$n, 2, ',', ' ') . ' DA';
};

$total_f = (float)($v['total'] ?? 0);
$fees_f = (float)($v['fees'] ?? 0);
$profit_f = $total_f - $fees_f;
?>

<div class="row">
  <div class="col-md-6">
    <h6 class="text-muted mb-2">Informations générales</h6>
    <table class="table table-sm">
      <tr><th width="40%">ID</th><td>#<?=intval($v['id'])?></td></tr>
      <tr><th>Client</th><td><?=!empty($v['client_name']) ? h($v['client_name']) : '<span class="text-muted">Non mentionné</span>'?></td></tr>
      <tr><th>Marque</th><td><?=h($v['make'] ?? '-')?></td></tr>
      <tr><th>Modèle</th><td><?=h($v['model'] ?? '-')?></td></tr>
      <tr><th>Année</th><td><?=h($v['year'] ?? '-')?></td></tr>
      <tr><th>Plaque</th><td><?=h($v['plate'] ?? '-')?></td></tr>
      <tr><th>VIN</th><td><?=h($v['vin'] ?? '-')?></td></tr>
    </table>
  </div>
  
  <div class="col-md-6">
    <h6 class="text-muted mb-2">Finances</h6>
    <table class="table table-sm">
      <tr><th width="40%">Total</th><td class="text-end"><?=h($formatDA($total_f))?></td></tr>
      <tr><th>Frais</th><td class="text-end"><?=h($formatDA($fees_f))?></td></tr>
      <tr><th>Bénéfice</th><td class="text-end fw-bold <?=($profit_f >= 0) ? 'text-success' : 'text-danger'?>"><?=h($formatDA($profit_f))?></td></tr>
    </table>
    
    <h6 class="text-muted mb-2 mt-3">Statistiques</h6>
    <table class="table table-sm">
      <tr><th width="40%">Interventions</th><td><?=intval($interventionsCount)?></td></tr>
      <tr><th>Créé le</th><td><?=h($v['created_at'] ?? '-')?></td></tr>
    </table>
  </div>
</div>

<?php if (!empty($v['notes'])): ?>
<div class="mt-3">
  <h6 class="text-muted mb-2">Notes</h6>
  <div class="alert alert-info mb-0">
    <?=nl2br(h($v['notes']))?>
  </div>
</div>
<?php endif; ?>

<?php if (!empty($v['fees_notes'])): ?>
<div class="mt-3">
  <h6 class="text-muted mb-2">Notes sur les frais</h6>
  <div class="alert alert-warning mb-0">
    <?=nl2br(h($v['fees_notes']))?>
  </div>
</div>
<?php endif; ?>

<div class="d-flex justify-content-end gap-2 mt-4">
  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
  <a href="<?=h(BASE_URL . 'vehicles/edit.php?id=' . intval($v['id']))?>" class="btn btn-primary">✏️ Modifier</a>
  <a href="<?=h(BASE_URL . 'interventions/by_vehicle.php?id=' . intval($v['id']))?>" class="btn btn-info">📋 Voir interventions</a>
</div>
