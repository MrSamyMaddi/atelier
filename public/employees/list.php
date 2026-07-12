<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

// Récupérer les filtres de date
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

$stmt = $pdo->query('SELECT * FROM employees ORDER BY name');
$employees = $stmt->fetchAll();

// Calculer les statistiques
$total_employees = count($employees);

// Calculer le total des salaires pour chaque employé avec filtres
$salary_sql = 'SELECT employee_id, employee_name, SUM(amount) as total_received, COUNT(*) as payment_count 
               FROM employee_salaries 
               WHERE 1=1';
$salary_params = [];

if ($date_from !== '') {
    $salary_sql .= ' AND payment_date >= :date_from';
    $salary_params[':date_from'] = $date_from;
}

if ($date_to !== '') {
    $salary_sql .= ' AND payment_date <= :date_to';
    $salary_params[':date_to'] = $date_to;
}

$salary_sql .= ' GROUP BY employee_id, employee_name';

$salary_stmt = $pdo->prepare($salary_sql);
$salary_stmt->execute($salary_params);
$salary_data = $salary_stmt->fetchAll(PDO::FETCH_ASSOC);

// Créer un tableau associatif pour accès rapide
$salaries_by_employee = [];
foreach ($salary_data as $row) {
    if ($row['employee_id']) {
        $salaries_by_employee[$row['employee_id']] = $row;
    }
}

// Calculer le total général
$total_paid = array_sum(array_column($salary_data, 'total_received'));

require_once __DIR__ . '/../../includes/header.php';
?>

<style>
.page-header {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  border-radius: 15px;
  padding: 25px;
  margin-bottom: 25px;
  box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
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
  font-size: 2.5rem;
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
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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

.employee-badge {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  padding: 8px 15px;
  border-radius: 20px;
  font-weight: bold;
  font-size: 1rem;
}

.role-badge {
  background-color: #e9ecef;
  color: #495057;
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 0.85rem;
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
      <h2 class="m-0"><i class="bi bi-people"></i> Gestion des Employés</h2>
      <p class="m-0 mt-2" style="opacity: 0.9;">Gérez votre équipe et leurs salaires</p>
    </div>
    <div>
      <a href="<?=h(BASE_URL . 'salaries/list.php')?>" class="btn btn-outline-light btn-action me-2">
        <i class="bi bi-wallet2"></i> Salaires
      </a>
      <button type="button" class="btn btn-light btn-action" onclick="openAddModal()">
        <i class="bi bi-plus-circle"></i> Nouvel Employé
      </button>
    </div>
  </div>
</div>

<div class="row mb-4">
  <div class="col-md-4">
    <div class="stats-card">
      <div class="label">Total Employés</div>
      <h3><?=$total_employees?></h3>
      <div class="mt-2"><i class="bi bi-people"></i> Membres de l'équipe</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stats-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
      <div class="label">Paiements</div>
      <h3>
        <?php
          $salary_count = $pdo->query('SELECT COUNT(*) FROM employee_salaries')->fetchColumn();
          echo intval($salary_count);
        ?>
      </h3>
      <div class="mt-2"><i class="bi bi-wallet2"></i> Effectués</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stats-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
      <div class="label">Total Payé<?=$date_from || $date_to ? ' (Filtré)' : ''?></div>
      <h3><?=number_format($total_paid, 2, ',', '')?> DA</h3>
      <div class="mt-2"><i class="bi bi-cash-stack"></i> Salaires versés</div>
    </div>
  </div>
</div>

<!-- Filtres de date -->
<div class="card mb-4">
  <div class="card-body">
    <h5 class="card-title mb-3"><i class="bi bi-funnel"></i> Filtrer les salaires par période</h5>
    <form method="get" class="row g-3">
      <div class="col-md-4">
        <label class="form-label">Date de début</label>
        <input type="date" name="date_from" class="form-control" value="<?=h($date_from)?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Date de fin</label>
        <input type="date" name="date_to" class="form-control" value="<?=h($date_to)?>">
      </div>
      <div class="col-md-4 d-flex align-items-end">
        <button type="submit" class="btn btn-primary me-2">
          <i class="bi bi-search"></i> Filtrer
        </button>
        <a href="list.php" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-clockwise"></i> Réinitialiser
        </a>
      </div>
    </form>
  </div>
</div>

<div class="table-container">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="m-0"><i class="bi bi-list-ul"></i> Liste des Employés</h5>
    <div class="text-muted">
      <i class="bi bi-filter-circle"></i> <?=$total_employees?> employé(s)
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th style="width: 60px;">#</th>
          <th style="width: 200px;">Nom</th>
          <th style="width: 150px;">Rôle</th>
          <th style="width: 180px;" class="text-end">Total Reçu<?=$date_from || $date_to ? ' (Filtré)' : ''?></th>
          <th style="width: 100px;" class="text-center">Paiements</th>
          <th style="width: 150px;">Date de création</th>
          <th style="width: 180px;" class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($employees)): ?>
          <tr>
            <td colspan="7">
              <div class="empty-state">
                <i class="bi bi-person-x"></i>
                <h5>Aucun employé enregistré</h5>
                <p>Commencez par ajouter votre premier employé</p>
                <button class="btn btn-primary mt-3" onclick="openAddModal()">
                  <i class="bi bi-plus-circle"></i> Ajouter un employé
                </button>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach($employees as $e): 
            $emp_salary = $salaries_by_employee[$e['id']] ?? null;
            $total_received = $emp_salary ? floatval($emp_salary['total_received']) : 0;
            $payment_count = $emp_salary ? intval($emp_salary['payment_count']) : 0;
          ?>
          <tr>
            <td><strong><?=intval($e['id'])?></strong></td>
            <td>
              <span class="employee-badge">
                <i class="bi bi-person"></i> <?=h($e['name'])?>
              </span>
            </td>
            <td>
              <?php if($e['role']): ?>
                <span class="role-badge"><?=h($e['role'])?></span>
              <?php else: ?>
                <span class="text-muted">-</span>
              <?php endif; ?>
            </td>
            <td class="text-end">
              <?php if($total_received > 0): ?>
                <strong style="color: #28a745; font-size: 1.1rem;">
                  <?=number_format($total_received, 2, ',', '')?> DA
                </strong>
              <?php else: ?>
                <span class="text-muted">0,00 DA</span>
              <?php endif; ?>
            </td>
            <td class="text-center">
              <?php if($payment_count > 0): ?>
                <span class="badge bg-info"><?=$payment_count?></span>
              <?php else: ?>
                <span class="text-muted">-</span>
              <?php endif; ?>
            </td>
            <td>
              <small class="text-muted">
                <i class="bi bi-clock"></i> 
                <?=date('d/m/Y H:i', strtotime($e['created_at']))?>
              </small>
            </td>
            <td class="text-center">
              <button class="btn btn-sm btn-info btn-action me-1" 
                      onclick="openAddSalaryModal(<?=intval($e['id'])?>, '<?=htmlspecialchars($e['name'], ENT_QUOTES)?>')"
                      title="Ajouter un salaire">
                <i class="bi bi-cash"></i>
              </button>
              <button class="btn btn-sm btn-warning btn-action me-1" 
                      onclick="openEditModal(<?=intval($e['id'])?>)"
                      title="Modifier">
                <i class="bi bi-pencil"></i>
              </button>
              <button class="btn btn-sm btn-danger btn-action" 
                      onclick="deleteEmployee(<?=intval($e['id'])?>)"
                      title="Supprimer">
                <i class="bi bi-trash"></i>
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal d'ajout d'employé -->
<div class="modal fade" id="addModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 15px; border: none;">
      <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
        <h5 class="modal-title"><i class="bi bi-person-plus"></i> Ajouter un Employé</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="addForm">
        <div class="modal-body" style="padding: 25px;">
          <div class="mb-3">
            <label class="form-label fw-bold">
              <i class="bi bi-person"></i> Nom complet *
            </label>
            <input type="text" class="form-control form-control-lg" name="name" required 
                   placeholder="Ex: Ahmed Benali" maxlength="191">
          </div>
          
          <div class="mb-3">
            <label class="form-label fw-bold">
              <i class="bi bi-briefcase"></i> Rôle / Fonction
            </label>
            <input type="text" class="form-control" name="role" 
                   placeholder="Ex: Mécanicien, Chef d'atelier..." maxlength="191">
            <small class="text-muted">Optionnel</small>
          </div>
          
          <div id="addMessage"></div>
        </div>
        <div class="modal-footer" style="border: none; padding: 20px 25px;">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="bi bi-x-circle"></i> Annuler
          </button>
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-circle"></i> Ajouter
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal de modification d'employé -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 15px; border: none;">
      <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
        <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Modifier l'Employé</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="editForm">
        <div class="modal-body" style="padding: 25px;">
          <input type="hidden" id="edit_id" name="id">
          
          <div class="mb-3">
            <label class="form-label fw-bold">
              <i class="bi bi-person"></i> Nom complet *
            </label>
            <input type="text" class="form-control form-control-lg" id="edit_name" name="name" required maxlength="191">
          </div>
          
          <div class="mb-3">
            <label class="form-label fw-bold">
              <i class="bi bi-briefcase"></i> Rôle / Fonction
            </label>
            <input type="text" class="form-control" id="edit_role" name="role" maxlength="191">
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

<!-- Modal d'ajout de salaire -->
<div class="modal fade" id="addSalaryModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 15px; border: none;">
      <div class="modal-header" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; border: none;">
        <h5 class="modal-title"><i class="bi bi-cash-stack"></i> Ajouter un Salaire</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="addSalaryForm">
        <div class="modal-body" style="padding: 25px;">
          <input type="hidden" id="salary_employee_id" name="employee_id">
          <input type="hidden" id="salary_employee_name" name="employee_name">
          
          <div class="alert alert-info">
            <i class="bi bi-person"></i> Employé: <strong id="salary_display_name"></strong>
          </div>
          
          <div class="mb-3">
            <label class="form-label fw-bold">
              <i class="bi bi-calendar3"></i> Date de paiement *
            </label>
            <input type="date" class="form-control" name="payment_date" id="salary_payment_date" required>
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

<script>
// Stocker les données des employés
const employeesData = <?=json_encode($employees)?>;

function openAddModal() {
  document.getElementById('addForm').reset();
  document.getElementById('addMessage').innerHTML = '';
  const modal = new bootstrap.Modal(document.getElementById('addModal'));
  modal.show();
}

function openEditModal(id) {
  const employee = employeesData.find(e => e.id == id);
  if (!employee) {
    alert('Employé introuvable');
    return;
  }
  
  document.getElementById('edit_id').value = employee.id;
  document.getElementById('edit_name').value = employee.name;
  document.getElementById('edit_role').value = employee.role || '';
  document.getElementById('editMessage').innerHTML = '';
  
  const modal = new bootstrap.Modal(document.getElementById('editModal'));
  modal.show();
}

function openAddSalaryModal(id, name) {
  document.getElementById('salary_employee_id').value = id;
  document.getElementById('salary_employee_name').value = name;
  document.getElementById('salary_display_name').textContent = name;
  document.getElementById('salary_payment_date').value = new Date().toISOString().split('T')[0];
  document.getElementById('addSalaryForm').reset();
  document.getElementById('salary_employee_id').value = id;
  document.getElementById('salary_employee_name').value = name;
  document.getElementById('salary_payment_date').value = new Date().toISOString().split('T')[0];
  document.getElementById('salaryMessage').innerHTML = '';
  
  const modal = new bootstrap.Modal(document.getElementById('addSalaryModal'));
  modal.show();
}

function deleteEmployee(id) {
  if (!confirm('Êtes-vous sûr de vouloir supprimer cet employé ? Cette action est irréversible.')) {
    return;
  }
  
  const formData = new FormData();
  formData.append('id', id);
  
  fetch('<?=BASE_URL?>employees/ajax_delete.php', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      location.reload();
    } else {
      alert(data.message);
    }
  })
  .catch(error => {
    alert('Erreur de connexion');
  });
}

// Gestion de l'ajout
document.getElementById('addForm').addEventListener('submit', function(e) {
  e.preventDefault();
  
  const formData = new FormData(this);
  const submitBtn = this.querySelector('button[type="submit"]');
  const messageDiv = document.getElementById('addMessage');
  
  submitBtn.disabled = true;
  submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Ajout...';
  
  fetch('<?=BASE_URL?>employees/ajax_add.php', {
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
      submitBtn.innerHTML = '<i class="bi bi-check-circle"></i> Ajouter';
    }
  })
  .catch(error => {
    messageDiv.innerHTML = `
      <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle"></i> Erreur de connexion
      </div>
    `;
    submitBtn.disabled = false;
    submitBtn.innerHTML = '<i class="bi bi-check-circle"></i> Ajouter';
  });
});

// Gestion de la modification
document.getElementById('editForm').addEventListener('submit', function(e) {
  e.preventDefault();
  
  const formData = new FormData(this);
  const submitBtn = this.querySelector('button[type="submit"]');
  const messageDiv = document.getElementById('editMessage');
  
  submitBtn.disabled = true;
  submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Enregistrement...';
  
  fetch('<?=BASE_URL?>employees/ajax_update.php', {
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
      setTimeout(() => location.reload(), 1500);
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
