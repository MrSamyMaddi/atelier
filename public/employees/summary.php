<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

// totals per employee
$stmt = $pdo->query('SELECT e.id, e.name, e.role, e.default_percent, IFNULL(SUM((ia.percent/100.0) * i.total),0) AS owed FROM employees e LEFT JOIN intervention_assignments ia ON e.id = ia.employee_id LEFT JOIN interventions i ON ia.intervention_id = i.id GROUP BY e.id ORDER BY e.name');
$employees = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="m-0">Résumé employés</h2>
  <div><a class="btn btn-sm btn-outline-secondary" href="<?=h(BASE_URL . 'employees/list.php')?>">Gérer employés</a></div>
</div>

<table class="table table-sm">
  <thead><tr><th>#</th><th>Nom</th><th>Rôle</th><th class="text-end">Owed (DA)</th><th></th></tr></thead>
  <tbody>
    <?php if (empty($employees)): ?>
      <tr><td colspan="5" class="text-center text-muted">Aucun employé.</td></tr>
    <?php else: foreach ($employees as $e): ?>
      <tr>
        <td><?=intval($e['id'])?></td>
        <td><?=h($e['name'])?></td>
        <td><?=h($e['role'])?></td>
        <td class="text-end"><?=h(number_format((float)$e['owed'],2,',',' '))?> DA</td>
        <td><a class="btn btn-sm btn-outline-primary" href="<?=h(BASE_URL . 'employees/detail.php?id=' . intval($e['id']))?>">Détails</a></td>
      </tr>
    <?php endforeach; endif; ?>
  </tbody>
</table>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
