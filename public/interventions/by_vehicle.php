<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$vehicle_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($vehicle_id <= 0) { echo "Véhicule introuvable."; exit; }

$vstmt = $pdo->prepare('SELECT * FROM vehicles WHERE id = ? LIMIT 1');
$vstmt->execute([$vehicle_id]);
$vehicle = $vstmt->fetch();
if (!$vehicle) { echo "Véhicule introuvable."; exit; }

$stmt = $pdo->prepare('
  SELECT i.*, c.name AS category_name, u.username AS user_name
  FROM interventions i
  LEFT JOIN intervention_categories c ON i.category_id = c.id
  LEFT JOIN users u ON i.user_id = u.id
  WHERE i.vehicle_id = ?
  ORDER BY i.start_date DESC, i.created_at DESC
');
$stmt->execute([$vehicle_id]);
$interventions = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?=BASE_URL?>css/status-badges.css">
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="m-0">Interventions - <?=h(trim(($vehicle['make'] ?? '') . ' ' . ($vehicle['model'] ?? '') . ' ' . ($vehicle['year'] ?? '')))?></h2>
  <div><a href="<?=h(BASE_URL . 'interventions/create.php')?>" class="btn btn-sm btn-primary">Ajouter intervention</a></div>
</div>

<table class="table table-striped">
  <thead><tr><th>#</th><th>Catégorie</th><th>Technicien</th><th>Statut</th><th>Début</th><th>Fin</th><th>Total</th><th></th></tr></thead>
  <tbody>
    <?php if (empty($interventions)): ?>
      <tr><td colspan="8" class="text-center text-muted">Aucune intervention pour ce véhicule.</td></tr>
    <?php else: foreach($interventions as $i): ?>
      <tr>
        <td><?=intval($i['id'])?></td>
        <td><?= $i['category_name'] ? h($i['category_name']) : '<span class="text-muted">Non catégorisé</span>' ?></td>
        <td><?=h($i['user_name'] ?? '')?></td>
        <td><?=render_status_badge($i['status'], true, $i['id'])?></td>
        <td><?=h($i['start_date'])?></td>
        <td><?=h($i['end_date'])?></td>
        <td class="text-end"><?=h(number_format((float)($i['total'] ?? 0), 2, ',', ' '))?> DA</td>
        <td>
          <a class="btn btn-sm btn-info" href="<?=h(BASE_URL . 'interventions/detail.php?id=' . intval($i['id']))?>" title="Voir détails">👁️</a>
          <a class="btn btn-sm btn-secondary" href="<?=h(BASE_URL . 'interventions/edit.php?id=' . intval($i['id']))?>" title="Éditer">✏️</a>
          <button class="btn btn-sm btn-danger" onclick="deleteIntervention(<?=intval($i['id'])?>)" title="Supprimer">🗑️</button>
        </td>
      </tr>
    <?php endforeach; endif; ?>
  </tbody>
</table>

<script>
function deleteIntervention(id) {
  ModalUtils.confirm(
    'Êtes-vous sûr de vouloir supprimer cette intervention ?',
    () => {
      fetch('<?=BASE_URL?>interventions/ajax_delete.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'id=' + id
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          ModalUtils.showToast(data.message, 'success');
          setTimeout(() => location.reload(), 500);
        } else {
          ModalUtils.showToast(data.message, 'danger');
        }
      })
      .catch(error => {
        ModalUtils.showToast('Erreur: ' + error.message, 'danger');
      });
    },
    { title: 'Confirmer la suppression', confirmText: 'Supprimer', confirmClass: 'btn-danger' }
  );
}

function updateStatus(id, status, element) {
  fetch('<?=BASE_URL?>interventions/ajax_update_status.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
      'X-Requested-With': 'XMLHttpRequest'
    },
    body: 'id=' + id + '&status=' + encodeURIComponent(status)
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      ModalUtils.showToast(data.message, 'success');
      setTimeout(() => location.reload(), 500);
    } else {
      ModalUtils.showToast(data.message, 'danger');
    }
  })
  .catch(error => {
    ModalUtils.showToast('Erreur: ' + error.message, 'danger');
  });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>