<?php
// public/search.php - Recherche globale dans tout le site
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

$q = trim($_GET['q'] ?? '');
$results = [
    'clients' => [],
    'vehicles' => [],
    'interventions' => [],
    'parts' => [],
    'employees' => [],
    'expenses' => []
];

if ($q !== '') {
    $like = '%' . $q . '%';
    
    // Recherche dans clients
    $stmt = $pdo->prepare('SELECT id, name, phone, email FROM clients WHERE name LIKE ? OR phone LIKE ? OR email LIKE ? LIMIT 10');
    $stmt->execute([$like, $like, $like]);
    $results['clients'] = $stmt->fetchAll();
    
    // Recherche dans véhicules
    $stmt = $pdo->prepare('SELECT v.id, v.plate, v.make, v.model, v.vin, c.name AS client_name FROM vehicles v LEFT JOIN clients c ON v.client_id = c.id WHERE v.plate LIKE ? OR v.make LIKE ? OR v.model LIKE ? OR v.vin LIKE ? LIMIT 10');
    $stmt->execute([$like, $like, $like, $like]);
    $results['vehicles'] = $stmt->fetchAll();
    
    // Recherche dans interventions
    $stmt = $pdo->prepare('SELECT i.id, i.description, i.start_date, v.plate AS vehicle_plate, c.name AS client_name FROM interventions i LEFT JOIN vehicles v ON i.vehicle_id = v.id LEFT JOIN clients c ON v.client_id = c.id WHERE i.description LIKE ? OR v.plate LIKE ? OR i.vehicle_plate LIKE ? LIMIT 10');
    $stmt->execute([$like, $like, $like]);
    $results['interventions'] = $stmt->fetchAll();
    
    // Recherche dans pièces
    $stmt = $pdo->prepare('SELECT id, name, sku, code_oem, stock FROM parts WHERE name LIKE ? OR sku LIKE ? OR code_oem LIKE ? LIMIT 10');
    $stmt->execute([$like, $like, $like]);
    $results['parts'] = $stmt->fetchAll();
    
    // Recherche dans employés
    $stmt = $pdo->prepare('SELECT id, name, role FROM employees WHERE name LIKE ? OR role LIKE ? LIMIT 10');
    $stmt->execute([$like, $like]);
    $results['employees'] = $stmt->fetchAll();
    
    // Recherche dans dépenses
    $stmt = $pdo->prepare('SELECT e.id, e.note, e.category, e.amount, e.expense_date, c.name AS category_name FROM expenses e LEFT JOIN expenses_categories c ON e.category_id = c.id WHERE e.note LIKE ? OR e.category LIKE ? LIMIT 10');
    $stmt->execute([$like, $like]);
    $results['expenses'] = $stmt->fetchAll();
}

$total_results = array_sum(array_map('count', $results));

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container mt-4">
  <h1 class="h3 mb-4"><i class="bi bi-search"></i> Recherche globale</h1>
  
  <form method="get" class="mb-4" id="searchForm">
    <div class="input-group input-group-lg">
      <span class="input-group-text"><i class="bi bi-search"></i></span>
      <input name="q" type="search" class="form-control" id="searchInput" placeholder="Rechercher dans tout le site..." value="<?=h($q)?>" autocomplete="off" autofocus>
      <?php if ($q !== ''): ?>
        <a class="btn btn-outline-secondary" href="<?=h(BASE_URL . 'search.php')?>"><i class="bi bi-x-circle"></i> Effacer</a>
      <?php endif; ?>
    </div>
  </form>
  <script>
  let searchTimeout;
  const searchInput = document.getElementById('searchInput');
  const searchForm = document.getElementById('searchForm');
  if (searchInput) {
    searchInput.addEventListener('input', function() {
      clearTimeout(searchTimeout);
      searchTimeout = setTimeout(() => {
        if (searchInput.value.trim().length >= 2 || searchInput.value.trim().length === 0) {
          searchForm.submit();
        }
      }, 600);
    });
  }
  </script>

  <?php if ($q === ''): ?>
    <div class="alert alert-info">
      <i class="bi bi-info-circle"></i> Entrez un terme de recherche pour trouver des clients, véhicules, interventions, pièces, employés ou dépenses.
    </div>
  <?php elseif ($total_results === 0): ?>
    <div class="alert alert-warning">
      <i class="bi bi-exclamation-triangle"></i> Aucun résultat trouvé pour "<?=h($q)?>"
    </div>
  <?php else: ?>
    <p class="text-muted mb-4"><?=$total_results?> résultat(s) trouvé(s) pour "<?=h($q)?>"</p>

    <?php if (!empty($results['clients'])): ?>
      <div class="card mb-3">
        <div class="card-header bg-primary text-white">
          <i class="bi bi-person"></i> Clients (<?=count($results['clients'])?>)
        </div>
        <div class="list-group list-group-flush">
          <?php foreach ($results['clients'] as $c): ?>
            <a href="<?=h(BASE_URL . 'clients/list.php?q=' . urlencode($c['name']))?>" class="list-group-item list-group-item-action">
              <div class="d-flex w-100 justify-content-between">
                <h6 class="mb-1"><?=h($c['name'])?></h6>
                <small><i class="bi bi-arrow-right"></i></small>
              </div>
              <small class="text-muted">
                <?php if ($c['phone']): ?><i class="bi bi-telephone"></i> <?=h($c['phone'])?>&nbsp;&nbsp;<?php endif; ?>
                <?php if ($c['email']): ?><i class="bi bi-envelope"></i> <?=h($c['email'])?><?php endif; ?>
              </small>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($results['vehicles'])): ?>
      <div class="card mb-3">
        <div class="card-header bg-success text-white">
          <i class="bi bi-car-front"></i> Véhicules (<?=count($results['vehicles'])?>)
        </div>
        <div class="list-group list-group-flush">
          <?php foreach ($results['vehicles'] as $v): ?>
            <a href="<?=h(BASE_URL . 'vehicles/list.php?q=' . urlencode($v['plate']))?>" class="list-group-item list-group-item-action">
              <div class="d-flex w-100 justify-content-between">
                <h6 class="mb-1"><?=h($v['plate'])?> - <?=h($v['make'] . ' ' . $v['model'])?></h6>
                <small><i class="bi bi-arrow-right"></i></small>
              </div>
              <small class="text-muted">
                <?php if ($v['client_name']): ?><i class="bi bi-person"></i> <?=h($v['client_name'])?>&nbsp;&nbsp;<?php endif; ?>
                <?php if ($v['vin']): ?>VIN: <?=h($v['vin'])?><?php endif; ?>
              </small>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($results['interventions'])): ?>
      <div class="card mb-3">
        <div class="card-header bg-warning text-dark">
          <i class="bi bi-wrench"></i> Interventions (<?=count($results['interventions'])?>)
        </div>
        <div class="list-group list-group-flush">
          <?php foreach ($results['interventions'] as $i): ?>
            <a href="<?=h(BASE_URL . 'interventions/list.php?q=' . urlencode($i['description']))?>" class="list-group-item list-group-item-action">
              <div class="d-flex w-100 justify-content-between">
                <h6 class="mb-1"><?=h($i['description'])?></h6>
                <small><i class="bi bi-arrow-right"></i></small>
              </div>
              <small class="text-muted">
                <?php if ($i['vehicle_plate']): ?><i class="bi bi-car-front"></i> <?=h($i['vehicle_plate'])?>&nbsp;&nbsp;<?php endif; ?>
                <?php if ($i['start_date']): ?><i class="bi bi-calendar"></i> <?=h($i['start_date'])?>&nbsp;&nbsp;<?php endif; ?>
                <?php if ($i['client_name']): ?><i class="bi bi-person"></i> <?=h($i['client_name'])?><?php endif; ?>
              </small>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($results['parts'])): ?>
      <div class="card mb-3">
        <div class="card-header bg-info text-white">
          <i class="bi bi-gear"></i> Pièces (<?=count($results['parts'])?>)
        </div>
        <div class="list-group list-group-flush">
          <?php foreach ($results['parts'] as $p): ?>
            <a href="<?=h(BASE_URL . 'parts/list.php?q=' . urlencode($p['name']))?>" class="list-group-item list-group-item-action">
              <div class="d-flex w-100 justify-content-between">
                <h6 class="mb-1"><?=h($p['name'])?></h6>
                <small><i class="bi bi-arrow-right"></i></small>
              </div>
              <small class="text-muted">
                <?php if (!empty($p['sku'])): ?>SKU: <?=h($p['sku'])?>&nbsp;&nbsp;<?php endif; ?>
                <?php if (!empty($p['code_oem'])): ?>OEM: <?=h($p['code_oem'])?>&nbsp;&nbsp;<?php endif; ?>
                <?php if (isset($p['stock'])): ?><i class="bi bi-box"></i> Stock: <?=h($p['stock'])?><?php endif; ?>
              </small>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($results['employees'])): ?>
      <div class="card mb-3">
        <div class="card-header bg-secondary text-white">
          <i class="bi bi-person-badge"></i> Employés (<?=count($results['employees'])?>)
        </div>
        <div class="list-group list-group-flush">
          <?php foreach ($results['employees'] as $e): ?>
            <a href="<?=h(BASE_URL . 'employees/list.php?q=' . urlencode($e['name']))?>" class="list-group-item list-group-item-action">
              <div class="d-flex w-100 justify-content-between">
                <h6 class="mb-1"><?=h($e['name'])?></h6>
                <small><i class="bi bi-arrow-right"></i></small>
              </div>
              <small class="text-muted">
                <?php if (!empty($e['role'])): ?><i class="bi bi-briefcase"></i> <?=h($e['role'])?><?php endif; ?>
              </small>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($results['expenses'])): ?>
      <div class="card mb-3">
        <div class="card-header bg-danger text-white">
          <i class="bi bi-receipt"></i> Dépenses (<?=count($results['expenses'])?>)
        </div>
        <div class="list-group list-group-flush">
          <?php foreach ($results['expenses'] as $ex): ?>
            <a href="<?=h(BASE_URL . 'expenses/list.php?q=' . urlencode($ex['note'] ?? $ex['category'] ?? ''))?>" class="list-group-item list-group-item-action">
              <div class="d-flex w-100 justify-content-between">
                <h6 class="mb-1"><?=h($ex['note'] ?: ($ex['category'] ?: 'Dépense'))?></h6>
                <small><i class="bi bi-arrow-right"></i></small>
              </div>
              <small class="text-muted">
                <i class="bi bi-cash"></i> <?=number_format($ex['amount'], 2, ',', ' ')?> DA&nbsp;&nbsp;
                <?php if ($ex['expense_date']): ?><i class="bi bi-calendar"></i> <?=h($ex['expense_date'])?>&nbsp;&nbsp;<?php endif; ?>
                <?php if ($ex['category_name']): ?><i class="bi bi-tag"></i> <?=h($ex['category_name'])?><?php endif; ?>
              </small>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
