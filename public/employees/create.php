<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$id = isset($_GET['id']) ? intval($_GET['id']) : null;
$errors = [];
$name = '';
$role = '';
$default_percent = '0.00';

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM employees WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $name = $row['name'];
        $role = $row['role'];
        $default_percent = $row['default_percent'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $dp = str_replace(',', '.', trim($_POST['default_percent'] ?? '0'));
    if ($name === '') $errors[] = 'Nom requis.';
    if (!is_numeric($dp)) $errors[] = 'Pourcentage invalide.';
    else $default_percent = number_format((float)$dp, 2, '.', '');

    $created_at_input = trim($_POST['created_at'] ?? '');
    $created_at = null;
    if ($created_at_input !== '') {
      $t = strtotime($created_at_input);
      if ($t !== false) $created_at = date('Y-m-d H:i:s', $t);
    }

    if (empty($errors)) {
      if ($id) {
        if ($created_at !== null) {
          $stmt = $pdo->prepare('UPDATE employees SET name = ?, role = ?, default_percent = ?, created_at = ? WHERE id = ?');
          $stmt->execute([$name, $role, $default_percent, $created_at, $id]);
        } else {
          $stmt = $pdo->prepare('UPDATE employees SET name = ?, role = ?, default_percent = ? WHERE id = ?');
          $stmt->execute([$name, $role, $default_percent, $id]);
        }
      } else {
        $stmt = $pdo->prepare('INSERT INTO employees (name, role, default_percent, created_at) VALUES (?, ?, ?, NOW())');
        $stmt->execute([$name, $role, $default_percent]);
        $id = $pdo->lastInsertId();
      }
        redirectTo('employees/list.php');
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>
<h2><?= $id ? 'Modifier employé' : 'Ajouter employé' ?></h2>

<?php if ($errors): ?><div class="alert alert-danger"><?php foreach($errors as $e) echo '<div>' . h($e) . '</div>'; ?></div><?php endif; ?>

<form method="post">
  <div class="mb-3">
    <label class="form-label">Nom</label>
    <input name="name" class="form-control" value="<?=h($name)?>">
  </div>
  <div class="mb-3">
    <label class="form-label">Rôle</label>
    <input name="role" class="form-control" value="<?=h($role)?>">
  </div>
  <div class="mb-3">
    <label class="form-label">Pourcentage par défaut (%)</label>
    <input name="default_percent" class="form-control" value="<?=h($default_percent)?>">
    <div class="form-text">Pourcentage appliqué automatiquement lors d'une assignation si non spécifié.</div>
  </div>
  <?php if ($id): ?>
  <div class="mb-3">
    <label class="form-label">Date (création)</label>
    <input name="created_at" type="datetime-local" class="form-control" value="<?= isset($row['created_at']) ? date('Y-m-d\\TH:i', strtotime($row['created_at'])) : '' ?>">
    <div class="form-text">Modifier la date de création si besoin.</div>
  </div>
  <?php endif; ?>
  <button class="btn btn-primary"><?= $id ? 'Enregistrer' : 'Ajouter' ?></button>
  <a class="btn btn-secondary" href="<?=h(BASE_URL . 'employees/list.php')?>">Annuler</a>
</form>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
