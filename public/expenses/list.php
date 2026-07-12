<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

// Récupérer toutes les catégories pour le filtre
$categories = $pdo->query('SELECT * FROM expenses_categories ORDER BY name')->fetchAll();

// Récupérer les paramètres de filtre
$category_filter = $_GET['category'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$q = trim($_GET['q'] ?? '');

// Construction de la requête avec filtres
$sql = 'SELECT e.*, c.name AS category_name
        FROM expenses e
        LEFT JOIN expenses_categories c ON e.category_id = c.id
        WHERE 1=1';

$params = [];

if ($q !== '') {
    $sql .= ' AND (c.name LIKE :q OR e.note LIKE :q OR e.amount LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}

if ($category_filter !== '') {
    $sql .= ' AND e.category_id = :category';
    $params[':category'] = $category_filter;
}

if ($date_from !== '') {
    $sql .= ' AND e.expense_date >= :date_from';
    $params[':date_from'] = $date_from;
}

if ($date_to !== '') {
    $sql .= ' AND e.expense_date <= :date_to';
    $params[':date_to'] = $date_to;
}

$sql .= ' ORDER BY e.expense_date DESC, e.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$expenses = $stmt->fetchAll();

// Calculer le total
$total_amount = array_sum(array_column($expenses, 'amount'));

require_once __DIR__ . '/../../includes/header.php';
?>

<style>
.filter-card {
  background: linear-gradient(135deg, #6c8fdc 0%, #8fa3cc 100%);
  color: white;
  border-radius: 15px;
  padding: 25px;
  margin-bottom: 25px;
  box-shadow: 0 10px 30px rgba(108, 143, 220, 0.2);
}

.filter-card .form-label {
  color: white;
  font-weight: 600;
  margin-bottom: 8px;
}

.filter-card .form-control,
.filter-card .form-select {
  border-radius: 10px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  background: rgba(255, 255, 255, 0.95);
  padding: 10px 15px;
}

.filter-card .btn {
  border-radius: 10px;
  padding: 10px 25px;
  font-weight: 600;
  border: 2px solid white;
}

.stats-card {
  background: linear-gradient(135deg, #a8b5d1 0%, #b8c5d9 100%);
  color: #2c3e50;
  border-radius: 15px;
  padding: 20px;
  margin-bottom: 20px;
  box-shadow: 0 10px 30px rgba(168, 181, 209, 0.2);
}

.stats-card h3 {
  font-size: 2.5rem;
  font-weight: bold;
  margin: 0;
  color: #34495e;
}

.stats-card .label {
  font-size: 0.9rem;
  opacity: 0.8;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: #34495e;
}

.table-container {
  background: white;
  border-radius: 15px;
  padding: 20px;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
}

.table thead {
  background: linear-gradient(135deg, #7b92c9 0%, #8fa3cc 100%);
  color: white;
}

.table thead th {
  border: none;
  padding: 15px;
  font-weight: 600;
  text-transform: uppercase;
  font-size: 0.85rem;
  letter-spacing: 0.5px;
}

.table tbody tr {
  transition: all 0.3s ease;
}

.table tbody tr:hover {
  background-color: #f8f9fa;
  transform: translateX(5px);
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
}

.table tbody td {
  padding: 15px;
  vertical-align: middle;
}

.badge-category {
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 0.85rem;
  font-weight: 600;
  display: inline-block;
  white-space: nowrap;
}

.amount-badge {
  background: linear-gradient(135deg, #95c0a6 0%, #a8cdb8 100%);
  color: #2c3e50;
  padding: 8px 15px;
  border-radius: 20px;
  font-weight: bold;
  font-size: 1rem;
  display: inline-block;
  white-space: nowrap;
}

.page-header {
  background: linear-gradient(135deg, #6c8fdc 0%, #8fa3cc 100%);
  color: white;
  border-radius: 15px;
  padding: 25px;
  margin-bottom: 25px;
  box-shadow: 0 10px 30px rgba(108, 143, 220, 0.2);
}

.btn-action {
  border-radius: 8px;
  padding: 6px 15px;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-action:hover {
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.15);
}

.empty-state {
  text-align: center;
  padding: 60px 20px;
  color: #6c757d;
}

.empty-state i {
  font-size: 4rem;
  margin-bottom: 20px;
  opacity: 0.3;
}
</style>

<div class="page-header">
  <div class="d-flex justify-content-between align-items-center">
    <div>
      <h2 class="m-0"><i class="bi bi-receipt"></i> Gestion des Dépenses</h2>
      <p class="m-0 mt-2" style="opacity: 0.9;">Suivi et analyse de toutes vos dépenses</p>
    </div>
    <div>
      <a href="<?=h(BASE_URL . 'expenses/create.php')?>" class="btn btn-light btn-action">
        <i class="bi bi-plus-circle"></i> Nouvelle Dépense
      </a>
      <a href="<?=h(BASE_URL . 'expenses/categories/list.php')?>" class="btn btn-outline-light btn-action">
        <i class="bi bi-tags"></i> Catégories
      </a>
    </div>
  </div>
</div>

<div class="filter-card">
  <h5 class="mb-4"><i class="bi bi-funnel"></i> Filtres de Recherche</h5>
  <form method="get" id="filterForm">
    <div class="row g-3">
      <div class="col-md-3">
        <label class="form-label">Recherche</label>
        <input type="text" name="q" class="form-control" placeholder="Catégorie, note, montant..." value="<?=h($q)?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Catégorie</label>
        <select name="category" class="form-select">
          <option value="">Toutes les catégories</option>
          <?php foreach($categories as $cat): ?>
            <option value="<?=intval($cat['id'])?>" <?=$category_filter == $cat['id'] ? 'selected' : ''?>>
              <?=h($cat['name'])?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">Date début</label>
        <input type="date" name="date_from" class="form-control" value="<?=h($date_from)?>">
      </div>
      <div class="col-md-2">
        <label class="form-label">Date fin</label>
        <input type="date" name="date_to" class="form-control" value="<?=h($date_to)?>">
      </div>
      <div class="col-md-2 d-flex align-items-end">
        <button type="submit" class="btn btn-light w-100 me-2">
          <i class="bi bi-search"></i> Filtrer
        </button>
        <a href="list.php" class="btn btn-outline-light" title="Réinitialiser">
          <i class="bi bi-arrow-clockwise"></i>
        </a>
      </div>
    </div>
  </form>
</div>

<div class="row mb-4">
  <div class="col-md-4">
    <div class="stats-card">
      <div class="label">Total des Dépenses</div>
      <h3><?=number_format($total_amount, 2, ',', '')?> DA</h3>
      <div class="mt-2"><i class="bi bi-cash-stack"></i> <?=count($expenses)?> dépense(s)</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stats-card" style="background: linear-gradient(135deg, #89b5d6 0%, #a0c4e0 100%);">
      <div class="label">Moyenne</div>
      <h3><?=count($expenses) > 0 ? number_format($total_amount / count($expenses), 2, ',', '') : '0,00'?> DA</h3>
      <div class="mt-2"><i class="bi bi-graph-up"></i> Par dépense</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stats-card" style="background: linear-gradient(135deg, #b8d4a8 0%, #c9e0b8 100%);">
      <div class="label">Catégories</div>
      <h3><?=count(array_unique(array_column($expenses, 'category_id')))?></h3>
      <div class="mt-2"><i class="bi bi-tags"></i> Différentes</div>
    </div>
  </div>
</div>

<div class="table-container">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="m-0"><i class="bi bi-list-ul"></i> Liste des Dépenses</h5>
    <div class="text-muted">
      <i class="bi bi-filter-circle"></i> <?=count($expenses)?> résultat(s)
    </div>
  </div>
  
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th style="width: 60px;">#</th>
          <th style="width: 120px;">Date</th>
          <th style="width: 180px;">Catégorie</th>
          <th style="width: 180px;" class="text-end">Montant</th>
          <th>Note</th>
          <th style="width: 150px;">Enregistré</th>
          <th style="width: 120px;" class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($expenses)): ?>
          <tr>
            <td colspan="7">
              <div class="empty-state">
                <i class="bi bi-inbox"></i>
                <h5>Aucune dépense trouvée</h5>
                <p>Aucune dépense ne correspond à vos critères de recherche.</p>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach($expenses as $e): ?>
          <tr>
            <td><strong><?=intval($e['id'])?></strong></td>
            <td>
              <i class="bi bi-calendar3"></i> 
              <?=date('d/m/Y', strtotime($e['expense_date']))?>
            </td>
            <td>
              <?php if($e['category_name']): ?>
                <span class="badge-category bg-primary"><?=h($e['category_name'])?></span>
              <?php else: ?>
                <span class="badge-category bg-secondary">Non catégorisé</span>
              <?php endif; ?>
            </td>
            <td class="text-end">
              <span class="amount-badge"><?=number_format((float)$e['amount'], 2, ',', '')?> DA</span>
            </td>
            <td>
              <?php
                $note = $e['note'] ?? '';
                echo $note ? h(mb_strimwidth($note, 0, 60, '...')) : '<span class="text-muted">-</span>';
              ?>
            </td>
            <td>
              <small class="text-muted">
                <i class="bi bi-clock"></i> 
                <?=date('d/m/Y H:i', strtotime($e['created_at']))?>
              </small>
            </td>
            <td class="text-center">
              <button class="btn btn-sm btn-warning btn-action me-1" 
                      onclick="editExpense(<?=intval($e['id'])?>)"
                      title="Modifier">
                <i class="bi bi-pencil"></i>
              </button>
              <a class="btn btn-sm btn-danger btn-action" 
                 href="<?=h(BASE_URL . 'expenses/delete.php?id=' . intval($e['id']))?>" 
                 onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette dépense ?')"
                 title="Supprimer">
                <i class="bi bi-trash"></i>
              </a>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal de modification -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 15px; border: none; overflow: hidden;">
      <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
        <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Modifier la Dépense</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="editForm">
        <div class="modal-body" style="padding: 25px;">
          <input type="hidden" id="edit_id" name="id">
          
          <div class="mb-3">
            <label class="form-label fw-bold">Date de la dépense *</label>
            <input type="date" class="form-control" id="edit_expense_date" name="expense_date" required>
          </div>
          
          <div class="mb-3">
            <label class="form-label fw-bold">Catégorie</label>
            <select class="form-select" id="edit_category_id" name="category_id">
              <option value="">Non catégorisé</option>
              <?php foreach($categories as $cat): ?>
                <option value="<?=intval($cat['id'])?>"><?=h($cat['name'])?></option>
              <?php endforeach; ?>
            </select>
          </div>
          
          <div class="mb-3">
            <label class="form-label fw-bold">Montant (DA) *</label>
            <input type="number" step="0.01" class="form-control" id="edit_amount" name="amount" required min="0.01">
          </div>
          
          <div class="mb-3">
            <label class="form-label fw-bold">Note / Description</label>
            <textarea class="form-control" id="edit_note" name="note" rows="3" placeholder="Description de la dépense..."></textarea>
          </div>
          
          <div id="editMessage"></div>
        </div>
        <div class="modal-footer" style="border: none; padding: 20px 25px;">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="bi bi-x-circle"></i> Annuler
          </button>
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-circle"></i> Enregistrer
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Stocker les données des dépenses pour modification rapide
const expensesData = <?=json_encode($expenses)?>;

function editExpense(id) {
  const expense = expensesData.find(e => e.id == id);
  if (!expense) {
    alert('Dépense introuvable');
    return;
  }
  
  // Remplir le formulaire
  document.getElementById('edit_id').value = expense.id;
  document.getElementById('edit_expense_date').value = expense.expense_date;
  document.getElementById('edit_category_id').value = expense.category_id || '';
  document.getElementById('edit_amount').value = expense.amount;
  document.getElementById('edit_note').value = expense.note || '';
  
  // Réinitialiser le message
  document.getElementById('editMessage').innerHTML = '';
  
  // Ouvrir le modal
  const modal = new bootstrap.Modal(document.getElementById('editModal'));
  modal.show();
}

document.getElementById('editForm').addEventListener('submit', function(e) {
  e.preventDefault();
  
  const formData = new FormData(this);
  const submitBtn = this.querySelector('button[type="submit"]');
  const messageDiv = document.getElementById('editMessage');
  
  // Désactiver le bouton
  submitBtn.disabled = true;
  submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Enregistrement...';
  
  fetch('<?=BASE_URL?>expenses/ajax_update.php', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      // Afficher le message de succès
      messageDiv.innerHTML = `
        <div class="alert alert-success">
          <i class="bi bi-check-circle"></i> ${data.message}
        </div>
      `;
      
      // Recharger la page après 1 seconde
      setTimeout(() => {
        location.reload();
      }, 1000);
    } else {
      // Afficher l'erreur
      messageDiv.innerHTML = `
        <div class="alert alert-danger">
          <i class="bi bi-exclamation-triangle"></i> ${data.message}
        </div>
      `;
      submitBtn.disabled = false;
      submitBtn.innerHTML = '<i class="bi bi-check-circle"></i> Enregistrer';
    }
  })
  .catch(error => {
    messageDiv.innerHTML = `
      <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle"></i> Erreur de connexion
      </div>
    `;
    submitBtn.disabled = false;
    submitBtn.innerHTML = '<i class="bi bi-check-circle"></i> Enregistrer';
  });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>