<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

// Ensure table exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS employee_salaries (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        employee_id INT UNSIGNED NULL,
        employee_name VARCHAR(191) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        payment_date DATE NOT NULL,
        note TEXT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX(employee_id),
        INDEX(payment_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {
    // Ignore
}

// Récupérer les filtres
$employee_filter = $_GET['employee'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Construction de la requête avec filtres
$sql = 'SELECT * FROM employee_salaries WHERE 1=1';
$params = [];

if ($employee_filter !== '') {
    $sql .= ' AND employee_name LIKE :employee';
    $params[':employee'] = '%' . $employee_filter . '%';
}

if ($date_from !== '') {
    $sql .= ' AND payment_date >= :date_from';
    $params[':date_from'] = $date_from;
}

if ($date_to !== '') {
    $sql .= ' AND payment_date <= :date_to';
    $params[':date_to'] = $date_to;
}

$sql .= ' ORDER BY payment_date DESC, created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$salaries = $stmt->fetchAll();

// Calculer les totaux
$total_amount = array_sum(array_column($salaries, 'amount'));

// Get employees list for dropdown
$employees = $pdo->query('SELECT id, name FROM employees ORDER BY name')->fetchAll();

// Statistiques
$total_all = $pdo->query('SELECT IFNULL(SUM(amount),0) FROM employee_salaries')->fetchColumn();
$stmt_month = $pdo->query('SELECT IFNULL(SUM(amount),0) FROM employee_salaries WHERE YEAR(payment_date) = YEAR(CURDATE()) AND MONTH(payment_date) = MONTH(CURDATE())');
$total_month = $stmt_month->fetchColumn();
$stmt_week = $pdo->query('SELECT IFNULL(SUM(amount),0) FROM employee_salaries WHERE YEARWEEK(payment_date, 1) = YEARWEEK(CURDATE(), 1)');
$total_week = $stmt_week->fetchColumn();

require_once __DIR__ . '/../../includes/header.php';
?>

<style>
.page-header {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  color: white;
  border-radius: 15px;
  padding: 25px;
  margin-bottom: 25px;
  box-shadow: 0 10px 30px rgba(79, 172, 254, 0.3);
}

.filter-card {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  border-radius: 15px;
  padding: 25px;
  margin-bottom: 25px;
  box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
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

.stats-card {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  color: white;
  border-radius: 15px;
  padding: 20px;
  margin-bottom: 20px;
  box-shadow: 0 10px 30px rgba(245, 87, 108, 0.3);
}

.stats-card h3 {
  font-size: 2rem;
  font-weight: bold;
  margin: 0;
}

.stats-card .label {
  font-size: 0.9rem;
  opacity: 0.9;
  text-transform: uppercase;
  letter-spacing: 1px;
}

.table-container {
  background: white;
  border-radius: 15px;
  padding: 20px;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
}

.table thead {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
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
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
}

.table tbody td {
  padding: 15px;
  vertical-align: middle;
}

.amount-badge {
  background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
  color: white;
  padding: 8px 15px;
  border-radius: 20px;
  font-weight: bold;
  font-size: 1rem;
}

.btn-action {
  border-radius: 8px;
  padding: 6px 15px;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-action:hover {
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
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
      <h2 class="m-0"><i class="bi bi-wallet2"></i> Gestion des Salaires</h2>
      <p class="m-0 mt-2" style="opacity: 0.9;">Suivez les paiements des employés</p>
    </div>
    <div>
      <a href="<?=h(BASE_URL . 'employees/list.php')?>" class="btn btn-outline-light btn-action me-2">
        <i class="bi bi-people"></i> Employés
      </a>
      <button type="button" class="btn btn-light btn-action" onclick="openAddSalaryModal()">
        <i class="bi bi-plus-circle"></i> Nouveau Paiement
      </button>
    </div>
  </div>
</div>

<div class="row mb-4">
  <div class="col-md-4">
    <div class="stats-card">
      <div class="label">Total Payé</div>
      <h3><?=number_format((float)$total_all, 2, ',', '')?> DA</h3>
      <div class="mt-2"><i class="bi bi-cash-stack"></i> Tout temps</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stats-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
      <div class="label">Ce Mois</div>
      <h3><?=number_format((float)$total_month, 2, ',', '')?> DA</h3>
      <div class="mt-2"><i class="bi bi-calendar-month"></i> Mois en cours</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stats-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
      <div class="label">Cette Semaine</div>
      <h3><?=number_format((float)$total_week, 2, ',', '')?> DA</h3>
      <div class="mt-2"><i class="bi bi-calendar-week"></i> Semaine en cours</div>
    </div>
  </div>
</div>

<div class="filter-card">
  <h5 class="mb-4"><i class="bi bi-funnel"></i> Filtres de Recherche</h5>
  <form method="get" id="filterForm">
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label">Employé</label>
        <input type="text" name="employee" class="form-control" placeholder="Nom de l'employé..." value="<?=h($employee_filter)?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Date début</label>
        <input type="date" name="date_from" class="form-control" value="<?=h($date_from)?>">
      </div>
      <div class="col-md-3">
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

<div class="table-container">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="m-0"><i class="bi bi-list-ul"></i> Liste des Paiements</h5>
    <div class="text-muted">
      <i class="bi bi-filter-circle"></i> <?=count($salaries)?> paiement(s) | 
      <strong><?=number_format($total_amount, 2, ',', '')?> DA</strong>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>#</th>
          <th>Date de paiement</th>
          <th>Employé</th>
          <th class="text-end">Montant</th>
          <th>Note</th>
          <th>Enregistré</th>
          <th class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($salaries)): ?>
          <tr>
            <td colspan="7">
              <div class="empty-state">
                <i class="bi bi-wallet"></i>
                <h5>Aucun paiement enregistré</h5>
                <p>Commencez par enregistrer un paiement de salaire</p>
                <button class="btn btn-primary mt-3" onclick="openAddSalaryModal()">
                  <i class="bi bi-plus-circle"></i> Nouveau Paiement
                </button>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach($salaries as $s): ?>
          <tr>
            <td><strong><?=intval($s['id'])?></strong></td>
            <td>
              <i class="bi bi-calendar3"></i> 
              <?=date('d/m/Y', strtotime($s['payment_date']))?>
            </td>
            <td>
              <i class="bi bi-person"></i> 
              <strong><?=h($s['employee_name'])?></strong>
            </td>
            <td class="text-end">
              <span class="amount-badge"><?=number_format((float)$s['amount'], 2, ',', '')?> DA</span>
            </td>
            <td>
              <?php
                $note = $s['note'] ?: '';
                echo $note ? h(mb_strimwidth($note, 0, 60, '...')) : '<span class="text-muted">-</span>';
              ?>
            </td>
            <td>
              <small class="text-muted">
                <i class="bi bi-clock"></i> 
                <?=date('d/m/Y H:i', strtotime($s['created_at']))?>
              </small>
            </td>
            <td class="text-center">
              <button class="btn btn-sm btn-warning btn-action me-1" 
                      onclick="editSalary(<?=intval($s['id'])?>)"
                      title="Modifier">
                <i class="bi bi-pencil"></i>
              </button>
              <a class="btn btn-sm btn-danger btn-action" 
                 href="<?=h(BASE_URL . 'salaries/delete.php?id=' . intval($s['id']))?>" 
                 onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce paiement ?')"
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

<!-- Modal d'ajout de salaire -->
<div class="modal fade" id="addSalaryModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 15px; border: none;">
      <div class="modal-header" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; border: none;">
        <h5 class="modal-title"><i class="bi bi-cash-stack"></i> Enregistrer un Paiement</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="addSalaryForm">
        <div class="modal-body" style="padding: 25px;">
          <div class="mb-3">
            <label class="form-label fw-bold">
              <i class="bi bi-calendar3"></i> Date de paiement *
            </label>
            <input type="date" class="form-control" name="payment_date" id="payment_date" required>
          </div>
          
          <div class="mb-3">
            <label class="form-label fw-bold">
              <i class="bi bi-person"></i> Employé *
            </label>
            <select name="employee_id" id="employee_select" class="form-select">
              <option value="">-- Sélectionner un employé --</option>
              <?php foreach($employees as $emp): ?>
                <option value="<?=intval($emp['id'])?>"><?=h($emp['name'])?></option>
              <?php endforeach; ?>
            </select>
            <small class="text-muted">Ou entrez un nom manuellement ci-dessous</small>
          </div>

          <div class="mb-3">
            <label class="form-label fw-bold">Nom (manuel)</label>
            <input name="employee_name" id="employee_name" class="form-control" 
                   placeholder="Si l'employé n'est pas dans la liste" maxlength="191">
          </div>
          
          <div class="mb-3">
            <label class="form-label fw-bold">
              <i class="bi bi-cash"></i> Montant (DA) *
            </label>
            <input type="number" step="0.01" class="form-control form-control-lg" name="amount" required min="0.01"
                   placeholder="Ex: 50000">
          </div>
          
          <div class="mb-3">
            <label class="form-label fw-bold">
              <i class="bi bi-journal-text"></i> Note / Commentaire
            </label>
            <textarea class="form-control" name="note" rows="3" 
                      placeholder="Ex: Salaire du mois de janvier, Prime exceptionnelle..."></textarea>
          </div>
          
          <div id="salaryMessage"></div>
        </div>
        <div class="modal-footer" style="border: none; padding: 20px 25px;">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="bi bi-x-circle"></i> Annuler
          </button>
          <button type="submit" class="btn btn-success">
            <i class="bi bi-check-circle"></i> Enregistrer
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal de modification de salaire -->
<div class="modal fade" id="editSalaryModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 15px; border: none;">
      <div class="modal-header" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; border: none;">
        <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Modifier le Paiement</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="editSalaryForm">
        <div class="modal-body" style="padding: 25px;">
          <input type="hidden" id="edit_salary_id" name="id">
          
          <div class="mb-3">
            <label class="form-label fw-bold">
              <i class="bi bi-calendar3"></i> Date de paiement *
            </label>
            <input type="date" class="form-control" name="payment_date" id="edit_payment_date" required>
          </div>
          
          <div class="mb-3">
            <label class="form-label fw-bold">
              <i class="bi bi-person"></i> Employé *
            </label>
            <select name="employee_id" id="edit_employee_select" class="form-select">
              <option value="">-- Sélectionner un employé --</option>
              <?php foreach($employees as $emp): ?>
                <option value="<?=intval($emp['id'])?>"><?=h($emp['name'])?></option>
              <?php endforeach; ?>
            </select>
            <small class="text-muted">Ou entrez un nom manuellement ci-dessous</small>
          </div>

          <div class="mb-3">
            <label class="form-label fw-bold">Nom (manuel)</label>
            <input name="employee_name" id="edit_employee_name" class="form-control" 
                   placeholder="Si l'employé n'est pas dans la liste" maxlength="191">
          </div>
          
          <div class="mb-3">
            <label class="form-label fw-bold">
              <i class="bi bi-cash"></i> Montant (DA) *
            </label>
            <input type="number" step="0.01" class="form-control form-control-lg" name="amount" id="edit_amount" required min="0.01"
                   placeholder="Ex: 50000">
          </div>
          
          <div class="mb-3">
            <label class="form-label fw-bold">
              <i class="bi bi-journal-text"></i> Note / Commentaire
            </label>
            <textarea class="form-control" name="note" id="edit_note" rows="3" 
                      placeholder="Ex: Salaire du mois de janvier, Prime exceptionnelle..."></textarea>
          </div>
          
          <div id="editSalaryMessage"></div>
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
// Stocker les données des salaires pour modification rapide
const salariesData = <?=json_encode($salaries)?>;

function editSalary(id) {
  const salary = salariesData.find(s => s.id == id);
  if (!salary) {
    alert('Paiement introuvable');
    return;
  }
  
  // Remplir le formulaire
  document.getElementById('edit_salary_id').value = salary.id;
  document.getElementById('edit_payment_date').value = salary.payment_date;
  document.getElementById('edit_employee_select').value = salary.employee_id || '';
  document.getElementById('edit_employee_name').value = salary.employee_name;
  document.getElementById('edit_amount').value = salary.amount;
  document.getElementById('edit_note').value = salary.note || '';
  
  // Réinitialiser le message
  document.getElementById('editSalaryMessage').innerHTML = '';
  
  // Ouvrir le modal
  const modal = new bootstrap.Modal(document.getElementById('editSalaryModal'));
  modal.show();
}

// Remplir automatiquement le nom quand on sélectionne un employé (modal de modification)
document.getElementById('edit_employee_select').addEventListener('change', function() {
  const selectedText = this.options[this.selectedIndex].text;
  if (this.value) {
    document.getElementById('edit_employee_name').value = selectedText;
  }
});

// Gestion de la modification de salaire
document.getElementById('editSalaryForm').addEventListener('submit', function(e) {
  e.preventDefault();
  
  const formData = new FormData(this);
  const submitBtn = this.querySelector('button[type="submit"]');
  const messageDiv = document.getElementById('editSalaryMessage');
  
  submitBtn.disabled = true;
  submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Enregistrement...';
  
  fetch('<?=BASE_URL?>salaries/ajax_update.php', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      messageDiv.innerHTML = `
        <div class="alert alert-success">
          <i class="bi bi-check-circle"></i> ${data.message}
        </div>
      `;
      setTimeout(() => location.reload(), 1000);
    } else {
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

function openAddSalaryModal() {
  document.getElementById('addSalaryForm').reset();
  document.getElementById('payment_date').value = new Date().toISOString().split('T')[0];
  document.getElementById('salaryMessage').innerHTML = '';
  
  const modal = new bootstrap.Modal(document.getElementById('addSalaryModal'));
  modal.show();
}

// Remplir automatiquement le nom quand on sélectionne un employé
document.getElementById('employee_select').addEventListener('change', function() {
  const selectedText = this.options[this.selectedIndex].text;
  if (this.value) {
    document.getElementById('employee_name').value = selectedText;
  }
});

// Gestion de l'ajout de salaire
document.getElementById('addSalaryForm').addEventListener('submit', function(e) {
  e.preventDefault();
  
  const formData = new FormData(this);
  const submitBtn = this.querySelector('button[type="submit"]');
  const messageDiv = document.getElementById('salaryMessage');
  
  submitBtn.disabled = true;
  submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Enregistrement...';
  
  fetch('<?=BASE_URL?>salaries/ajax_add.php', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      messageDiv.innerHTML = `
        <div class="alert alert-success">
          <i class="bi bi-check-circle"></i> ${data.message}
        </div>
      `;
      setTimeout(() => location.reload(), 1000);
    } else {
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
    searchInput.focus();
  });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
