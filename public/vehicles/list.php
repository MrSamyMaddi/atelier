<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/date_filter.php';
require_login();

// Récupère le terme de recherche (GET)
$q = trim($_GET['q'] ?? '');
[$start_date, $end_date] = getDateRangeFromRequest();
$dateCol = findDateColumn($pdo, 'vehicles');
$hasRange = ($start_date !== '' || $end_date !== '') && $dateCol;
if ($hasRange) {
  $sd = $start_date !== '' ? $start_date : '1970-01-01';
  $ed = $end_date !== '' ? $end_date : date('Y-m-d');
}

// Prépare la requête selon la présence d'un terme de recherche et du filtre date
// Le total est calculé à partir des interventions terminées + reprogrammations
// Note: Les vérifications kilométriques sont déjà incluses dans les interventions
$baseSelect = 'SELECT v.*, c.name AS client_name, 
  (COALESCE((SELECT SUM(i.total) FROM interventions i WHERE i.vehicle_id = v.id AND i.status = "completed"), 0) +
   COALESCE((SELECT SUM(r.amount_paid) FROM reprogrammations r WHERE r.vehicle_id = v.id), 0)) AS calculated_total';

if ($q !== '') {
  $like = '%' . $q . '%';
  if ($hasRange) {
    $stmt = $pdo->prepare($baseSelect . ' FROM vehicles v LEFT JOIN clients c ON v.client_id = c.id WHERE (v.make LIKE ? OR v.model LIKE ? OR v.plate LIKE ? OR v.vin LIKE ? OR c.name LIKE ?) AND DATE(v.' . $dateCol . ') BETWEEN ? AND ? ORDER BY v.created_at DESC');
    $stmt->execute([$like, $like, $like, $like, $like, $sd, $ed]);
  } else {
    $stmt = $pdo->prepare($baseSelect . ' FROM vehicles v LEFT JOIN clients c ON v.client_id = c.id WHERE v.make LIKE ? OR v.model LIKE ? OR v.plate LIKE ? OR v.vin LIKE ? OR c.name LIKE ? ORDER BY v.created_at DESC');
    $stmt->execute([$like, $like, $like, $like, $like]);
  }
} else {
  if ($hasRange) {
    $stmt = $pdo->prepare($baseSelect . ' FROM vehicles v LEFT JOIN clients c ON v.client_id = c.id WHERE DATE(v.' . $dateCol . ') BETWEEN ? AND ? ORDER BY v.created_at DESC');
    $stmt->execute([$sd, $ed]);
  } else {
    $stmt = $pdo->query($baseSelect . ' FROM vehicles v LEFT JOIN clients c ON v.client_id = c.id ORDER BY v.created_at DESC');
  }
}

$vehicles = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="m-0"><i class="bi bi-car-front"></i> Véhicules</h2>
  <div>
    <a href="<?=h(BASE_URL . 'vehicles/create.php')?>" class="btn btn-sm btn-primary">
      <i class="bi bi-plus-circle"></i> Ajouter véhicule
    </a>
  </div>
</div>

<?php renderDateFilterForm($start_date ?? '', $end_date ?? ''); ?>

<form method="get" class="mb-3" id="searchForm" onsubmit="return false;">
  <div class="input-group">
    <span class="input-group-text"><i class="bi bi-search"></i></span>
    <input type="search" class="form-control" id="searchInput" placeholder="Rechercher par client, marque, modèle, plaque, VIN..." autocomplete="off">
    <button class="btn btn-outline-secondary" id="clearBtn" style="display:none;">
      <i class="bi bi-x-circle"></i> Effacer
    </button>
  </div>
</form>

<table class="table table-striped">
  <thead>
    <tr>
      <th>#</th>
      <th>Client</th>
      <th>Marque</th>
      <th>Modèle</th>
      <th>Année</th>
      <th>Plaque</th>
      <th>VIN</th>
      <th class="text-end">Total</th>
      <th>Créé</th>
      <th>Notes</th>
      <th></th>
    </tr>
  </thead>
  <tbody>
    <?php if (empty($vehicles)): ?>
      <tr><td colspan="11" class="text-center text-muted">Aucun véhicule trouvé.</td></tr>
    <?php else: ?>
      <?php foreach($vehicles as $v): ?>
      <?php
        // Utiliser le total calculé depuis les interventions terminées
        $total_f = (float)($v['calculated_total'] ?? 0);
        $formatDA = function($n) {
            return number_format((float)$n, 2, ',', ' ') . ' DA';
        };
      ?>
      <tr>
        <td><?=intval($v['id'])?></td>
        <td>
          <?php
            if (!empty($v['client_name'])) {
                echo h($v['client_name']);
            } else {
                echo '<span class="text-muted">Non mentionné</span>';
            }
          ?>
        </td>
        <td><?=h($v['make'] ?? '')?></td>
        <td><?=h($v['model'] ?? '')?></td>
        <td><?=h($v['year'] ?? '')?></td>
        <td><?=h($v['plate'] ?? '')?></td>
        <td><?=h($v['vin'] ?? '')?></td>
        <td class="text-end"><?=h($formatDA($total_f))?></td>
        <td><?=h($v['created_at'] ?? '')?></td>
        <td><?=h(mb_strimwidth($v['notes'] ?? '', 0, 80, '...'))?></td>
        <td>
          <button class="btn btn-sm btn-info" onclick="viewVehicle(<?=intval($v['id'])?>)" title="Voir détails">👁️</button>
          <a class="btn btn-sm btn-secondary" href="<?=h(BASE_URL . 'vehicles/edit.php?id=' . intval($v['id']))?>" title="Éditer">✏️</a>
          <button class="btn btn-sm btn-danger" onclick="deleteVehicle(<?=intval($v['id'])?>)" title="Supprimer">🗑️</button>
        </td>
      </tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </tbody>
</table>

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

function viewVehicle(id) {
  ModalUtils.loadModal('<?=BASE_URL?>vehicles/ajax_view.php?id=' + id, 'Détails du véhicule', { size: 'lg' });
}

function deleteVehicle(id) {
  ModalUtils.confirm(
    'Êtes-vous sûr de vouloir supprimer ce véhicule ?',
    () => {
      fetch('<?=BASE_URL?>vehicles/ajax_delete.php', {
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

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>