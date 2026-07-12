<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

// Get employees list
$employees = $pdo->query('SELECT id, name FROM employees ORDER BY name')->fetchAll();

$errors = [];
$employee_id = null;
$employee_name = '';
$amount = '';
$payment_date = date('Y-m-d');
$note = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = (isset($_POST['employee_id']) && $_POST['employee_id'] !== '') ? intval($_POST['employee_id']) : null;
    $employee_name = trim($_POST['employee_name'] ?? '');
    $amount = trim($_POST['amount'] ?? '');
    $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
    $note = trim($_POST['note'] ?? '');

    // If employee selected from dropdown, use that name
    if ($employee_id !== null) {
        $emp_stmt = $pdo->prepare('SELECT name FROM employees WHERE id = ?');
        $emp_stmt->execute([$employee_id]);
        $emp_row = $emp_stmt->fetch();
        if ($emp_row) {
            $employee_name = $emp_row['name'];
        }
    }

    // Validate
    if ($employee_name === '') {
        $errors[] = 'Nom de l\'employé requis';
    }

    // Normalize amount
    $a = str_replace(' ', '', $amount);
    $a = str_replace(',', '.', $a);
    if ($a === '' || !is_numeric($a)) {
        $errors[] = 'Montant invalide';
    } else {
        $amount_val = number_format((float)$a, 2, '.', '');
    }

    // Validate date
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $payment_date)) {
        $payment_date = date('Y-m-d');
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO employee_salaries (employee_id, employee_name, amount, payment_date, note, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
        $stmt->execute([$employee_id, $employee_name, $amount_val, $payment_date, $note ?: null]);
        redirectTo('salaries/list.php');
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>
<h2>Enregistrer un paiement de salaire</h2>

<?php if ($errors): ?>
  <div class="alert alert-danger"><?php foreach($errors as $e) echo '<div>' . h($e) . '</div>'; ?></div>
<?php endif; ?>

<form method="post">
  <div class="mb-3">
    <label class="form-label">Date de paiement</label>
    <input name="payment_date" type="date" class="form-control" value="<?=h($payment_date)?>" required>
  </div>

  <div class="mb-3">
    <label class="form-label">Employé</label>
    <select name="employee_id" id="employee_select" class="form-select">
      <option value="">-- Sélectionner un employé --</option>
      <?php foreach($employees as $emp): ?>
        <option value="<?=intval($emp['id'])?>" <?= ($employee_id !== null && intval($employee_id) === intval($emp['id'])) ? 'selected' : '' ?>>
          <?=h($emp['name'])?>
        </option>
      <?php endforeach; ?>
    </select>
    <div class="form-text">Ou entrez un nom manuellement ci-dessous</div>
  </div>

  <div class="mb-3">
    <label class="form-label">Nom (manuel)</label>
    <input name="employee_name" id="employee_name" class="form-control" value="<?=h($employee_name)?>" placeholder="Si l'employé n'est pas dans la liste">
  </div>

  <div class="mb-3">
    <label class="form-label">Montant (DZD)</label>
    <input name="amount" class="form-control" value="<?=h($amount)?>" placeholder="Ex: 15000,00" required>
  </div>

  <div class="mb-3">
    <label class="form-label">Note</label>
    <textarea name="note" class="form-control" rows="3" placeholder="Semaine du..., bonus, etc."><?=h($note)?></textarea>
  </div>

  <button class="btn btn-primary">Enregistrer</button>
  <a class="btn btn-secondary" href="<?=h(BASE_URL . 'salaries/list.php')?>">Annuler</a>
</form>

<script>
document.getElementById('employee_select').addEventListener('change', function() {
  const selectedText = this.options[this.selectedIndex].text;
  if (this.value) {
    document.getElementById('employee_name').value = selectedText;
  }
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
