<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$q = trim($_GET['q'] ?? '');

function findAnyColumn($pdo, $table, $candidates) {
  foreach ($candidates as $c) {
    $st = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $st->execute([DB_NAME, $table, $c]);
    if ($st->fetchColumn() > 0) return $c;
  }
  return null;
}

// build list of columns to search (prefer canonical names)
$searchCols = [];
$searchCols[] = 'name';
$col_code_oem = findAnyColumn($pdo,'parts',['code_oem','oem_code']); if ($col_code_oem) $searchCols[] = $col_code_oem;
$col_provenance = findAnyColumn($pdo,'parts',['provenance','origin','source']); if ($col_provenance) $searchCols[] = $col_provenance;
$col_stockage = findAnyColumn($pdo,'parts',['stockage','location','storage']); if ($col_stockage) $searchCols[] = $col_stockage;
$col_purchase = findAnyColumn($pdo,'parts',['purchase_price','prix_achat','cost_price']); if ($col_purchase) $searchCols[] = $col_purchase;
$col_sale = findAnyColumn($pdo,'parts',['sale_price','prix_de_vente','price']); if ($col_sale) $searchCols[] = $col_sale;
// also consider plain price/stock/created_at if present
$col_price = findAnyColumn($pdo,'parts',['price']); if ($col_price && !in_array($col_price,$searchCols)) $searchCols[] = $col_price;
$col_stock = findAnyColumn($pdo,'parts',['stock','quantity','qty']); if ($col_stock && !in_array($col_stock,$searchCols)) $searchCols[] = $col_stock;
$col_created = findAnyColumn($pdo,'parts',['created_at','created','created_on']); if ($col_created) $searchCols[] = $col_created;

if ($q !== '') {
  $like = '%' . $q . '%';
  if (!empty($searchCols)) {
    // build CONCAT_WS over available columns, casting numbers to CHAR to ensure text match
    $parts = array_map(function($c){ return "IFNULL(CAST(`$c` AS CHAR), '')"; }, $searchCols);
    $concat = 'CONCAT_WS(" ", ' . implode(', ', $parts) . ')';
    $sql = "SELECT * FROM parts WHERE $concat LIKE ? ORDER BY name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$like]);
  } else {
    $stmt = $pdo->prepare('SELECT * FROM parts WHERE name LIKE ? ORDER BY name');
    $stmt->execute([$like]);
  }
} else {
  $stmt = $pdo->query('SELECT * FROM parts ORDER BY name');
}
$parts = $stmt->fetchAll();

// Calculer les statistiques du stock
$sql_stats = "SELECT 
    COUNT(*) as total_parts,
    SUM(stock) as total_stock,
    SUM(stock * COALESCE(sale_price, price, 0)) as total_stock_value
FROM parts";
$stmt_stats = $pdo->query($sql_stats);
$stats = $stmt_stats->fetch();
$total_parts = intval($stats['total_parts'] ?? 0);
$total_stock = intval($stats['total_stock'] ?? 0);
$total_stock_value = floatval($stats['total_stock_value'] ?? 0);

// Calculer le nombre de pièces vendues (toutes périodes)
$sql_sold = "SELECT COUNT(*) as count_sold, SUM(quantity) as qty_sold FROM intervention_parts";
$stmt_sold = $pdo->query($sql_sold);
$sold = $stmt_sold->fetch();
$count_sold = intval($sold['count_sold'] ?? 0);
$qty_sold = intval($sold['qty_sold'] ?? 0);

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="m-0"><i class="bi bi-gear"></i> Gestion des Pièces</h2>
  <div>
    <a href="sell_direct.php" class="btn btn-sm btn-success me-2">
      <i class="bi bi-cart-plus"></i> Vendre directement
    </a>
    <a href="list_sales.php" class="btn btn-sm btn-info me-2">
      <i class="bi bi-list-ul"></i> Historique ventes
    </a>
    <a href="sold.php" class="btn btn-sm btn-warning me-2">
      <i class="bi bi-cart-check"></i> Vendues (<?= $qty_sold ?>)
    </a>
    <button type="button" class="btn btn-sm btn-primary" onclick="openCreateModal()">
      <i class="bi bi-plus-circle"></i> Ajouter pièce
    </button>
  </div>
</div>

<!-- Onglets -->
<ul class="nav nav-tabs mb-3" role="tablist">
  <li class="nav-item" role="presentation">
    <button class="nav-link active" id="stock-tab" data-bs-toggle="tab" data-bs-target="#stock" type="button" role="tab">
      <i class="bi bi-box-seam"></i> Stock (<?= count($parts) ?>)
    </button>
  </li>
  <li class="nav-item" role="presentation">
    <a href="sold.php" class="nav-link">
      <i class="bi bi-cart-check"></i> Vendues (<?= $count_sold ?>)
    </a>
  </li>
</ul>

<!-- Cartes de statistiques -->
<div class="row mb-4">
  <div class="col-md-4">
    <div class="card bg-primary text-white">
      <div class="card-body">
        <h6 class="card-title">Types de pièces</h6>
        <h3 class="mb-0"><?= number_format($total_parts, 0, ',', ' ') ?></h3>
        <small>références différentes</small>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card bg-success text-white">
      <div class="card-body">
        <h6 class="card-title">Stock Total</h6>
        <h3 class="mb-0"><?= number_format($total_stock, 0, ',', ' ') ?></h3>
        <small>pièces en stock</small>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card bg-info text-white">
      <div class="card-body">
        <h6 class="card-title">Valeur du Stock</h6>
        <h3 class="mb-0"><?= number_format($total_stock_value, 2, ',', ' ') ?> DA</h3>
        <small>valeur totale</small>
      </div>
    </div>
  </div>
</div>

<div class="tab-content">
  <div class="tab-pane fade show active" id="stock" role="tabpanel">

    <form method="get" class="mb-3" id="searchForm" onsubmit="return false;">
      <div class="input-group">
        <span class="input-group-text"><i class="bi bi-search"></i></span>
        <input type="search" class="form-control" id="searchInput" placeholder="Rechercher par nom..." autocomplete="off">
        <button class="btn btn-outline-secondary" id="clearBtn" style="display:none;">
          <i class="bi bi-x-circle"></i> Effacer
        </button>
      </div>
        </form>

    <table class="table table-striped">
      <thead><tr><th>#</th><th>Nom</th><th>OEM</th><th>Provenance</th><th>Stockage</th><th class="text-end">Prix achat</th><th class="text-end">Prix vente</th><th class="text-end">Marge</th><th>Stock</th><th>Créé</th><th></th></tr></thead>
      <tbody>
        <?php if (empty($parts)): ?>
              <tr><td colspan="11" class="text-center text-muted">Aucune pièce.</td></tr>
        <?php else: foreach($parts as $p): ?>
          <tr>
                <td><?=intval($p['id'])?></td>
            <?php
              $compat_text = '';
              if (!empty($p['compatible_vehicles']) && is_string($p['compatible_vehicles'])) {
                  $dec = json_decode($p['compatible_vehicles'], true);
                  if (is_array($dec)) $compat_text = implode("\n", $dec);
                  else $compat_text = $p['compatible_vehicles'];
              }
            ?>
            <td><?=h($p['name'] ?? '')?><span style="display:none" class="compat"><?=h($compat_text)?></span></td>
            <td><?=isset($p['code_oem']) ? h($p['code_oem']) : (isset($p['oem_code']) ? h($p['oem_code']) : '<span class="text-muted">-</span>')?></td>
            <td><?=isset($p['provenance']) ? h($p['provenance']) : (isset($p['origin']) ? h($p['origin']) : '<span class="text-muted">-</span>')?></td>
            <td><?=isset($p['stockage']) ? h($p['stockage']) : (isset($p['location']) ? h($p['location']) : '<span class="text-muted">-</span>')?></td>
            <td class="text-end"><?=isset($p['purchase_price']) ? h(number_format((float)$p['purchase_price'],2,',',' ')) . ' DA' : '<span class="text-muted">-</span>'?></td>
            <td class="text-end"><?=isset($p['sale_price']) ? h(number_format((float)$p['sale_price'],2,',',' ')) . ' DA' : (isset($p['price']) ? h(number_format((float)$p['price'],2,',',' ')) . ' DA' : '<span class="text-muted">-</span>')?></td>
            <td class="text-end"><?php 
              $sale = isset($p['sale_price']) ? (float)$p['sale_price'] : (isset($p['price']) ? (float)$p['price'] : 0);
              $purchase = isset($p['purchase_price']) ? (float)$p['purchase_price'] : 0;
              $marge = $sale - $purchase;
              if ($marge > 0) {
                echo '<span class="text-success">' . h(number_format($marge, 2, ',', ' ')) . ' DA</span>';
              } elseif ($marge < 0) {
                echo '<span class="text-danger">' . h(number_format($marge, 2, ',', ' ')) . ' DA</span>';
              } else {
                echo '<span class="text-muted">-</span>';
              }
            ?></td>
            <td><?=isset($p['stock']) ? h($p['stock']) : '<span class="text-muted">-</span>'?></td>
            <td><?=isset($p['created_at']) ? h($p['created_at']) : '<span class="text-muted">-</span>'?></td>
            <td>
              <button class="btn btn-sm btn-info" onclick="viewPart(<?=intval($p['id'])?>)" title="Voir détails">👁️</button>
              <button class="btn btn-sm btn-secondary" onclick="openEditModal(<?=intval($p['id'])?>)" title="Éditer">✏️</button>
              <button class="btn btn-sm btn-danger" onclick="deletePart(<?=intval($p['id'])?>)" title="Supprimer">🗑️</button>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div><!-- end tab-pane -->
</div><!-- end tab-content -->

<script>
// Search functionality
document.addEventListener('DOMContentLoaded', function() {
  const searchInput = document.getElementById('searchInput');
  const clearBtn = document.getElementById('clearBtn');
  const tbody = document.querySelector('table tbody');
  
  searchInput.addEventListener('input', function() {
    const query = this.value.toLowerCase().trim();
    clearBtn.style.display = query ? 'block' : 'none';
    
    const rows = tbody.querySelectorAll('tr');
    let visibleCount = 0;
    
    rows.forEach(row => {
      const hasColspan = row.querySelector('td[colspan]');
      if (hasColspan) return;
      
      const text = row.textContent.toLowerCase();
      if (text.includes(query)) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });
  });
  
  clearBtn.addEventListener('click', function() {
    searchInput.value = '';
    searchInput.dispatchEvent(new Event('input'));
    searchInput.focus();
  });
});

function viewPart(id) {
  ModalUtils.loadModal('<?=BASE_URL?>parts/ajax_view.php?id=' + id, 'Détails de la pièce', { size: 'xl' });
}

function openCreateModal() {
  ModalUtils.loadModal('<?=BASE_URL?>parts/ajax_create.php', 'Ajouter une pièce');
}

function openEditModal(id) {
  ModalUtils.loadModal('<?=BASE_URL?>parts/ajax_edit.php?id=' + id, 'Modifier la pièce');
}

function deletePart(id) {
  ModalUtils.confirm(
    'Êtes-vous sûr de vouloir supprimer cette pièce ?',
    () => {
      fetch('<?=BASE_URL?>parts/ajax_delete.php', {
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
</script>

<?php require_once __DIR__ . '/../../includes/footer.php';
