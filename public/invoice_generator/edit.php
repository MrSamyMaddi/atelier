<?php
require_once __DIR__.'/../../includes/auth.php';
require_once __DIR__.'/../../includes/header.php';
require_once __DIR__.'/../../includes/db.php';
require_once __DIR__.'/templates.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Récupérer la facture
try {
    $stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
    $stmt->execute([$id]);
    $invoice = $stmt->fetch();
    
    if (!$invoice) {
        die("Facture non trouvée.");
    }
    
    $lines = json_decode($invoice['lines_json'], true) ?? [];
} catch (PDOException $e) {
    die("Erreur: " . $e->getMessage());
}

// Traiter la modification si formulaire soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $atelier_name = trim($_POST['atelier_name'] ?? '');
    $atelier_address = trim($_POST['atelier_address'] ?? '');
    $atelier_id = trim($_POST['atelier_id'] ?? '');
    $atelier_nif = trim($_POST['atelier_nif'] ?? '');
    $atelier_nis = trim($_POST['atelier_nis'] ?? '');
    $atelier_rib = trim($_POST['atelier_rib'] ?? '');
    $atelier_rc = trim($_POST['atelier_rc'] ?? '');
    $vat_rate = isset($_POST['vat_rate']) ? floatval($_POST['vat_rate']) : 0.0;
    $client_name = trim($_POST['client_name'] ?? '');
    $invoice_date = trim($_POST['invoice_date'] ?? '');
    $article_ai = trim($_POST['article_ai'] ?? '');
    $payment_method = trim($_POST['payment_method'] ?? '');
    $vehicle_make = trim($_POST['vehicle_make'] ?? '');
    $vehicle_model = trim($_POST['vehicle_model'] ?? '');
    $vehicle_plate = trim($_POST['vehicle_plate'] ?? '');
    $design_template = trim($_POST['design_template'] ?? 'default');
    
    $new_lines = $_POST['lines'] ?? [];
    
    // Recalculer les totaux
    $subtotal = 0.0;
    foreach($new_lines as $ln){
        $qty = floatval($ln['qty'] ?? 1);
        $unit = floatval($ln['unit'] ?? 0);
        $subtotal += $qty * $unit;
    }
    $tax = round($subtotal * ($vat_rate/100.0), 2);
    $total = round($subtotal + $tax, 2);
    
    try {
        $lines_json = json_encode($new_lines);
        $stmt = $pdo->prepare("
            UPDATE invoices SET
                atelier_name = ?, atelier_address = ?, atelier_id = ?, atelier_nif = ?,
                atelier_nis = ?, atelier_rib = ?, atelier_rc = ?, client_name = ?,
                vehicle_make = ?, vehicle_model = ?, vehicle_plate = ?, vat_rate = ?,
                article_ai = ?, payment_method = ?, design_template = ?,
                subtotal = ?, tax = ?, total = ?, lines_json = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $atelier_name, $atelier_address, $atelier_id, $atelier_nif,
            $atelier_nis, $atelier_rib, $atelier_rc, $client_name,
            $vehicle_make, $vehicle_model, $vehicle_plate, $vat_rate,
            $article_ai, $payment_method, $design_template,
            $subtotal, $tax, $total, $lines_json, $id
        ]);
        
        $success = "Facture mise à jour avec succès.";
        
        // Recharger
        $stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
        $stmt->execute([$id]);
        $invoice = $stmt->fetch();
        $lines = json_decode($invoice['lines_json'], true) ?? [];
    } catch (PDOException $e) {
        $error = "Erreur lors de la mise à jour: " . $e->getMessage();
    }
}

// Utiliser les valeurs actuelles ou du formulaire
$atelier_name = $invoice['atelier_name'] ?? '';
$atelier_address = $invoice['atelier_address'] ?? '';
$atelier_id = $invoice['atelier_id'] ?? '';
$atelier_nif = $invoice['atelier_nif'] ?? '';
$atelier_nis = $invoice['atelier_nis'] ?? '';
$atelier_rib = $invoice['atelier_rib'] ?? '';
$atelier_rc = $invoice['atelier_rc'] ?? '';
$vat_rate = $invoice['vat_rate'] ?? 0.0;
$client_name = $invoice['client_name'] ?? '';
$invoice_date = $invoice['invoice_date'] ?? '';
$article_ai = $invoice['article_ai'] ?? '';
$payment_method = $invoice['payment_method'] ?? '';
$vehicle_make = $invoice['vehicle_make'] ?? '';
$vehicle_model = $invoice['vehicle_model'] ?? '';
$vehicle_plate = $invoice['vehicle_plate'] ?? '';
$design_template = $invoice['design_template'] ?? 'default';
$subtotal = $invoice['subtotal'] ?? 0.0;
$tax = $invoice['tax'] ?? 0.0;
$total = $invoice['total'] ?? 0.0;

// Designs disponibles
$designs = [
    'default' => 'Design par défaut',
    'modern' => 'Design moderne',
    'classic' => 'Design classique',
    'minimalist' => 'Design minimaliste'
];
?>
<div class="container mt-4">
  <h2>Modifier la facture #<?php echo htmlspecialchars($invoice['invoice_number']); ?></h2>

  <?php if(isset($success)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
  <?php endif; ?>
  <?php if(isset($error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>

  <form method="post" class="row">
    
    <!-- Atelier -->
    <div class="col-md-6 mb-3">
      <label class="form-label">Nom atelier</label>
      <input type="text" name="atelier_name" value="<?php echo htmlspecialchars($atelier_name); ?>" class="form-control">
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label">Adresse atelier</label>
      <textarea name="atelier_address" class="form-control" rows="2"><?php echo htmlspecialchars($atelier_address); ?></textarea>
    </div>
    <div class="col-md-3 mb-3">
      <label class="form-label">ID atelier</label>
      <input type="text" name="atelier_id" value="<?php echo htmlspecialchars($atelier_id); ?>" class="form-control">
    </div>
    <div class="col-md-3 mb-3">
      <label class="form-label">NIF</label>
      <input type="text" name="atelier_nif" value="<?php echo htmlspecialchars($atelier_nif); ?>" class="form-control">
    </div>
    <div class="col-md-3 mb-3">
      <label class="form-label">NIS</label>
      <input type="text" name="atelier_nis" value="<?php echo htmlspecialchars($atelier_nis); ?>" class="form-control">
    </div>
    <div class="col-md-3 mb-3">
      <label class="form-label">RC</label>
      <input type="text" name="atelier_rc" value="<?php echo htmlspecialchars($atelier_rc); ?>" class="form-control">
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label">RIB</label>
      <input type="text" name="atelier_rib" value="<?php echo htmlspecialchars($atelier_rib); ?>" class="form-control">
    </div>

    <!-- Client -->
    <div class="col-md-6 mb-3">
      <label class="form-label">Nom client</label>
      <input type="text" name="client_name" value="<?php echo htmlspecialchars($client_name); ?>" class="form-control" required>
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label">Date</label>
      <input type="date" name="invoice_date" value="<?php echo htmlspecialchars($invoice_date); ?>" class="form-control">
    </div>

    <!-- Véhicule -->
    <div class="col-md-4 mb-3">
      <label class="form-label">Marque véhicule</label>
      <input type="text" name="vehicle_make" value="<?php echo htmlspecialchars($vehicle_make); ?>" class="form-control">
    </div>
    <div class="col-md-4 mb-3">
      <label class="form-label">Modèle véhicule</label>
      <input type="text" name="vehicle_model" value="<?php echo htmlspecialchars($vehicle_model); ?>" class="form-control">
    </div>
    <div class="col-md-4 mb-3">
      <label class="form-label">Matricule</label>
      <input type="text" name="vehicle_plate" value="<?php echo htmlspecialchars($vehicle_plate); ?>" class="form-control">
    </div>

    <!-- Taxes et paiement -->
    <div class="col-md-3 mb-3">
      <label class="form-label">TVA (%)</label>
      <input type="number" name="vat_rate" value="<?php echo htmlspecialchars($vat_rate); ?>" step="0.01" class="form-control">
    </div>
    <div class="col-md-3 mb-3">
      <label class="form-label">Article AI</label>
      <input type="text" name="article_ai" value="<?php echo htmlspecialchars($article_ai); ?>" class="form-control">
    </div>
    <div class="col-md-3 mb-3">
      <label class="form-label">Mode paiement</label>
      <select name="payment_method" class="form-control">
        <option value="">Non spécifié</option>
        <option value="cash" <?php echo $payment_method === 'cash' ? 'selected' : ''; ?>>Espèces</option>
        <option value="check" <?php echo $payment_method === 'check' ? 'selected' : ''; ?>>Chèque</option>
      </select>
    </div>
    <div class="col-md-3 mb-3">
      <label class="form-label">Design</label>
      <select name="design_template" class="form-control">
        <?php foreach($designs as $key => $label): ?>
          <option value="<?php echo $key; ?>" <?php echo $design_template === $key ? 'selected' : ''; ?>><?php echo $label; ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- Lignes -->
    <div class="col-12 mb-3">
      <h4>Lignes de facture</h4>
      <table class="table table-sm">
        <thead>
          <tr>
            <th>Désignation</th>
            <th>Qté</th>
            <th>PU (DA)</th>
            <th></th>
          </tr>
        </thead>
        <tbody id="lines-tbody">
        <?php foreach($lines as $idx => $ln): ?>
          <tr>
            <td><input type="text" name="lines[<?php echo $idx; ?>][desc]" value="<?php echo htmlspecialchars($ln['desc'] ?? ''); ?>" class="form-control form-control-sm"></td>
            <td><input type="number" name="lines[<?php echo $idx; ?>][qty]" value="<?php echo htmlspecialchars($ln['qty'] ?? 1); ?>" step="0.01" class="form-control form-control-sm"></td>
            <td><input type="number" name="lines[<?php echo $idx; ?>][unit]" value="<?php echo htmlspecialchars($ln['unit'] ?? 0); ?>" step="0.01" class="form-control form-control-sm"></td>
            <td><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove()">Supprimer</button></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <button type="button" class="btn btn-sm btn-secondary" onclick="addLine()">Ajouter une ligne</button>
    </div>

    <div class="col-12">
      <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
      <a href="list.php" class="btn btn-secondary">Retour à la liste</a>
      <a href="view.php?id=<?php echo $id; ?>" class="btn btn-info">Voir le PDF</a>
    </div>
  </form>
</div>

<script>
let lineCount = <?php echo count($lines); ?>;

function addLine() {
  const tbody = document.getElementById('lines-tbody');
  const newRow = document.createElement('tr');
  newRow.innerHTML = `
    <td><input type="text" name="lines[${lineCount}][desc]" class="form-control form-control-sm"></td>
    <td><input type="number" name="lines[${lineCount}][qty]" value="1" step="0.01" class="form-control form-control-sm"></td>
    <td><input type="number" name="lines[${lineCount}][unit]" value="0" step="0.01" class="form-control form-control-sm"></td>
    <td><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove()">Supprimer</button></td>
  `;
  tbody.appendChild(newRow);
  lineCount++;
}
</script>

<?php require_once __DIR__.'/../../includes/footer.php'; ?>
