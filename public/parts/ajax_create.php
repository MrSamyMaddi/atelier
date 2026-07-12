<?php
// parts/ajax_create.php - AJAX endpoint for creating parts
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/modal_helpers.php';
require_login();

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
        $stmt = $pdo->prepare('INSERT INTO parts (name, sku, code_oem, provenance, stockage, price, purchase_price, sale_price, stock, quantity, compatible_vehicles, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
        // normalize compatible vehicles into JSON array (one entry per line)
        $compatible_list = [];
        if ($compatible_vehicles_raw !== '') {
          $lines = preg_split('/\r?\n/', $compatible_vehicles_raw);
          foreach ($lines as $ln) {
            $v = trim($ln);
            if ($v !== '') $compatible_list[] = $v;
          }
        }
        $compatible_json = $compatible_list ? json_encode($compatible_list, JSON_UNESCAPED_UNICODE) : null;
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
          $compatible_json
        ]);
        json_response(true, 'Pièce ajoutée avec succès', ['id' => $pdo->lastInsertId()]);
    } catch (Exception $e) {
        json_response(false, 'Erreur: ' . $e->getMessage());
    }
}

// Return form HTML for modal
?>
<form data-ajax="true" method="post" action="<?=htmlspecialchars(BASE_URL . 'parts/ajax_create.php')?>">
  <div class="row">
    <div class="col-md-8 mb-3">
      <label class="form-label">Nom de la pièce *</label>
      <input name="name" class="form-control" required autofocus placeholder="Ex: Filtre à huile">
    </div>
    <div class="col-md-4 mb-3">
      <label class="form-label">SKU</label>
      <input name="sku" class="form-control" placeholder="Code interne">
    </div>
  </div>
  
  <div class="row">
    <div class="col-md-6 mb-3">
      <label class="form-label">Code OEM</label>
      <input name="code_oem" class="form-control" placeholder="Code fabricant">
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label">Provenance</label>
      <input name="provenance" class="form-control" placeholder="Ex: Fournisseur A">
    </div>
  </div>
  
  <div class="mb-3">
    <label class="form-label">Stockage / Emplacement</label>
    <input name="stockage" class="form-control" placeholder="Ex: Étagère B-3">
  </div>
  
  <div class="row">
    <div class="col-md-4 mb-3">
      <label class="form-label">Prix achat (DA)</label>
      <input name="purchase_price" class="form-control" type="text" placeholder="0.00">
      <small class="text-muted">Prix d'achat</small>
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label">Prix vente (DA)</label>
      <input name="sale_price" class="form-control" type="text" placeholder="0.00">
      <small class="text-muted">Prix de vente (utilisé dans le catalogue)</small>
    </div>
  </div>
  <input type="hidden" name="price" value="0.00">
  
  <div class="row">
    <div class="col-md-6 mb-3">
      <label class="form-label">Stock</label>
      <input name="stock" class="form-control" type="number" value="0" min="0">
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label">Quantité</label>
      <input name="quantity" class="form-control" type="number" value="0" min="0">
    </div>
  </div>

  <div class="mb-3">
    <label class="form-label">Compatibilité véhicules (une ligne par entrée)</label>
    <textarea name="compatible_vehicles" class="form-control" rows="3" placeholder="Ex: Renault|Clio|2005-2012\nPeugeot|208|2013-2020"></textarea>
    <small class="text-muted">Indiquez marque|modèle|plage-années ou tout texte libre par ligne.</small>
  </div>
  
  <div class="d-flex justify-content-end gap-2 mt-3">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
    <button type="submit" class="btn btn-success">
      <i class="bi bi-check-circle"></i> Enregistrer
    </button>
  </div>
</form>
