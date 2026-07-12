<?php
// public/assets/create.php - Formulaire d'ajout d'actif
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $category = $_POST['category'] ?? 'tool';
    $description = trim($_POST['description'] ?? '');
    $purchase_price = str_replace([' ', ','], ['', '.'], $_POST['purchase_price'] ?? '0');
    $purchase_date = $_POST['purchase_date'] ?? date('Y-m-d');
    $supplier = trim($_POST['supplier'] ?? '');
    $invoice_number = trim($_POST['invoice_number'] ?? '');
    
    $depreciation_method = $_POST['depreciation_method'] ?? 'linear';
    $depreciation_years = $_POST['depreciation_years'] ?? '5.0';
    $residual_value = str_replace([' ', ','], ['', '.'], $_POST['residual_value'] ?? '0');
    
    $is_recurring = isset($_POST['is_recurring']) ? 1 : 0;
    $subscription_start_date = $is_recurring && !empty($_POST['subscription_start_date']) ? $_POST['subscription_start_date'] : null;
    $recurring_amount = $is_recurring ? str_replace([' ', ','], ['', '.'], $_POST['recurring_amount'] ?? '0') : null;
    $recurring_period = $is_recurring ? ($_POST['recurring_period'] ?? 'monthly') : null;
    $next_payment_date = $is_recurring && !empty($_POST['next_payment_date']) ? $_POST['next_payment_date'] : null;
    
    $serial_number = trim($_POST['serial_number'] ?? '');
    $warranty_end_date = !empty($_POST['warranty_end_date']) ? $_POST['warranty_end_date'] : null;
    $maintenance_schedule = trim($_POST['maintenance_schedule'] ?? '');
    $last_maintenance_date = !empty($_POST['last_maintenance_date']) ? $_POST['last_maintenance_date'] : null;
    $location = trim($_POST['location'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $notes = trim($_POST['notes'] ?? '');
    
    if (empty($name)) {
        $error = "Le nom de l'actif est obligatoire.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO assets (
                name, category, description, purchase_price, purchase_date, supplier, invoice_number,
                depreciation_method, depreciation_years, residual_value,
                is_recurring, subscription_start_date, recurring_amount, recurring_period, next_payment_date,
                serial_number, warranty_end_date, maintenance_schedule, last_maintenance_date,
                location, status, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $name, $category, $description, $purchase_price, $purchase_date, $supplier, $invoice_number,
                $depreciation_method, $depreciation_years, $residual_value,
                $is_recurring, $subscription_start_date, $recurring_amount, $recurring_period, $next_payment_date,
                $serial_number, $warranty_end_date, $maintenance_schedule, $last_maintenance_date,
                $location, $status, $notes
            ]);
            
            header('Location: list.php?created=1');
            exit;
        } catch (PDOException $e) {
            $error = "Erreur lors de la création : " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="bi bi-plus-circle"></i> Nouvel Actif</h1>
    <a href="list.php" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left"></i> Retour à la liste
    </a>
  </div>

  <?php if (isset($error)): ?>
    <div class="alert alert-danger">
      <i class="bi bi-exclamation-triangle"></i> <?=h($error)?>
    </div>
  <?php endif; ?>

  <form method="post" class="needs-validation" novalidate>
    <!-- Informations de base -->
    <div class="card mb-3">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informations de Base</h5>
      </div>
      <div class="card-body">
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Nom de l'actif <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" required 
                   value="<?=h($_POST['name'] ?? '')?>"
                   placeholder="Ex: Valise diagnostic OBD2">
          </div>
          <div class="col-md-3 mb-3">
            <label class="form-label">Catégorie <span class="text-danger">*</span></label>
            <select name="category" class="form-select" required>
              <option value="tool" <?= ($_POST['category'] ?? '') === 'tool' ? 'selected' : '' ?>>Outil</option>
              <option value="equipment" <?= ($_POST['category'] ?? '') === 'equipment' ? 'selected' : '' ?>>Équipement</option>
              <option value="subscription" <?= ($_POST['category'] ?? '') === 'subscription' ? 'selected' : '' ?>>Abonnement</option>
              <option value="software" <?= ($_POST['category'] ?? '') === 'software' ? 'selected' : '' ?>>Logiciel</option>
              <option value="vehicle_tool" <?= ($_POST['category'] ?? '') === 'vehicle_tool' ? 'selected' : '' ?>>Outillage véhicule</option>
              <option value="other" <?= ($_POST['category'] ?? '') === 'other' ? 'selected' : '' ?>>Autre</option>
            </select>
          </div>
          <div class="col-md-3 mb-3">
            <label class="form-label">Statut</label>
            <select name="status" class="form-select">
              <option value="active" <?= ($_POST['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>En service</option>
              <option value="maintenance" <?= ($_POST['status'] ?? '') === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
              <option value="sold" <?= ($_POST['status'] ?? '') === 'sold' ? 'selected' : '' ?>>Vendu</option>
              <option value="scrapped" <?= ($_POST['status'] ?? '') === 'scrapped' ? 'selected' : '' ?>>Mis au rebut</option>
            </select>
          </div>
        </div>
        <div class="row">
          <div class="col-md-12 mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="2" 
                      placeholder="Description détaillée de l'actif"><?=h($_POST['description'] ?? '')?></textarea>
          </div>
        </div>
      </div>
    </div>

    <!-- Informations financières -->
    <div class="card mb-3">
      <div class="card-header bg-success text-white">
        <h5 class="mb-0"><i class="bi bi-cash-stack"></i> Informations Financières</h5>
      </div>
      <div class="card-body">
        <div class="row">
          <div class="col-md-4 mb-3">
            <label class="form-label">Prix d'achat (DA) <span class="text-danger">*</span></label>
            <input type="text" name="purchase_price" class="form-control" required
                   value="<?=h($_POST['purchase_price'] ?? '')?>"
                   placeholder="50000.00">
            <small class="text-muted">Hors taxes si applicable</small>
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label">Date d'achat <span class="text-danger">*</span></label>
            <input type="date" name="purchase_date" class="form-control" required
                   value="<?=h($_POST['purchase_date'] ?? date('Y-m-d'))?>">
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label">Fournisseur</label>
            <input type="text" name="supplier" class="form-control"
                   value="<?=h($_POST['supplier'] ?? '')?>"
                   placeholder="Nom du fournisseur">
          </div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Numéro de facture</label>
            <input type="text" name="invoice_number" class="form-control"
                   value="<?=h($_POST['invoice_number'] ?? '')?>"
                   placeholder="F-2026-001">
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label">Emplacement</label>
            <input type="text" name="location" class="form-control"
                   value="<?=h($_POST['location'] ?? '')?>"
                   placeholder="Ex: Atelier principal, Armoire 3">
          </div>
        </div>
      </div>
    </div>

    <!-- Paramètres d'amortissement -->
    <div class="card mb-3">
      <div class="card-header bg-warning text-dark">
        <h5 class="mb-0"><i class="bi bi-graph-down"></i> Paramètres d'Amortissement</h5>
      </div>
      <div class="card-body">
        <div class="row">
          <div class="col-md-4 mb-3">
            <label class="form-label">Méthode d'amortissement</label>
            <select name="depreciation_method" class="form-select" id="depreciationMethod">
              <option value="linear" <?= ($_POST['depreciation_method'] ?? 'linear') === 'linear' ? 'selected' : '' ?>>Linéaire (constant)</option>
              <option value="degressive" <?= ($_POST['depreciation_method'] ?? '') === 'degressive' ? 'selected' : '' ?>>Dégressif (décroissant)</option>
              <option value="none" <?= ($_POST['depreciation_method'] ?? '') === 'none' ? 'selected' : '' ?>>Aucun</option>
            </select>
            <small class="text-muted">Linéaire recommandé pour la plupart des actifs</small>
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label">Durée d'amortissement (années)</label>
            <input type="number" name="depreciation_years" class="form-control" step="0.5" min="0"
                   value="<?=h($_POST['depreciation_years'] ?? '5.0')?>"
                   id="depreciationYears">
            <small class="text-muted">Ex: 3, 5, 10 ans</small>
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label">Valeur résiduelle (DA)</label>
            <input type="text" name="residual_value" class="form-control"
                   value="<?=h($_POST['residual_value'] ?? '0')?>"
                   placeholder="0.00">
            <small class="text-muted">Valeur estimée en fin d'amortissement</small>
          </div>
        </div>
        <div class="alert alert-info mb-0">
          <i class="bi bi-lightbulb"></i> <strong>Conseil :</strong> 
          Outils manuels: 3-5 ans | Équipements lourds: 5-10 ans | Logiciels: 1-3 ans | Véhicules: 5 ans
        </div>
      </div>
    </div>

    <!-- Abonnement récurrent (optionnel) -->
    <div class="card mb-3">
      <div class="card-header bg-info text-white">
        <h5 class="mb-0">
          <i class="bi bi-arrow-repeat"></i> Abonnement Récurrent (optionnel)
        </h5>
      </div>
      <div class="card-body">
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" name="is_recurring" id="isRecurring" 
                 <?= isset($_POST['is_recurring']) ? 'checked' : '' ?>>
          <label class="form-check-label" for="isRecurring">
            <strong>Cet actif génère des frais récurrents</strong> (ex: abonnement logiciel, maintenance)
          </label>
        </div>
        <div id="recurringFields" style="display: <?= isset($_POST['is_recurring']) ? 'block' : 'none' ?>">
          <div class="row">
            <div class="col-md-3 mb-3">
              <label class="form-label">Date de début <span class="text-danger">*</span></label>
              <input type="date" name="subscription_start_date" class="form-control" id="subscriptionStartDate"
                     value="<?=h($_POST['subscription_start_date'] ?? date('Y-m-d'))?>">
              <small class="text-muted">Début de l'abonnement</small>
            </div>
            <div class="col-md-3 mb-3">
              <label class="form-label">Montant (DA) <span class="text-danger">*</span></label>
              <input type="text" name="recurring_amount" class="form-control" id="recurringAmount"
                     value="<?=h($_POST['recurring_amount'] ?? '')?>"
                     placeholder="900.00">
            </div>
            <div class="col-md-3 mb-3">
              <label class="form-label">Période <span class="text-danger">*</span></label>
              <select name="recurring_period" class="form-select" id="recurringPeriod">
                <option value="monthly" <?= ($_POST['recurring_period'] ?? 'monthly') === 'monthly' ? 'selected' : '' ?>>Mensuel</option>
                <option value="quarterly" <?= ($_POST['recurring_period'] ?? '') === 'quarterly' ? 'selected' : '' ?>>Trimestriel (3 mois)</option>
                <option value="biannual" <?= ($_POST['recurring_period'] ?? '') === 'biannual' ? 'selected' : '' ?>>Semestriel (6 mois)</option>
                <option value="annual" <?= ($_POST['recurring_period'] ?? '') === 'annual' ? 'selected' : '' ?>>Annuel (12 mois)</option>
              </select>
            </div>
            <div class="col-md-3 mb-3">
              <label class="form-label">Prochaine échéance</label>
              <input type="date" name="next_payment_date" class="form-control"
                     value="<?=h($_POST['next_payment_date'] ?? '')?>">
              <small class="text-muted">Date prochain paiement</small>
            </div>
          </div>
          <div class="row">
            <div class="col-md-12">
              <div class="alert alert-info mb-0">
                <strong><i class="bi bi-calculator"></i> Coût journalier calculé :</strong>
                <span id="dailyCost" class="fs-5 text-primary">-</span>
                <small class="text-muted d-block mt-1">Calculé automatiquement selon le montant et la période</small>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Informations complémentaires -->
    <div class="card mb-3">
      <div class="card-header bg-secondary text-white">
        <h5 class="mb-0"><i class="bi bi-clipboard-check"></i> Informations Complémentaires</h5>
      </div>
      <div class="card-body">
        <div class="row">
          <div class="col-md-4 mb-3">
            <label class="form-label">Numéro de série</label>
            <input type="text" name="serial_number" class="form-control"
                   value="<?=h($_POST['serial_number'] ?? '')?>"
                   placeholder="SN123456789">
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label">Fin de garantie</label>
            <input type="date" name="warranty_end_date" class="form-control"
                   value="<?=h($_POST['warranty_end_date'] ?? '')?>">
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label">Périodicité maintenance</label>
            <input type="text" name="maintenance_schedule" class="form-control"
                   value="<?=h($_POST['maintenance_schedule'] ?? '')?>"
                   placeholder="Ex: Tous les 6 mois">
          </div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Dernière maintenance</label>
            <input type="date" name="last_maintenance_date" class="form-control"
                   value="<?=h($_POST['last_maintenance_date'] ?? '')?>">
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label">Notes diverses</label>
            <textarea name="notes" class="form-control" rows="2"
                      placeholder="Informations complémentaires..."><?=h($_POST['notes'] ?? '')?></textarea>
          </div>
        </div>
      </div>
    </div>

    <div class="d-flex justify-content-between mb-4">
      <a href="list.php" class="btn btn-secondary">
        <i class="bi bi-x-circle"></i> Annuler
      </a>
      <button type="submit" class="btn btn-primary btn-lg">
        <i class="bi bi-save"></i> Enregistrer l'actif
      </button>
    </div>
  </form>
</div>

<script>
// Toggle recurring fields visibility
document.getElementById('isRecurring').addEventListener('change', function() {
  document.getElementById('recurringFields').style.display = this.checked ? 'block' : 'none';
  if (this.checked) {
    calculateDailyCost();
  }
});

// Disable depreciation fields if method is "none"
document.getElementById('depreciationMethod').addEventListener('change', function() {
  const yearsField = document.getElementById('depreciationYears');
  if (this.value === 'none') {
    yearsField.disabled = true;
    yearsField.value = '0';
  } else {
    yearsField.disabled = false;
    if (yearsField.value === '0') {
      yearsField.value = '5.0';
    }
  }
});

// Calculate daily cost based on recurring amount and period
function calculateDailyCost() {
  const amountField = document.getElementById('recurringAmount');
  const periodField = document.getElementById('recurringPeriod');
  const dailyCostSpan = document.getElementById('dailyCost');
  
  const amount = parseFloat(amountField.value.replace(/\s/g, '').replace(',', '.')) || 0;
  const period = periodField.value;
  
  if (amount > 0) {
    let daysInPeriod;
    switch(period) {
      case 'monthly': daysInPeriod = 30; break;
      case 'quarterly': daysInPeriod = 90; break;
      case 'biannual': daysInPeriod = 180; break;
      case 'annual': daysInPeriod = 365; break;
      default: daysInPeriod = 30;
    }
    
    const dailyCost = amount / daysInPeriod;
    dailyCostSpan.textContent = dailyCost.toFixed(2).replace('.', ',') + ' DA/jour';
    dailyCostSpan.classList.add('fw-bold');
  } else {
    dailyCostSpan.textContent = '-';
    dailyCostSpan.classList.remove('fw-bold');
  }
}

// Attach event listeners for calculation
document.getElementById('recurringAmount').addEventListener('input', calculateDailyCost);
document.getElementById('recurringPeriod').addEventListener('change', calculateDailyCost);

// Calculate on page load if recurring is checked
if (document.getElementById('isRecurring').checked) {
  calculateDailyCost();
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
