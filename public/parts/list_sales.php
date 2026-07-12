<?php
// public/parts/list_sales.php
// Liste des ventes directes de pièces

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/date_filter.php';
require_login();

// Récupérer les filtres de dates
list($start_date, $end_date) = getDateRangeFromRequest();

// Vérifier si la table existe
$table_exists = false;
try {
    $check = $pdo->query("SHOW TABLES LIKE 'parts_sold'");
    $table_exists = $check->rowCount() > 0;
} catch (Exception $e) {
    $table_exists = false;
}

$sales = [];
$total_revenue = 0;
$total_benefit = 0;
$total_quantity = 0;

if ($table_exists) {
    $sql = "SELECT * FROM parts_sold WHERE 1=1";
    $params = [];
    
    if ($start_date !== '') {
        $sql .= " AND DATE(sold_at) >= ?";
        $params[] = $start_date;
    }
    if ($end_date !== '') {
        $sql .= " AND DATE(sold_at) <= ?";
        $params[] = $end_date;
    }
    
    $sql .= " ORDER BY sold_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $sales = $stmt->fetchAll();
    
    // Calculer les totaux
    foreach ($sales as $sale) {
        $total_revenue += floatval($sale['total_price']);
        $total_benefit += floatval($sale['benefit']);
        $total_quantity += intval($sale['quantity']);
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid mt-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-cart-check"></i> Historique des ventes directes</h2>
    <div>
      <a href="sell_direct.php" class="btn btn-success">
        <i class="bi bi-cart-plus"></i> Nouvelle vente
      </a>
      <a href="list.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Retour aux pièces
      </a>
    </div>
  </div>

  <!-- Filtres de dates -->
  <?php renderDateFilterForm($start_date, $end_date); ?>

  <!-- Statistiques -->
  <div class="row mb-4">
    <div class="col-md-3">
      <div class="card bg-info text-white">
        <div class="card-body">
          <h6 class="card-title">Nombre de ventes</h6>
          <h3 class="mb-0"><?= count($sales) ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card bg-primary text-white">
        <div class="card-body">
          <h6 class="card-title">Quantité vendue</h6>
          <h3 class="mb-0"><?= number_format($total_quantity, 0, ',', ' ') ?></h3>
          <small>pièces</small>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card bg-success text-white">
        <div class="card-body">
          <h6 class="card-title">Chiffre d'affaires</h6>
          <h3 class="mb-0"><?= number_format($total_revenue, 2, ',', ' ') ?> DA</h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card bg-warning text-dark">
        <div class="card-body">
          <h6 class="card-title">Bénéfice total</h6>
          <h3 class="mb-0"><?= number_format($total_benefit, 2, ',', ' ') ?> DA</h3>
        </div>
      </div>
    </div>
  </div>

  <!-- Tableau des ventes -->
  <div class="card">
    <div class="card-header bg-primary text-white">
      <i class="bi bi-list-ul"></i> <strong>Liste des ventes</strong>
    </div>
    <div class="card-body">
      <?php if (!$table_exists): ?>
        <div class="alert alert-info">
          <i class="bi bi-info-circle"></i> Aucune vente enregistrée. 
          <a href="sell_direct.php" class="alert-link">Créer votre première vente</a>
        </div>
      <?php elseif (empty($sales)): ?>
        <div class="alert alert-warning">
          <i class="bi bi-exclamation-triangle"></i> Aucune vente trouvée pour cette période.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-striped table-hover">
            <thead class="table-dark">
              <tr>
                <th>#</th>
                <th>Date</th>
                <th>Pièce</th>
                <th>Client</th>
                <th class="text-end">Qté</th>
                <th class="text-end">Prix unitaire</th>
                <th class="text-end">Total</th>
                <th class="text-end">Bénéfice</th>
                <th>Notes</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($sales as $sale): ?>
                <tr>
                  <td><?= $sale['id'] ?></td>
                  <td><?= date('d/m/Y H:i', strtotime($sale['sold_at'])) ?></td>
                  <td>
                    <strong><?= htmlspecialchars($sale['part_name']) ?></strong>
                    <?php if ($sale['part_id']): ?>
                      <br><small class="text-muted">Ref: #<?= $sale['part_id'] ?></small>
                    <?php endif; ?>
                  </td>
                  <td><?= htmlspecialchars($sale['client_name'] ?: '-') ?></td>
                  <td class="text-end"><?= $sale['quantity'] ?></td>
                  <td class="text-end"><?= number_format($sale['unit_sale_price'], 2, ',', ' ') ?> DA</td>
                  <td class="text-end"><strong><?= number_format($sale['total_price'], 2, ',', ' ') ?> DA</strong></td>
                  <td class="text-end">
                    <span class="badge bg-success"><?= number_format($sale['benefit'], 2, ',', ' ') ?> DA</span>
                  </td>
                  <td>
                    <?php if ($sale['notes']): ?>
                      <button class="btn btn-sm btn-outline-info" 
                              onclick="alert('<?= htmlspecialchars(addslashes($sale['notes'])) ?>')">
                        <i class="bi bi-info-circle"></i>
                      </button>
                    <?php else: ?>
                      -
                    <?php endif; ?>
                  </td>
                  <td>
                    <button class="btn btn-sm btn-danger" onclick="deleteSale(<?= $sale['id'] ?>)">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot class="table-light">
              <tr>
                <th colspan="4" class="text-end">TOTAL:</th>
                <th class="text-end"><?= number_format($total_quantity, 0, ',', ' ') ?></th>
                <th></th>
                <th class="text-end"><?= number_format($total_revenue, 2, ',', ' ') ?> DA</th>
                <th class="text-end"><?= number_format($total_benefit, 2, ',', ' ') ?> DA</th>
                <th colspan="2"></th>
              </tr>
            </tfoot>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
function deleteSale(id) {
  if (!confirm('Voulez-vous vraiment supprimer cette vente ?')) {
    return;
  }
  
  // Note: Vous devrez créer un fichier ajax_delete_sale.php pour gérer la suppression
  fetch('ajax_delete_sale.php?id=' + id, {
    method: 'POST'
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      alert('Vente supprimée avec succès');
      location.reload();
    } else {
      alert('Erreur: ' + (data.message || 'Impossible de supprimer'));
    }
  })
  .catch(error => {
    alert('Erreur de connexion: ' + error);
  });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
