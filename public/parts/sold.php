<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/date_filter.php';
require_login();

// Récupérer les filtres de dates
list($start_date, $end_date) = getDateRangeFromRequest();

// Construire la requête pour les pièces vendues
$sql = "SELECT 
    ip.id,
    ip.name as part_name,
    ip.unit_price,
    ip.quantity,
    ip.total,
    ip.created_at as sold_at,
    i.id as intervention_id,
    i.start_date,
    p.name as part_name_from_stock,
    p.code_oem,
    p.stock as current_stock
FROM intervention_parts ip
LEFT JOIN interventions i ON ip.intervention_id = i.id
LEFT JOIN parts p ON ip.part_id = p.id";

$params = [];
$where = [];

if ($start_date !== '') {
    $where[] = "i.start_date >= ?";
    $params[] = $start_date . ' 00:00:00';
}
if ($end_date !== '') {
    $where[] = "i.start_date <= ?";
    $params[] = $end_date . ' 23:59:59';
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY i.start_date DESC, ip.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sold_parts = $stmt->fetchAll();

// Calculer les totaux
$total_quantity_sold = 0;
$total_value_sold = 0;
foreach ($sold_parts as $sp) {
    $total_quantity_sold += intval($sp['quantity']);
    $total_value_sold += floatval($sp['total']);
}

// Récupérer le total des pièces en stock
$sql_stock = "SELECT 
    SUM(stock) as total_stock,
    SUM(stock * COALESCE(sale_price, price, 0)) as total_stock_value
FROM parts";
$stmt_stock = $pdo->query($sql_stock);
$stock_data = $stmt_stock->fetch();
$total_stock = intval($stock_data['total_stock'] ?? 0);
$total_stock_value = floatval($stock_data['total_stock_value'] ?? 0);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="m-0"><i class="bi bi-cart-check"></i> Pièces Vendues</h2>
  <div>
    <a href="list.php" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-arrow-left"></i> Retour aux pièces
    </a>
  </div>
</div>

<!-- Filtres de dates -->
<?php renderDateFilterForm($start_date, $end_date); ?>

<!-- Cartes de statistiques -->
<div class="row mb-4">
  <div class="col-md-3">
    <div class="card bg-primary text-white">
      <div class="card-body">
        <h6 class="card-title">Stock Total</h6>
        <h3 class="mb-0"><?= number_format($total_stock, 0, ',', ' ') ?></h3>
        <small>pièces en stock</small>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card bg-success text-white">
      <div class="card-body">
        <h6 class="card-title">Valeur Stock</h6>
        <h3 class="mb-0"><?= number_format($total_stock_value, 2, ',', ' ') ?> DA</h3>
        <small>valeur totale du stock</small>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card bg-info text-white">
      <div class="card-body">
        <h6 class="card-title">Quantité Vendue</h6>
        <h3 class="mb-0"><?= number_format($total_quantity_sold, 0, ',', ' ') ?></h3>
        <small>pièces vendues<?= $start_date || $end_date ? ' (période)' : '' ?></small>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card bg-warning text-white">
      <div class="card-body">
        <h6 class="card-title">Valeur Vendue</h6>
        <h3 class="mb-0"><?= number_format($total_value_sold, 2, ',', ' ') ?> DA</h3>
        <small>chiffre d'affaires<?= $start_date || $end_date ? ' (période)' : '' ?></small>
      </div>
    </div>
  </div>
</div>

<?php if ($start_date || $end_date): ?>
<div class="alert alert-info">
  <i class="bi bi-calendar-range"></i>
  Période sélectionnée: 
  <?= $start_date ? date('d/m/Y', strtotime($start_date)) : '...' ?> 
  au 
  <?= $end_date ? date('d/m/Y', strtotime($end_date)) : '...' ?>
</div>
<?php endif; ?>

<!-- Tableau des pièces vendues -->
<div class="card">
  <div class="card-header">
    <h5 class="mb-0">Liste des pièces vendues (<?= count($sold_parts) ?>)</h5>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-striped table-hover mb-0">
        <thead class="table-light">
          <tr>
            <th>#</th>
            <th>Date vente</th>
            <th>Intervention</th>
            <th>Nom de la pièce</th>
            <th>Code OEM</th>
            <th class="text-end">Prix unitaire</th>
            <th class="text-center">Quantité</th>
            <th class="text-end">Total</th>
            <th class="text-center">Stock actuel</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($sold_parts)): ?>
            <tr>
              <td colspan="10" class="text-center text-muted py-4">
                <i class="bi bi-inbox" style="font-size: 2rem;"></i>
                <p class="mb-0 mt-2">Aucune pièce vendue<?= $start_date || $end_date ? ' pour cette période' : '' ?>.</p>
              </td>
            </tr>
          <?php else: 
            foreach($sold_parts as $index => $sp): 
              $part_display_name = !empty($sp['part_name_from_stock']) ? $sp['part_name_from_stock'] : $sp['part_name'];
              $sale_date = $sp['start_date'] ?? $sp['sold_at'];
          ?>
            <tr>
              <td><?= $index + 1 ?></td>
              <td>
                <?php if ($sale_date): ?>
                  <?= date('d/m/Y', strtotime($sale_date)) ?>
                  <small class="text-muted d-block"><?= date('H:i', strtotime($sale_date)) ?></small>
                <?php else: ?>
                  <span class="text-muted">-</span>
                <?php endif; ?>
              </td>
              <td>
                <a href="<?= BASE_URL ?>interventions/edit.php?id=<?= intval($sp['intervention_id']) ?>" class="text-decoration-none">
                  #<?= intval($sp['intervention_id']) ?>
                </a>
              </td>
              <td>
                <strong><?= h($part_display_name) ?></strong>
                <?php if (!empty($sp['part_name_from_stock']) && $sp['part_name'] !== $sp['part_name_from_stock']): ?>
                  <small class="text-muted d-block">(<?= h($sp['part_name']) ?>)</small>
                <?php endif; ?>
              </td>
              <td>
                <?php if (!empty($sp['code_oem'])): ?>
                  <span class="badge bg-secondary"><?= h($sp['code_oem']) ?></span>
                <?php else: ?>
                  <span class="text-muted">-</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <?= number_format(floatval($sp['unit_price']), 2, ',', ' ') ?> DA
              </td>
              <td class="text-center">
                <span class="badge bg-primary"><?= intval($sp['quantity']) ?></span>
              </td>
              <td class="text-end">
                <strong><?= number_format(floatval($sp['total']), 2, ',', ' ') ?> DA</strong>
              </td>
              <td class="text-center">
                <?php if (isset($sp['current_stock'])): ?>
                  <?php 
                    $stock_val = intval($sp['current_stock']);
                    $stock_class = $stock_val > 10 ? 'success' : ($stock_val > 0 ? 'warning' : 'danger');
                  ?>
                  <span class="badge bg-<?= $stock_class ?>"><?= $stock_val ?></span>
                <?php else: ?>
                  <span class="text-muted">N/A</span>
                <?php endif; ?>
              </td>
              <td>
                <button class="btn btn-sm btn-info" onclick="viewIntervention(<?= intval($sp['intervention_id']) ?>)" title="Voir intervention">
                  <i class="bi bi-eye"></i>
                </button>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
        <?php if (!empty($sold_parts)): ?>
        <tfoot class="table-light">
          <tr>
            <th colspan="6" class="text-end">Total:</th>
            <th class="text-center"><?= number_format($total_quantity_sold, 0, ',', ' ') ?></th>
            <th class="text-end"><strong><?= number_format($total_value_sold, 2, ',', ' ') ?> DA</strong></th>
            <th colspan="2"></th>
          </tr>
        </tfoot>
        <?php endif; ?>
      </table>
    </div>
  </div>
</div>

<script>
function viewIntervention(id) {
  ModalUtils.loadModal('<?=BASE_URL?>interventions/ajax_view.php?id=' + id, 'Détails intervention', { size: 'xl' });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
