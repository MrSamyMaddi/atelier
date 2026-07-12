<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$categories = $pdo->query('SELECT id, name FROM expenses_categories ORDER BY name')->fetchAll();

$errors = [];
$category_id = null;
$note = '';
$amount = '';
$expense_date = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = (isset($_POST['category_id']) && $_POST['category_id'] !== '') ? intval($_POST['category_id']) : null;
    $note = trim($_POST['note'] ?? '');
    $amount = trim($_POST['amount'] ?? '');
    $expense_date = $_POST['expense_date'] ?? date('Y-m-d');

    // normaliser montant
    $a = str_replace(' ', '', $amount);
    $a = str_replace(',', '.', $a);
    if ($a === '' || !is_numeric($a)) {
        $errors[] = 'Montant invalide';
    } else {
        $amount_val = number_format((float)$a, 2, '.', '');
    }

    // validation date
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expense_date)) {
        $expense_date = date('Y-m-d');
    }

    // vérifier category_id s'il est fourni
    if ($category_id !== null) {
        $c = $pdo->prepare('SELECT id FROM expenses_categories WHERE id = ? LIMIT 1');
        $c->execute([$category_id]);
        if (!$c->fetch()) {
            $errors[] = 'Catégorie invalide';
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO expenses (amount, category, category_id, note, expense_date, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
        // nous conservons le champ category texte pour compatibilité (optionnel)
        $category_text = null;
        if ($category_id !== null) {
            // récupère le texte pour la colonne category (facultatif)
            $cstmt = $pdo->prepare('SELECT name FROM expenses_categories WHERE id = ? LIMIT 1');
            $cstmt->execute([$category_id]);
            $crow = $cstmt->fetch();
            $category_text = $crow ? $crow['name'] : null;
        }
        $stmt->execute([$amount_val, $category_text, $category_id, $note ?: null, $expense_date]);
        redirectTo('expenses/list.php');
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>
<h2>Ajouter dépense</h2>

<?php if ($errors): ?>
  <div class="alert alert-danger"><?php foreach($errors as $e) echo '<div>' . h($e) . '</div>'; ?></div>
<?php endif; ?>

<form method="post">
  <div class="mb-3">
    <label class="form-label">Date</label>
    <input name="expense_date" type="date" class="form-control" value="<?=h($expense_date)?>">
  </div>

  <div class="mb-3">
    <label class="form-label">Catégorie</label>
    <select name="category_id" class="form-select">
      <option value="">-- Choisir (ou laisser vide) --</option>
      <?php foreach($categories as $cat): ?>
        <option value="<?=intval($cat['id'])?>" <?= ($category_id !== null && intval($category_id) === intval($cat['id'])) ? 'selected' : '' ?>><?=h($cat['name'])?></option>
      <?php endforeach; ?>
    </select>
    <div class="form-text">Si tu ne trouves pas la catégorie, ajoute‑la dans "Catégories de dépenses".</div>
  </div>

  <div class="mb-3">
    <label class="form-label">Montant (DA)</label>
    <input name="amount" class="form-control" value="<?=h($amount)?>" placeholder="Ex: 15000,00">
  </div>
  <div class="mb-3">
    <label class="form-label">Note</label>
    <textarea name="note" class="form-control" rows="3"><?=h($note)?></textarea>
  </div>

  <button class="btn btn-success">Enregistrer</button>
  <a class="btn btn-secondary" href="<?=h(BASE_URL . 'expenses/list.php')?>">Annuler</a>
</form>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>