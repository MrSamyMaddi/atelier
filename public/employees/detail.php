<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { redirectTo('employees/list.php'); }

$stmt = $pdo->prepare('SELECT * FROM employees WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$employee = $stmt->fetch();
if (!$employee) { redirectTo('employees/list.php'); }

// Fetch assignments with intervention info
$sql = 'SELECT ia.*, i.id AS intervention_id, i.start_date, i.status, i.total AS intervention_total,
               COALESCE(cl.name, i.vehicle_client_name) AS client_name,
               COALESCE(v.plate, i.vehicle_plate) AS vehicle_label
        FROM intervention_assignments ia
        JOIN interventions i ON ia.intervention_id = i.id
        LEFT JOIN vehicles v ON i.vehicle_id = v.id
        LEFT JOIN clients cl ON v.client_id = cl.id
        WHERE ia.employee_id = ?
        ORDER BY i.start_date DESC, i.id DESC';
$aStmt = $pdo->prepare($sql);
$aStmt->execute([$id]);
$rows = $aStmt->fetchAll();

$total_owed = 0.0;
foreach ($rows as $r) {
    $pct = (float)$r['percent'];
    $total = (float)($r['intervention_total'] ?? 0.0);
    $owed = ($pct/100.0) * $total;
    $total_owed += $owed;
}

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="m-0">Détails : <?=h($employee['name'])?></h2>
  <div>
    <a class="btn btn-sm btn-primary" href="<?=h(BASE_URL . 'employees/export.php?id=' . intval($employee['id']))?>">Exporter CSV</a>
    <a class="btn btn-sm btn-outline-secondary ms-2" href="<?=h(BASE_URL . 'employees/summary.php')?>">Retour</a>
  </div>
</div>

<div class="mb-3">
  <strong>Rôle :</strong> <?=h($employee['role'])?><br>
  <strong>Pourcentage par défaut :</strong> <?=h(number_format((float)$employee['default_percent'],2,',',' '))?> %<br>
  <strong>Total dû :</strong> <?=h(number_format($total_owed,2,',',' '))?> DA
</div>

<div class="card mb-3">
  <div class="card-body">
    <h6 class="card-subtitle mb-2 text-muted">Interventions assignées</h6>
    <?php if (empty($rows)): ?>
      <div class="text-muted">Aucune intervention assignée.</div>
    <?php else: ?>
      <table class="table table-sm">
        <thead><tr><th>#</th><th>Date</th><th>Client</th><th>Véhicule</th><th>Total intervention</th><th class="text-end">%</th><th class="text-end">Montant dû</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r):
            $pct = (float)$r['percent'];
            $total = (float)($r['intervention_total'] ?? 0.0);
            $owed = ($pct/100.0) * $total;
        ?>
          <tr>
            <td><?=intval($r['intervention_id'])?></td>
            <td><?=h($r['start_date'])?></td>
            <td><?=h($r['client_name'] ?? '')?></td>
            <td><?=h($r['vehicle_label'] ?? '')?></td>
            <td class="text-end"><?=h(number_format($total,2,',',' '))?> DA</td>
            <td class="text-end"><?=h(number_format($pct,2,',',' '))?> %</td>
            <td class="text-end"><?=h(number_format($owed,2,',',' '))?> DA</td>
            <td><a class="btn btn-sm btn-outline-secondary" href="<?=h(BASE_URL . 'interventions/edit.php?id=' . intval($r['intervention_id']))?>">Voir</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
