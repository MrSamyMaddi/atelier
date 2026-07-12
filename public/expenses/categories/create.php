<?php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_login();

$name = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    if ($name === '') $errors[] = 'Nom requis';
    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO expenses_categories (name) VALUES (?)');
        try {
            $stmt->execute([$name]);
            redirectTo('expenses/categories/list.php');
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) { // duplicate
                $errors[] = 'Cette catégorie existe déjà.';
            } else {
                $errors[] = 'Erreur BDD : ' . $e->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/../../../includes/header.php';
?>
<h2>Ajouter une catégorie</h2>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach($errors as $e) echo '<div>' . h($e) . '</div>'; ?></div><?php endif; ?>
<form method="post">
  <div class="mb-3">
    <label class="form-label">Nom</label>
    <input name="name" class="form-control" value="<?=h($name)?>" required>
  </div>
  <button class="btn btn-success">Enregistrer</button>
  <a class="btn btn-secondary" href="<?=h(BASE_URL . 'expenses/categories/list.php')?>">Annuler</a>
</form>
<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>