<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id']) ? intval($_POST['id']) : 0);
if ($id <= 0) { echo "Pièce introuvable."; exit; }

function findAnyColumn($pdo, $table, $candidates) {
    foreach ($candidates as $c) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $st->execute([DB_NAME, $table, $c]);
        if ($st->fetchColumn() > 0) return $c;
    }
    return null;
}

$col_stock = findAnyColumn($pdo, 'parts', ['stock','quantity','qty']);
$col_provenance = findAnyColumn($pdo, 'parts', ['provenance','origin','source']);
$col_stockage = findAnyColumn($pdo, 'parts', ['stockage','location','storage']);
$col_code_oem = findAnyColumn($pdo, 'parts', ['code_oem','oem_code']);
$col_purchase = findAnyColumn($pdo, 'parts', ['purchase_price','prix_achat','cost_price']);
$col_sale = findAnyColumn($pdo, 'parts', ['sale_price','prix_de_vente','price']);

$stmt = $pdo->prepare('SELECT * FROM parts WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$part = $stmt->fetch();
if (!$part) { echo "Pièce introuvable."; exit; }

$errors = [];
$name = $part['name'] ?? '';
// prefer sale col if present, else price
$price = isset($part[$col_sale ?: 'price']) ? number_format((float)($part[$col_sale ?: 'price'] ?? 0), 2, ',', '') : '';
$stock = $part[$col_stock] ?? '';
$provenance = $part[$col_provenance] ?? '';
$stockage = $part[$col_stockage] ?? '';
$code_oem = $part[$col_code_oem] ?? '';
$purchase_price = $part[$col_purchase] ?? '';
$sale_price = $part[$col_sale] ?? ($part['price'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $price_raw = trim($_POST['price'] ?? '');
    $stock_raw = trim($_POST['stock'] ?? '');
    $provenance = trim($_POST['provenance'] ?? '');
    $stockage = trim($_POST['stockage'] ?? '');
    $code_oem = trim($_POST['code_oem'] ?? '');
    $purchase_raw = trim($_POST['purchase_price'] ?? '');
    $sale_raw = trim($_POST['sale_price'] ?? '');

    if ($name === '') $errors[] = 'Nom requis';
    $normalizeNum = function($v){ $v = str_replace(' ', '', $v); $v = str_replace(',', '.', $v); return $v; };
    $p = $normalizeNum($price_raw);
    $purchase = $normalizeNum($purchase_raw);
    $sale = $normalizeNum($sale_raw);
    if ($col_sale && $sale_raw !== '' && !is_numeric($sale)) $errors[] = 'Prix de vente invalide';
    if (!$col_sale && $p !== '' && !is_numeric($p)) $errors[] = 'Prix invalide';
    if ($col_purchase && $purchase_raw !== '' && !is_numeric($purchase)) $errors[] = 'Prix d\'achat invalide';
    if ($col_stock && $stock_raw !== '' && !is_numeric($stock_raw)) $errors[] = 'Stock invalide';

    if (empty($errors)) {
        $sets = [];
        $params = [];
        $sets[] = 'name = ?'; $params[] = $name;
        if ($col_sale) { $sets[] = "$col_sale = ?"; $params[] = ($sale_raw !== '' ? number_format((float)$sale,2,'.','') : '0.00'); }
        else if ($p !== '' && findAnyColumn($pdo,'parts', ['price'])) { $sets[] = 'price = ?'; $params[] = number_format((float)$p,2,'.',''); }
        if ($col_purchase) { $sets[] = "$col_purchase = ?"; $params[] = ($purchase_raw !== '' ? number_format((float)$purchase,2,'.','') : null); }
        if ($col_stock) { $sets[] = "$col_stock = ?"; $params[] = ($stock_raw !== '' ? intval($stock_raw) : null); }
        if ($col_provenance) { $sets[] = "$col_provenance = ?"; $params[] = $provenance ?: null; }
        if ($col_stockage) { $sets[] = "$col_stockage = ?"; $params[] = $stockage ?: null; }
        if ($col_code_oem) { $sets[] = "$col_code_oem = ?"; $params[] = $code_oem ?: null; }

        $sql = 'UPDATE parts SET ' . implode(', ', $sets) . ' WHERE id = ?';
        $params[] = $id;
        $ust = $pdo->prepare($sql);
        $ust->execute($params);
        redirectTo('parts/list.php');
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="container mt-4">
  <h2>Éditer pièce</h2>
  <?php if ($errors): ?><div class="alert alert-danger"><?php foreach($errors as $e) echo '<div>'.h($e).'</div>'; ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="id" value="<?=intval($id)?>">
    <div class="mb-3"><label class="form-label">Nom</label><input name="name" class="form-control" value="<?=h($name)?>" required></div>
    <div class="mb-3"><label class="form-label">Prix vente (DA)</label><input name="sale_price" class="form-control" value="<?=h($sale_price)?>"></div>
    <?php if ($col_purchase): ?>
      <div class="mb-3"><label class="form-label">Prix achat (DA)</label><input name="purchase_price" class="form-control" value="<?=h($purchase_price)?>"></div>
    <?php endif; ?>
    <?php if ($col_stock): ?>
      <div class="mb-3"><label class="form-label">Stock</label><input name="stock" class="form-control" value="<?=h($stock)?>"></div>
    <?php endif; ?>
    <?php if ($col_provenance): ?>
      <div class="mb-3"><label class="form-label">Provenance</label><input name="provenance" class="form-control" value="<?=h($provenance)?>"></div>
    <?php endif; ?>
    <?php if ($col_stockage): ?>
      <div class="mb-3"><label class="form-label">Stockage</label><input name="stockage" class="form-control" value="<?=h($stockage)?>"></div>
    <?php endif; ?>
    <?php if ($col_code_oem): ?>
      <div class="mb-3"><label class="form-label">Code OEM</label><input name="code_oem" class="form-control" value="<?=h($code_oem)?>"></div>
    <?php endif; ?>
    <button class="btn btn-success">Sauvegarder</button>
    <a class="btn btn-secondary" href="<?=h(BASE_URL . 'parts/list.php')?>">Annuler</a>
  </form>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php';
