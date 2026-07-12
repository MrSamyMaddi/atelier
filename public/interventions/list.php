<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/date_filter.php';
require_login();

$q = trim($_GET['q'] ?? '');
[$start_date, $end_date] = getDateRangeFromRequest();
$dateCol = findDateColumn($pdo, 'interventions');
$hasRange = ($start_date !== '' || $end_date !== '') && $dateCol;
if ($hasRange) {
  $sd = $start_date !== '' ? $start_date : '1970-01-01';
  $ed = $end_date !== '' ? $end_date : date('Y-m-d');
}

$select = 'SELECT i.*, v.id AS vehicle_real_id, v.plate AS vehicle_plate_real, v.make AS vehicle_make_real, v.model AS vehicle_model_real, v.vin AS vehicle_vin_real, i.vehicle_plate AS vehicle_plate_snapshot, i.vehicle_vin AS vehicle_vin_snapshot, COALESCE(cl.name, i.vehicle_client_name) AS client_name_display, c.name AS category_name, u.username AS user_name FROM interventions i LEFT JOIN vehicles v ON i.vehicle_id = v.id LEFT JOIN clients cl ON v.client_id = cl.id LEFT JOIN intervention_categories c ON i.category_id = c.id LEFT JOIN users u ON i.user_id = u.id';

if ($q !== '') {
  $like = '%' . $q . '%';
  if ($hasRange) {
    $sql = $select . ' WHERE (i.description LIKE ? OR v.plate LIKE ? OR i.vehicle_plate LIKE ? OR c.name LIKE ? OR COALESCE(cl.name, i.vehicle_client_name) LIKE ?) AND DATE(i.' . $dateCol . ') BETWEEN ? AND ? ORDER BY i.start_date DESC, i.created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$like, $like, $like, $like, $like, $sd, $ed]);
  } else {
    $sql = $select . ' WHERE i.description LIKE ? OR v.plate LIKE ? OR i.vehicle_plate LIKE ? OR c.name LIKE ? OR COALESCE(cl.name, i.vehicle_client_name) LIKE ? ORDER BY i.start_date DESC, i.created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$like, $like, $like, $like, $like]);
  }
} else {
  if ($hasRange) {
    $sql = $select . ' WHERE DATE(i.' . $dateCol . ') BETWEEN ? AND ? ORDER BY i.start_date DESC, i.created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$sd, $ed]);
  } else {
    $stmt = $pdo->query($select . ' ORDER BY i.start_date DESC, i.created_at DESC');
  }
}

$interventions = $stmt->fetchAll();

// Fetch assignments for displayed interventions
$ids = array_map(function($r){ return intval($r['id']); }, $interventions);
$assignmentsByIntervention = [];
$benefitsByIntervention = [];
if (!empty($ids)) {
  // prepare an IN list safely
  $placeholders = implode(',', array_fill(0, count($ids), '?'));
  $aStmt = $pdo->prepare("SELECT ia.*, e.name AS employee_name FROM intervention_assignments ia JOIN employees e ON ia.employee_id = e.id WHERE ia.intervention_id IN ($placeholders) ORDER BY ia.id");
  $aStmt->execute($ids);
  $rows = $aStmt->fetchAll();
  foreach ($rows as $r) {
    $iid = intval($r['intervention_id']);
    if (!isset($assignmentsByIntervention[$iid])) $assignmentsByIntervention[$iid] = [];
    $assignmentsByIntervention[$iid][] = $r;
  }
  
  // Fetch benefits from intervention_parts
  $bStmt = $pdo->prepare("SELECT intervention_id, SUM(benefit) AS total_benefit FROM intervention_parts WHERE intervention_id IN ($placeholders) GROUP BY intervention_id");
  $bStmt->execute($ids);
  $benefitRows = $bStmt->fetchAll();
  foreach ($benefitRows as $br) {
    $benefitsByIntervention[intval($br['intervention_id'])] = floatval($br['total_benefit']);
  }
  
  // Fetch total from intervention_services (services = 100% bénéfice)
  $sStmt = $pdo->prepare("SELECT intervention_id, SUM(total) AS total_services FROM intervention_services WHERE intervention_id IN ($placeholders) GROUP BY intervention_id");
  $sStmt->execute($ids);
  $serviceRows = $sStmt->fetchAll();
  foreach ($serviceRows as $sr) {
    $iid = intval($sr['intervention_id']);
    if (!isset($benefitsByIntervention[$iid])) {
      $benefitsByIntervention[$iid] = 0;
    }
    $benefitsByIntervention[$iid] += floatval($sr['total_services']);
  }
  
  // Ajouter le montant total pour les vérifications kilométriques (100% bénéfice)
  foreach ($interventions as $intervention) {
    if (!empty($intervention['verification_id'])) {
      $iid = intval($intervention['id']);
      if (!isset($benefitsByIntervention[$iid])) {
        $benefitsByIntervention[$iid] = 0;
      }
      $benefitsByIntervention[$iid] += floatval($intervention['total']);
    }
  }
}

require_once __DIR__ . '/../../includes/header.php';

// helper pour construire label véhicule
function vehicleLabel($row) {
    if (!empty($row['vehicle_plate_real'])) {
        return $row['vehicle_plate_real'];
    }
    if (!empty($row['vehicle_make_real']) || !empty($row['vehicle_model_real'])) {
        return trim(($row['vehicle_make_real'] ?? '') . ' ' . ($row['vehicle_model_real'] ?? ''));
    }
    if (!empty($row['vehicle_plate_snapshot'])) {
        return $row['vehicle_plate_snapshot'];
    }
    if (!empty($row['vehicle_vin_snapshot'])) {
        return $row['vehicle_vin_snapshot'];
    }
    if (!empty($row['vehicle_vin_real'])) {
        return $row['vehicle_vin_real'];
    }
    return null;
}

// Calculer les statistiques
$stats = [
    'total' => count($interventions),
    'pending' => 0,
    'in-progress' => 0,
    'completed' => 0,
    'cancelled' => 0,
    'total_amount' => 0,
    'total_paid' => 0,
    'total_remaining' => 0,
    'total_benefit' => 0
];

foreach ($interventions as $i) {
    // Initialiser le statut s'il n'existe pas encore dans le tableau
    if (!isset($stats[$i['status']])) {
        $stats[$i['status']] = 0;
    }
    $stats[$i['status']]++;
    $stats['total_amount'] += (float)($i['total'] ?? 0);
    $stats['total_paid'] += (float)($i['amount_paid'] ?? 0);
    $stats['total_remaining'] += ((float)($i['total'] ?? 0) - (float)($i['amount_paid'] ?? 0));
    
    // Compter le bénéfice UNIQUEMENT pour les interventions terminées
    if ($i['status'] === 'completed') {
        $stats['total_benefit'] += $benefitsByIntervention[intval($i['id'])] ?? 0;
    }
}
?>

<link rel="stylesheet" href="<?=BASE_URL?>css/status-badges.css">
<style>
.intervention-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
}
.stat-card {
    background: white;
    border-radius: 8px;
    padding: 1rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    border-left: 4px solid;
    transition: transform 0.2s, box-shadow 0.2s;
}
.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}
.stat-card.pending { border-color: #ffc107; }
.stat-card.in-progress { border-color: #17a2b8; }
.stat-card.completed { border-color: #28a745; }
.stat-card.cancelled { border-color: #dc3545; }
.stat-card.amount { border-color: #6f42c1; }
.stat-card .stat-value {
    font-size: 1.75rem;
    font-weight: 700;
    margin: 0.5rem 0;
}
.stat-card .stat-label {
    font-size: 0.875rem;
    color: #6c757d;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.filter-toolbar {
    background: white;
    border-radius: 8px;
    padding: 1.25rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    margin-bottom: 1.5rem;
}
.view-toggle {
    display: flex;
    gap: 0.5rem;
}
.view-toggle button {
    border: 2px solid #dee2e6;
    background: white;
    padding: 0.5rem 1rem;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.2s;
}
.view-toggle button.active {
    background: #0d6efd;
    color: white;
    border-color: #0d6efd;
}
.intervention-card {
    background: white;
    border-radius: 8px;
    padding: 1.25rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    margin-bottom: 1rem;
    transition: transform 0.2s, box-shadow 0.2s;
    border-left: 4px solid #dee2e6;
}
.intervention-card:hover {
    transform: translateX(4px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}
.intervention-card.status-pending { border-left-color: #ffc107; }
.intervention-card.status-in-progress { border-left-color: #17a2b8; }
.intervention-card.status-completed { border-left-color: #28a745; }
.intervention-card.status-cancelled { border-left-color: #dc3545; }
.card-header-custom {
    display: flex;
    justify-content: space-between;
    align-items: start;
    margin-bottom: 1rem;
}
.card-title {
    font-size: 1.1rem;
    font-weight: 600;
    margin: 0;
}
.card-meta {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-top: 1rem;
}
.meta-item {
    display: flex;
    flex-direction: column;
}
.meta-label {
    font-size: 0.75rem;
    color: #6c757d;
    text-transform: uppercase;
    margin-bottom: 0.25rem;
}
.meta-value {
    font-size: 0.95rem;
    font-weight: 500;
}
.action-buttons {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}
.table-responsive {
    background: white;
    border-radius: 8px;
    padding: 1rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}
.table thead th {
    background: #f8f9fa;
    border-bottom: 2px solid #dee2e6;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.8rem;
    letter-spacing: 0.5px;
}
#viewCards { display: none; }
@media (max-width: 768px) {
    .intervention-stats {
        grid-template-columns: 1fr;
    }
}
</style>

<!-- Header avec actions -->
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="m-0"><i class="bi bi-wrench-adjustable-circle"></i> Interventions</h2>
    <p class="text-muted mb-0 mt-1"><?=$stats['total']?> intervention(s) au total</p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?=h(BASE_URL . 'interventions/create.php')?>" class="btn btn-primary">
      <i class="bi bi-plus-circle-fill"></i> Nouvelle intervention
    </a>
    <a href="<?=h(BASE_URL . 'interventions/categories/list.php')?>" class="btn btn-outline-secondary">
      <i class="bi bi-tags-fill"></i> Catégories
    </a>
  </div>
</div>

<!-- Statistiques -->
<div class="intervention-stats">
  <div class="stat-card pending">
    <div class="stat-label"><i class="bi bi-hourglass-split"></i> En attente</div>
    <div class="stat-value"><?=$stats['pending']?></div>
  </div>
  <div class="stat-card in-progress">
    <div class="stat-label"><i class="bi bi-gear-fill"></i> En cours</div>
    <div class="stat-value"><?=$stats['in-progress']?></div>
  </div>
  <div class="stat-card completed">
    <div class="stat-label"><i class="bi bi-check-circle-fill"></i> Terminées</div>
    <div class="stat-value"><?=$stats['completed']?></div>
  </div>
  <div class="stat-card cancelled">
    <div class="stat-label"><i class="bi bi-x-circle-fill"></i> Annulées</div>
    <div class="stat-value"><?=$stats['cancelled']?></div>
  </div>
  <div class="stat-card amount">
    <div class="stat-label"><i class="bi bi-currency-exchange"></i> Montant total</div>
    <div class="stat-value"><?=number_format($stats['total_amount'], 2, ',', '')?> DA</div>
  </div>
  <div class="stat-card" style="border-color: #28a745;">
    <div class="stat-label"><i class="bi bi-graph-up-arrow"></i> Bénéfice total</div>
    <div class="stat-value" style="color: #28a745;"><?=number_format($stats['total_benefit'], 2, ',', '')?> DA</div>
  </div>

</div>

<!-- Barre de filtres -->
<div class="filter-toolbar">
  <div class="row align-items-center">
    <div class="col-md-6">
      <div class="input-group">
        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
        <input type="search" class="form-control border-start-0" id="searchInput" placeholder="Rechercher par client, véhicule, catégorie..." autocomplete="off">
        <button class="btn btn-outline-secondary" id="clearBtn" style="display:none;">
          <i class="bi bi-x-lg"></i>
        </button>
      </div>
    </div>
    <div class="col-md-3">
      <select class="form-select" id="statusFilter">
        <option value="">Tous les statuts</option>
        <option value="pending">⏳ En attente</option>
        <option value="in-progress">🔧 En cours</option>
        <option value="completed">✅ Terminé</option>
        <option value="cancelled">❌ Annulé</option>
      </select>
    </div>
    <div class="col-md-3 text-end">
      <div class="view-toggle">
        <button id="viewTableBtn" class="active" onclick="switchView('table')">
          <i class="bi bi-table"></i> Tableau
        </button>
        <button id="viewCardsBtn" onclick="switchView('cards')">
          <i class="bi bi-grid-3x2-gap-fill"></i> Cartes
        </button>
      </div>
    </div>
  </div>
</div>

<?php renderDateFilterForm($start_date ?? '', $end_date ?? ''); ?>

<!-- Vue Tableau -->
<div id="viewTable" class="table-responsive">
  <table class="table table-hover">
    <thead>
      <tr>
        <th style="width: 60px;">#</th>
        <th style="width: 150px;">Client</th>
        <th style="width: 180px;">Véhicule</th>
        <th style="width: 150px;">Catégorie</th>
        <th style="width: 120px;">Statut</th>
        <th style="width: 100px;">Date</th>
        <th style="width: 110px;" class="text-end">Total</th>
        <th style="width: 110px;" class="text-end">Bénéfice</th>
        <th style="width: 140px;" class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody id="interventionsTableBody">
      <?php if (empty($interventions)): ?>
        <tr><td colspan="11" class="text-center py-5 text-muted"><i class="bi bi-inbox" style="font-size: 3rem; display: block; margin-bottom: 1rem;"></i>Aucune intervention trouvée</td></tr>
      <?php else: foreach($interventions as $i): 
        $label = vehicleLabel($i);
        $reste = (float)($i['total'] ?? 0) - (float)($i['amount_paid'] ?? 0);
      ?>
        <tr data-status="<?=h($i['status'])?>" data-client="<?=h($i['client_name_display'])?>" data-vehicle="<?=h($label ?? '')?>" data-category="<?=h($i['category_name'])?>">
          <td><strong><?=intval($i['id'])?></strong></td>
          <td>
            <i class="bi bi-person-fill text-muted"></i>
            <?= $i['client_name_display'] ? h($i['client_name_display']) : '<span class="text-muted">Non mentionné</span>' ?>
          </td>
          <td>
            <i class="bi bi-car-front-fill text-muted"></i>
            <?php
              if (!empty($i['vehicle_real_id'])) {
                  // Afficher marque et modèle si disponibles
                  $makeModel = trim(($i['vehicle_make_real'] ?? '') . ' ' . ($i['vehicle_model_real'] ?? ''));
                  if ($makeModel) {
                      echo h($makeModel);
                      if ($label) {
                          echo '<br><small class="text-muted">' . h($label) . '</small>';
                      }
                  } else {
                      echo h($label ?? ('Véhicule #' . intval($i['vehicle_real_id'])));
                  }
              } else {
                  if ($label) {
                      echo h($label) . ' <span class="badge bg-secondary">archivé</span>';
                  } else {
                      echo '<span class="text-muted">Véhicule supprimé</span>';
                  }
              }
            ?>
          </td>
          <td>
            <?= $i['category_name'] ? '<span class="badge bg-light text-dark"><i class="bi bi-tag-fill"></i> ' . h($i['category_name']) . '</span>' : '<span class="text-muted">Non catégorisé</span>' ?>
            <?php if (!empty($i['verification_id'])): ?>
              <span class="badge bg-info ms-1"><i class="bi bi-speedometer2"></i> Vérif. KM</span>
            <?php endif; ?>
          </td>
          <td><?=render_status_badge($i['status'], true, $i['id'])?></td>
          <td><small class="text-muted"><?=date('d/m/Y', strtotime($i['start_date']))?></small></td>
          <td class="text-end"><strong style="white-space: nowrap;"><?=number_format((float)($i['total'] ?? 0), 2, ',', '')?> DA</strong></td>
          <td class="text-end"><strong class="text-success" style="white-space: nowrap;"><?=number_format($benefitsByIntervention[intval($i['id'])] ?? 0, 2, ',', '')?> DA</strong></td>
          <td class="text-end">
            <div class="btn-group btn-group-sm">
              <a class="btn btn-info" href="<?=h(BASE_URL . 'interventions/detail.php?id=' . intval($i['id']))?>" title="Détails">
                <i class="bi bi-eye-fill"></i>
              </a>
              <a class="btn btn-secondary" href="<?=h(BASE_URL . 'interventions/edit.php?id=' . intval($i['id']))?>" title="Éditer">
                <i class="bi bi-pencil-fill"></i>
              </a>
              <a class="btn btn-primary" href="<?=h(BASE_URL . 'interventions/invoice_pdf.php?id=' . intval($i['id']))?>" target="_blank" title="PDF">
                <i class="bi bi-file-pdf-fill"></i>
              </a>
              <button class="btn btn-danger" onclick="deleteIntervention(<?=intval($i['id'])?>)" title="Supprimer">
                <i class="bi bi-trash-fill"></i>
              </button>
            </div>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<!-- Vue Cartes -->
<div id="viewCards">
  <?php if (empty($interventions)): ?>
    <div class="text-center py-5 text-muted">
      <i class="bi bi-inbox" style="font-size: 4rem; display: block; margin-bottom: 1rem;"></i>
      <h5>Aucune intervention trouvée</h5>
    </div>
  <?php else: foreach($interventions as $i): 
    $label = vehicleLabel($i);
    $reste = (float)($i['total'] ?? 0) - (float)($i['amount_paid'] ?? 0);
    $a = $assignmentsByIntervention[$i['id']] ?? [];
  ?>
    <div class="intervention-card status-<?=h($i['status'])?>" data-status="<?=h($i['status'])?>" data-client="<?=h($i['client_name_display'])?>" data-vehicle="<?=h($label ?? '')?>" data-category="<?=h($i['category_name'])?>">
      <div class="card-header-custom">
        <div>
          <div class="card-title">
            <i class="bi bi-hash"></i><?=intval($i['id'])?> — 
            <?= $i['client_name_display'] ? h($i['client_name_display']) : '<span class="text-muted">Client non mentionné</span>' ?>
          </div>
          <small class="text-muted">
            <i class="bi bi-calendar3"></i> <?=date('d/m/Y à H:i', strtotime($i['start_date']))?>
          </small>
        </div>
        <div>
          <?=render_status_badge($i['status'], true, $i['id'])?>
        </div>
      </div>
      
      <div class="card-meta">
        <div class="meta-item">
          <div class="meta-label"><i class="bi bi-car-front-fill"></i> Véhicule</div>
          <div class="meta-value">
            <?php
              if (!empty($i['vehicle_real_id'])) {
                  // Afficher marque et modèle si disponibles
                  $makeModel = trim(($i['vehicle_make_real'] ?? '') . ' ' . ($i['vehicle_model_real'] ?? ''));
                  if ($makeModel) {
                      echo h($makeModel);
                      if ($label) {
                          echo '<br><small class="text-muted">' . h($label) . '</small>';
                      }
                  } else {
                      echo h($label ?? ('Véhicule #' . intval($i['vehicle_real_id'])));
                  }
              } else {
                  if ($label) {
                      echo h($label) . ' <span class="badge bg-secondary">archivé</span>';
                  } else {
                      echo 'Véhicule supprimé';
                  }
              }
            ?>
          </div>
        </div>
        
        <div class="meta-item">
          <div class="meta-label"><i class="bi bi-tag-fill"></i> Catégorie</div>
          <div class="meta-value"><?= $i['category_name'] ? h($i['category_name']) : '<span class="text-muted">Non catégorisé</span>' ?></div>
        </div>
        
        <?php if (!empty($a)): ?>
        <div class="meta-item">
          <div class="meta-label"><i class="bi bi-people-fill"></i> Techniciens</div>
          <div class="meta-value">
            <?php
              $names = array_map(function($as){ return h($as['employee_name']); }, $a);
              echo implode(', ', $names);
            ?>
          </div>
        </div>
        <?php endif; ?>
        
        <div class="meta-item">
          <div class="meta-label"><i class="bi bi-currency-exchange"></i> Total</div>
          <div class="meta-value"><strong><?=number_format((float)($i['total'] ?? 0), 0, ',', ' ')?> DA</strong></div>
        </div>
      </div>
      
      <div class="action-buttons mt-3">
        <a class="btn btn-sm btn-info" href="<?=h(BASE_URL . 'interventions/detail.php?id=' . intval($i['id']))?>">
          <i class="bi bi-eye-fill"></i> Détails
        </a>
        <a class="btn btn-sm btn-secondary" href="<?=h(BASE_URL . 'interventions/edit.php?id=' . intval($i['id']))?>">
          <i class="bi bi-pencil-fill"></i> Éditer
        </a>
        <a class="btn btn-sm btn-primary" href="<?=h(BASE_URL . 'interventions/invoice_pdf.php?id=' . intval($i['id']))?>" target="_blank">
          <i class="bi bi-file-pdf-fill"></i> Facture
        </a>
        <button class="btn btn-sm btn-danger" onclick="deleteIntervention(<?=intval($i['id'])?>)">
          <i class="bi bi-trash-fill"></i> Supprimer
        </button>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>

<script>
// Configuration de la vue
let currentView = localStorage.getItem('interventionsView') || 'table';

// Basculer entre les vues
function switchView(view) {
  currentView = view;
  localStorage.setItem('interventionsView', view);
  
  const viewTable = document.getElementById('viewTable');
  const viewCards = document.getElementById('viewCards');
  const tableBtn = document.getElementById('viewTableBtn');
  const cardsBtn = document.getElementById('viewCardsBtn');
  
  if (view === 'table') {
    viewTable.style.display = 'block';
    viewCards.style.display = 'none';
    tableBtn.classList.add('active');
    cardsBtn.classList.remove('active');
  } else {
    viewTable.style.display = 'none';
    viewCards.style.display = 'block';
    tableBtn.classList.remove('active');
    cardsBtn.classList.add('active');
  }
}

// Fonction de recherche et filtrage
function filterInterventions() {
  const searchQuery = document.getElementById('searchInput').value.toLowerCase().trim();
  const statusFilter = document.getElementById('statusFilter').value;
  const clearBtn = document.getElementById('clearBtn');
  
  clearBtn.style.display = searchQuery ? 'block' : 'none';
  
  // Filtrer le tableau
  const tableRows = document.querySelectorAll('#interventionsTableBody tr[data-status]');
  tableRows.forEach(row => {
    const client = row.dataset.client.toLowerCase();
    const vehicle = row.dataset.vehicle.toLowerCase();
    const category = row.dataset.category.toLowerCase();
    const status = row.dataset.status;
    const text = row.textContent.toLowerCase();
    
    const matchesSearch = !searchQuery || client.includes(searchQuery) || vehicle.includes(searchQuery) || category.includes(searchQuery) || text.includes(searchQuery);
    const matchesStatus = !statusFilter || status === statusFilter;
    
    row.style.display = (matchesSearch && matchesStatus) ? '' : 'none';
  });
  
  // Filtrer les cartes
  const cards = document.querySelectorAll('.intervention-card[data-status]');
  cards.forEach(card => {
    const client = card.dataset.client.toLowerCase();
    const vehicle = card.dataset.vehicle.toLowerCase();
    const category = card.dataset.category.toLowerCase();
    const status = card.dataset.status;
    const text = card.textContent.toLowerCase();
    
    const matchesSearch = !searchQuery || client.includes(searchQuery) || vehicle.includes(searchQuery) || category.includes(searchQuery) || text.includes(searchQuery);
    const matchesStatus = !statusFilter || status === statusFilter;
    
    card.style.display = (matchesSearch && matchesStatus) ? '' : 'none';
  });
}

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
  // Restaurer la vue sauvegardée
  switchView(currentView);
  
  // Événements de recherche
  const searchInput = document.getElementById('searchInput');
  const statusFilter = document.getElementById('statusFilter');
  const clearBtn = document.getElementById('clearBtn');
  
  searchInput.addEventListener('input', filterInterventions);
  statusFilter.addEventListener('change', filterInterventions);
  
  clearBtn.addEventListener('click', function() {
    searchInput.value = '';
    statusFilter.value = '';
    filterInterventions();
    searchInput.focus();
  });
  
  // Statistiques cliquables pour filtrer
  document.querySelectorAll('.stat-card.pending, .stat-card.in-progress, .stat-card.completed, .stat-card.cancelled').forEach(card => {
    card.style.cursor = 'pointer';
    card.addEventListener('click', function() {
      const status = this.classList.contains('pending') ? 'pending' : 
                     this.classList.contains('in-progress') ? 'in-progress' : 
                     this.classList.contains('completed') ? 'completed' : 'cancelled';
      statusFilter.value = status;
      filterInterventions();
      // Scroll vers la liste
      document.getElementById('statusFilter').scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
  });
});

// Supprimer une intervention
function deleteIntervention(id) {
  console.log('deleteIntervention called with id:', id);
  ModalUtils.confirm(
    'Êtes-vous sûr de vouloir supprimer cette intervention ?',
    'Cette action supprimera aussi toutes les pièces, services et assignations associés.',
    () => {
      console.log('Confirmation callback triggered, sending delete request...');
      fetch('<?=BASE_URL?>interventions/ajax_delete.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'id=' + id
      })
      .then(response => {
        console.log('Response received:', response);
        return response.json();
      })
      .then(data => {
        console.log('Data received:', data);
        if (data.success) {
          ModalUtils.showToast(data.message, 'success');
          setTimeout(() => location.reload(), 800);
        } else {
          ModalUtils.showToast(data.message || 'Erreur lors de la suppression', 'error');
        }
      })
      .catch(err => {
        console.error('Error:', err);
        ModalUtils.showToast('Erreur réseau', 'error');
      });
    }
  );
}

// Mettre à jour le statut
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
      ModalUtils.showToast('Statut mis à jour avec succès', 'success');
      setTimeout(() => location.reload(), 800);
    } else {
      ModalUtils.showToast(data.message || 'Erreur lors de la mise à jour', 'error');
    }
  })
  .catch(err => {
    console.error(err);
    ModalUtils.showToast('Erreur réseau', 'error');
  });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>