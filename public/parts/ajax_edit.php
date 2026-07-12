<?php
// parts/ajax_edit.php - AJAX endpoint for editing parts
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/modal_helpers.php';
require_login();

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    if (is_ajax()) json_response(false, 'ID invalide');
    exit('ID invalide');
}

// Fetch part
$stmt = $pdo->prepare('SELECT * FROM parts WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$part = $stmt->fetch();

if (!$part) {
    if (is_ajax()) json_response(false, 'Pièce introuvable');
    exit('Pièce introuvable');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_ajax()) {
    $name = trim($_POST['name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $code_oem = trim($_POST['code_oem'] ?? '');
    $provenance = trim($_POST['provenance'] ?? '');
    $stockage = trim($_POST['stockage'] ?? '');
    $price = trim($_POST['price'] ?? '0');
    $purchase_price = trim($_POST['purchase_price'] ?? '');
    $sale_price = trim($_POST['sale_price'] ?? '');
    $stock = trim($_POST['stock'] ?? '0');
    $quantity = trim($_POST['quantity'] ?? '0');
    $compatible_vehicles_raw = trim($_POST['compatible_vehicles'] ?? '');
    
    if ($name === '') {
        json_response(false, 'Nom requis');
    }
    
    // Normalize prices
    $price = str_replace([' ', ','], ['', '.'], $price);
    if (!is_numeric($price)) $price = '0';
    $price = number_format((float)$price, 2, '.', '');
    
    $purchase_price_val = null;
    if ($purchase_price !== '') {
        $purchase_price = str_replace([' ', ','], ['', '.'], $purchase_price);
        if (is_numeric($purchase_price)) {
            $purchase_price_val = number_format((float)$purchase_price, 2, '.', '');
        }
    }
    
    $sale_price_val = null;
    if ($sale_price !== '') {
        $sale_price = str_replace([' ', ','], ['', '.'], $sale_price);
        if (is_numeric($sale_price)) {
            $sale_price_val = number_format((float)$sale_price, 2, '.', '');
        }
    }
    
    try {
        // normalize compatible vehicles into JSON array
        $compatible_list = [];
        if ($compatible_vehicles_raw !== '') {
          $lines = preg_split('/\r?\n/', $compatible_vehicles_raw);
          foreach ($lines as $ln) {
            $v = trim($ln);
            if ($v !== '') $compatible_list[] = $v;
          }
        }
        $compatible_json = $compatible_list ? json_encode($compatible_list, JSON_UNESCAPED_UNICODE) : null;

        $stmt = $pdo->prepare('UPDATE parts SET name = ?, sku = ?, code_oem = ?, provenance = ?, stockage = ?, price = ?, purchase_price = ?, sale_price = ?, stock = ?, quantity = ?, compatible_vehicles = ? WHERE id = ?');
        $stmt->execute([
            $name,
            $sku ?: null,
            $code_oem ?: null,
            $provenance ?: null,
            $stockage ?: null,
            $price,
            $purchase_price_val,
            $sale_price_val,
            intval($stock),
          intval($quantity),
          $compatible_json,
          $id
        ]);
        json_response(true, 'Pièce modifiée avec succès');
    } catch (Exception $e) {
        json_response(false, 'Erreur: ' . $e->getMessage());
    }
}

// Return form HTML for modal
?>
<form data-ajax="true" method="post" action="<?=htmlspecialchars(BASE_URL . 'parts/ajax_edit.php?id=' . $id)?>">
  <div class="row">
    <div class="col-md-8 mb-3">
      <label class="form-label">Nom de la pièce *</label>
      <input name="name" class="form-control" value="<?=h($part['name'])?>" required autofocus>
    </div>
    <div class="col-md-4 mb-3">
      <label class="form-label">SKU</label>
      <input name="sku" class="form-control" value="<?=h($part['sku'] ?? '')?>">
    </div>
  </div>
  
  <div class="row">
    <div class="col-md-6 mb-3">
      <label class="form-label">Code OEM</label>
      <input name="code_oem" class="form-control" value="<?=h($part['code_oem'] ?? '')?>">
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label">Provenance</label>
      <input name="provenance" class="form-control" value="<?=h($part['provenance'] ?? '')?>">
    </div>
  </div>
  
  <div class="mb-3">
    <label class="form-label">Stockage / Emplacement</label>
    <input name="stockage" class="form-control" value="<?=h($part['stockage'] ?? '')?>">
  </div>
  
  <div class="row">
    <div class="col-md-4 mb-3">
      <label class="form-label">Prix achat (DA)</label>
      <input name="purchase_price" class="form-control" type="text" value="<?=h($part['purchase_price'] ?? '')?>">
      <small class="text-muted">Prix d'achat</small>
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label">Prix vente (DA)</label>
      <input name="sale_price" class="form-control" type="text" value="<?=h($part['sale_price'] ?? '')?>">
      <small class="text-muted">Prix de vente (utilisé dans le catalogue)</small>
    </div>
  </div>
  <input type="hidden" name="price" value="<?=h($part['price'])?>">
  
  <div class="row">
    <div class="col-md-6 mb-3">
      <label class="form-label">Stock</label>
      <input name="stock" class="form-control" type="number" value="<?=intval($part['stock'] ?? 0)?>" min="0">
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label">Quantité</label>
      <input name="quantity" class="form-control" type="number" value="<?=intval($part['quantity'] ?? 0)?>" min="0">
    </div>
  </div>
  <?php
    $compat_text = '';
    if (isset($part['compatible_vehicles']) && is_string($part['compatible_vehicles']) && $part['compatible_vehicles'] !== '') {
        $decoded = json_decode($part['compatible_vehicles'], true);
        if (is_array($decoded)) {
            $compat_text = implode("\n", $decoded);
        } else {
            // fallback to raw string if decode failed
            $compat_text = $part['compatible_vehicles'];
        }
    }
  ?>

  <div class="mb-3">
    <label class="form-label">Compatibilité véhicules (une ligne par entrée)</label>
    <textarea name="compatible_vehicles" class="form-control" rows="3" placeholder="Ex: Renault|Clio|2005-2012\nPeugeot|208|2013-2020"><?=h($compat_text)?></textarea>
    <small class="text-muted">Indiquez marque|modèle|plage-années ou tout texte libre par ligne.</small>
  </div>
  <div class="d-flex justify-content-end gap-2 mt-3">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
    <button type="submit" class="btn btn-primary">
      <i class="bi bi-check-circle"></i> Modifier
    </button>
  </div>
</form>
