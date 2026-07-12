<?php
// public/parts/sell_direct.php
// Vendre des pièces directement (sans intervention)

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$errors = [];
$success = '';

// Créer la table parts_sold si elle n'existe pas
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS parts_sold (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        part_id INT UNSIGNED NULL COMMENT 'Référence au catalogue (optionnel)',
        part_name VARCHAR(255) NOT NULL,
        quantity INT NOT NULL,
        unit_purchase_price DECIMAL(10,2) DEFAULT 0,
        unit_sale_price DECIMAL(10,2) NOT NULL,
        total_price DECIMAL(10,2) NOT NULL,
        benefit DECIMAL(10,2) DEFAULT 0 COMMENT 'Bénéfice = (prix vente - prix achat) * quantité',
        client_name VARCHAR(255) NULL,
        notes TEXT NULL,
        sold_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX(part_id),
        INDEX(sold_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {
    // Table existe déjà
}

// Récupérer le catalogue de pièces
$parts_catalog = $pdo->query('SELECT id, name, code_oem, stock, purchase_price, sale_price, price FROM parts ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $part_id = isset($_POST['part_id']) && $_POST['part_id'] !== '' ? intval($_POST['part_id']) : null;
    $part_name = trim($_POST['part_name'] ?? '');
    $quantity = isset($_POST['quantity']) && $_POST['quantity'] !== '' ? intval($_POST['quantity']) : 0;
    $unit_purchase_price = isset($_POST['unit_purchase_price']) && $_POST['unit_purchase_price'] !== '' ? floatval($_POST['unit_purchase_price']) : 0;
    $unit_sale_price = isset($_POST['unit_sale_price']) && $_POST['unit_sale_price'] !== '' ? floatval($_POST['unit_sale_price']) : 0;
    $client_name = trim($_POST['client_name'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    
    // Validation
    if (empty($part_name)) {
        $errors[] = "Le nom de la pièce est requis.";
    }
    if ($quantity <= 0) {
        $errors[] = "La quantité doit être supérieure à 0.";
    }
    if ($unit_sale_price <= 0) {
        $errors[] = "Le prix de vente unitaire doit être supérieur à 0.";
    }
    
    // Vérifier le stock si pièce du catalogue
    if ($part_id !== null) {
        $check_stock = $pdo->prepare('SELECT stock, name, purchase_price, sale_price, price FROM parts WHERE id = ?');
        $check_stock->execute([$part_id]);
        $part_data = $check_stock->fetch();
        
        if ($part_data) {
            if ($part_data['stock'] < $quantity) {
                $errors[] = "Stock insuffisant. Stock disponible: {$part_data['stock']}";
            }
            // Utiliser les prix du catalogue si non fournis
            if ($unit_purchase_price == 0 && isset($part_data['purchase_price'])) {
                $unit_purchase_price = floatval($part_data['purchase_price']);
            }
            if ($unit_sale_price == 0) {
                $unit_sale_price = floatval($part_data['sale_price'] ?? $part_data['price'] ?? 0);
            }
        } else {
            $errors[] = "Pièce introuvable dans le catalogue.";
        }
    }
    
    if (empty($errors)) {
        $total_price = $unit_sale_price * $quantity;
        $benefit = ($unit_sale_price - $unit_purchase_price) * $quantity;
        
        // Insérer la vente
        $stmt = $pdo->prepare('INSERT INTO parts_sold 
            (part_id, part_name, quantity, unit_purchase_price, unit_sale_price, total_price, benefit, client_name, notes) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $part_id,
            $part_name,
            $quantity,
            $unit_purchase_price,
            $unit_sale_price,
            $total_price,
            $benefit,
            $client_name,
            $notes
        ]);
        
        // Décrémenter le stock si pièce du catalogue
        if ($part_id !== null) {
            $update_stock = $pdo->prepare('UPDATE parts SET stock = stock - ? WHERE id = ?');
            $update_stock->execute([$quantity, $part_id]);
        }
        
        $success = "Vente enregistrée avec succès ! Total: " . number_format($total_price, 2, ',', ' ') . " DA";
        
        // Réinitialiser le formulaire
        $_POST = [];
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid mt-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-cart-plus"></i> Vendre une pièce directement</h2>
    <div>
      <a href="list_sales.php" class="btn btn-outline-primary">
        <i class="bi bi-list-ul"></i> Historique des ventes
      </a>
      <a href="list.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Retour aux pièces
      </a>
    </div>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
      <strong><i class="bi bi-exclamation-triangle"></i> Erreurs:</strong>
      <ul class="mb-0">
        <?php foreach ($errors as $err): ?>
          <li><?= htmlspecialchars($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
      <i class="bi bi-check-circle"></i> <?= htmlspecialchars($success) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <div class="card">
    <div class="card-body">
      <form method="post">
        <div class="row">
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label"><strong>Pièce du catalogue</strong> (optionnel)</label>
              <select name="part_id" id="part_id" class="form-select">
                <option value="">-- Sélectionner une pièce --</option>
                <?php foreach ($parts_catalog as $part): ?>
                  <option 
                    value="<?= $part['id'] ?>"
                    data-name="<?= htmlspecialchars($part['name']) ?>"
                    data-stock="<?= $part['stock'] ?>"
                    data-purchase="<?= $part['purchase_price'] ?? 0 ?>"
                    data-sale="<?= $part['sale_price'] ?? $part['price'] ?? 0 ?>"
                    data-code="<?= htmlspecialchars($part['code_oem'] ?? '') ?>">
                    <?= htmlspecialchars($part['name']) ?>
                    <?php if ($part['code_oem']): ?>(<?= htmlspecialchars($part['code_oem']) ?>)<?php endif; ?>
                    - Stock: <?= $part['stock'] ?>
                    - <?= number_format($part['sale_price'] ?? $part['price'] ?? 0, 2, ',', ' ') ?> DA
                  </option>
                <?php endforeach; ?>
              </select>
              <small class="form-text text-muted">Laissez vide pour une pièce personnalisée</small>
            </div>
          </div>

          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label"><strong>Nom de la pièce</strong> <span class="text-danger">*</span></label>
              <input type="text" name="part_name" id="part_name" class="form-control" 
                     value="<?= htmlspecialchars($_POST['part_name'] ?? '') ?>" required>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-md-3">
            <div class="mb-3">
              <label class="form-label"><strong>Quantité</strong> <span class="text-danger">*</span></label>
              <input type="number" name="quantity" id="quantity" class="form-control" 
                     value="<?= htmlspecialchars($_POST['quantity'] ?? '1') ?>" min="1" required>
              <small id="stock-info" class="form-text text-muted"></small>
            </div>
          </div>

          <div class="col-md-3">
            <div class="mb-3">
              <label class="form-label"><strong>Prix d'achat unitaire</strong> (DA)</label>
              <input type="number" name="unit_purchase_price" id="unit_purchase_price" 
                     class="form-control" step="0.01" min="0"
                     value="<?= htmlspecialchars($_POST['unit_purchase_price'] ?? '0') ?>">
              <small class="form-text text-muted">Pour calculer le bénéfice</small>
            </div>
          </div>

          <div class="col-md-3">
            <div class="mb-3">
              <label class="form-label"><strong>Prix de vente unitaire</strong> <span class="text-danger">*</span> (DA)</label>
              <input type="number" name="unit_sale_price" id="unit_sale_price" 
                     class="form-control" step="0.01" min="0.01"
                     value="<?= htmlspecialchars($_POST['unit_sale_price'] ?? '') ?>" required>
            </div>
          </div>

          <div class="col-md-3">
            <div class="mb-3">
              <label class="form-label"><strong>Total</strong></label>
              <input type="text" id="total_display" class="form-control" readonly 
                     value="0.00 DA" style="background-color: #e9ecef; font-weight: bold;">
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label"><strong>Client</strong> (optionnel)</label>
              <input type="text" name="client_name" class="form-control" 
                     value="<?= htmlspecialchars($_POST['client_name'] ?? '') ?>"
                     placeholder="Nom du client">
            </div>
          </div>

          <div class="col-md-6">
            <div class="mb-3">
              <label class="form-label"><strong>Bénéfice estimé</strong></label>
              <input type="text" id="benefit_display" class="form-control" readonly 
                     value="0.00 DA" style="background-color: #d4edda; font-weight: bold; color: #155724;">
            </div>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label"><strong>Notes</strong></label>
          <textarea name="notes" class="form-control" rows="3" 
                    placeholder="Notes additionnelles..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
        </div>

        <div class="d-grid gap-2">
          <button type="submit" class="btn btn-primary btn-lg">
            <i class="bi bi-check-circle"></i> Enregistrer la vente
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Auto-remplir les champs quand une pièce du catalogue est sélectionnée
document.getElementById('part_id').addEventListener('change', function() {
  const option = this.options[this.selectedIndex];
  if (this.value) {
    document.getElementById('part_name').value = option.dataset.name;
    document.getElementById('unit_purchase_price').value = option.dataset.purchase || 0;
    document.getElementById('unit_sale_price').value = option.dataset.sale || 0;
    document.getElementById('stock-info').textContent = 'Stock disponible: ' + option.dataset.stock;
    document.getElementById('stock-info').className = 'form-text text-info';
  } else {
    document.getElementById('stock-info').textContent = '';
  }
  calculateTotal();
});

// Calculer le total et le bénéfice
function calculateTotal() {
  const quantity = parseFloat(document.getElementById('quantity').value) || 0;
  const unitSale = parseFloat(document.getElementById('unit_sale_price').value) || 0;
  const unitPurchase = parseFloat(document.getElementById('unit_purchase_price').value) || 0;
  
  const total = quantity * unitSale;
  const benefit = (unitSale - unitPurchase) * quantity;
  
  document.getElementById('total_display').value = total.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' DA';
  document.getElementById('benefit_display').value = benefit.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' DA';
  document.getElementById('benefit_display').style.color = benefit >= 0 ? '#155724' : '#721c24';
  document.getElementById('benefit_display').style.backgroundColor = benefit >= 0 ? '#d4edda' : '#f8d7da';
}

document.getElementById('quantity').addEventListener('input', calculateTotal);
document.getElementById('unit_sale_price').addEventListener('input', calculateTotal);
document.getElementById('unit_purchase_price').addEventListener('input', calculateTotal);

// Calculer au chargement
calculateTotal();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
