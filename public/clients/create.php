<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($name === '') $errors[] = 'Nom requis';
    if (empty($errors)) {
      $stmt = $pdo->prepare('INSERT INTO clients (name, phone, email, address, created_at) VALUES (?, ?, ?, ?, NOW())');
      $stmt->execute([$name, $phone, $email, $_POST['address'] ?? null]);
      redirectTo('clients/list.php');
    }
}
require_once __DIR__ . '/../../includes/header.php';
?>
<h2>Ajouter client</h2>
<?php if($errors): ?><div class="alert alert-danger"><?php foreach($errors as $e) echo "<div>".htmlspecialchars($e)."</div>"; ?></div><?php endif; ?>
<form method="post">
  <div class="mb-3"><label class="form-label">Nom</label><input name="name" class="form-control" required></div>
  <div class="mb-3"><label class="form-label">Téléphone</label><input name="phone" class="form-control"></div>
  <div class="mb-3"><label class="form-label">Email</label><input name="email" class="form-control" type="email"></div>
  <div class="mb-3"><label class="form-label">Adresse</label><textarea name="address" class="form-control"></textarea></div>
  <button class="btn btn-success">Enregistrer</button>
  <a class="btn btn-secondary" href="<?=htmlspecialchars(BASE_URL . 'clients/list.php')?>">Annuler</a>
</form>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>