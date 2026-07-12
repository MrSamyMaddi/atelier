<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

// Données pour le formulaire
$clients = $pdo->query('SELECT id, name FROM clients ORDER BY name')->fetchAll();
$vehicles = $pdo->query('SELECT id, client_id, plate, make, model, vin FROM vehicles ORDER BY plate')->fetchAll();
$categories = $pdo->query('SELECT id, name FROM intervention_categories ORDER BY name')->fetchAll();
$parts_catalog = $pdo->query('SELECT id, name, COALESCE(sale_price, price, 0) as price, purchase_price, sale_price FROM parts ORDER BY name')->fetchAll();
$services_catalog = $pdo->query('SELECT id, name, price FROM services ORDER BY name')->fetchAll();

// Employees for assignment
$employees = $pdo->query('SELECT id, name, default_percent FROM employees ORDER BY name')->fetchAll();
// map for default percent lookup
$employees_map = [];
foreach ($employees as $ee) $employees_map[intval($ee['id'])] = $ee;

$errors = [];
$client_id = null;
$vehicle_id = null;
$category_id = null;
$description = '';
$status = 'pending';
$start_date = date('Y-m-d H:i:s');
$end_date = '';
$intervention_total = '';
$payment_method = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // intervention fields
    $client_id = (isset($_POST['client_id']) && $_POST['client_id'] !== '') ? intval($_POST['client_id']) : null;
    $vehicle_id = (isset($_POST['vehicle_id']) && $_POST['vehicle_id'] !== '') ? intval($_POST['vehicle_id']) : null;
    $category_id = (isset($_POST['category_id']) && $_POST['category_id'] !== '') ? intval($_POST['category_id']) : null;
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'pending';
    $start_date = $_POST['start_date'] ?? date('Y-m-d H:i:s');
    $end_date = $_POST['end_date'] ?? null;
    $intervention_total = trim($_POST['intervention_total'] ?? '');
    $is_paid = isset($_POST['is_paid']) ? 1 : 0;
    $amount_paid_raw = trim($_POST['amount_paid'] ?? '');
    $payment_method = trim($_POST['payment_method'] ?? '');
    require_once __DIR__ . '/../../includes/helpers.php';
    $amount_paid = 0.00;
    if ($amount_paid_raw !== '') {
      $ap = parse_amount($amount_paid_raw);
      if ($ap === false) $errors[] = 'Montant payé invalide'; else $amount_paid = $ap;
    }

    // validate vehicle (optional)
    $vrow = null;
    if ($vehicle_id !== null) {
        $vstmt = $pdo->prepare('SELECT id, plate, vin, client_id FROM vehicles WHERE id = ? LIMIT 1');
        $vstmt->execute([$vehicle_id]);
        $vrow = $vstmt->fetch();
        if (!$vrow) $errors[] = 'Véhicule invalide.';
    }

    // validate category
    if ($category_id !== null) {
        $cstmt = $pdo->prepare('SELECT id FROM intervention_categories WHERE id = ? LIMIT 1');
        $cstmt->execute([$category_id]);
        if (!$cstmt->fetch()) $errors[] = 'Catégorie invalide.';
    }

    // normalize intervention total (optional)
    require_once __DIR__ . '/../../includes/helpers.php';
    $it = parse_amount($intervention_total);
    if ($it === false) $errors[] = 'Montant total invalide';
    else $intervention_total_val = $it;

    // parts arrays
    $parts_names = $_POST['parts_name'] ?? [];
    $parts_unit_prices = $_POST['parts_unit_price'] ?? [];
    $parts_quantities = $_POST['parts_quantity'] ?? [];
    $parts_notes = $_POST['parts_note'] ?? [];
    $parts_part_ids = $_POST['parts_part_id'] ?? [];
    $parts_benefits = $_POST['parts_benefit'] ?? [];

    // services arrays
    $services_names = $_POST['services_name'] ?? [];
    $services_unit_prices = $_POST['services_unit_price'] ?? [];
    $services_quantities = $_POST['services_quantity'] ?? [];
    $services_notes = $_POST['services_note'] ?? [];
    $services_service_ids = $_POST['services_service_id'] ?? [];

    // validate parts/services basic
    $parts_to_insert = [];
    for ($i = 0; $i < count($parts_names); $i++) {
        $name = trim($parts_names[$i] ?? '');
        $up_raw = str_replace(' ', '', ($parts_unit_prices[$i] ?? ''));
        $up_raw = str_replace(',', '.', $up_raw);
        $qty = intval($parts_quantities[$i] ?? 0);
        $note = trim($parts_notes[$i] ?? '');
        $part_id = (isset($parts_part_ids[$i]) && $parts_part_ids[$i] !== '') ? intval($parts_part_ids[$i]) : null;
        $benefit_raw = str_replace(' ', '', ($parts_benefits[$i] ?? '0'));
        $benefit_raw = str_replace(',', '.', $benefit_raw);
        $benefit = is_numeric($benefit_raw) ? number_format((float)$benefit_raw, 2, '.', '') : '0.00';

        if ($name === '') continue; // ignore empty rows
        if ($up_raw === '' || !is_numeric($up_raw)) { $errors[] = "Prix unitaire invalide pour une pièce: " . h($name); break; }
        if ($qty <= 0) { $errors[] = "Quantité invalide pour la pièce: " . h($name); break; }
        $up = number_format((float)$up_raw, 2, '.', '');
        $total = number_format((float)$up * $qty, 2, '.', '');
        $parts_to_insert[] = compact('part_id','name','up','qty','total','note','benefit');
    }

    $services_to_insert = [];
    for ($i = 0; $i < count($services_names); $i++) {
        $name = trim($services_names[$i] ?? '');
        $up_raw = str_replace(' ', '', ($services_unit_prices[$i] ?? ''));
        $up_raw = str_replace(',', '.', $up_raw);
        $qty = intval($services_quantities[$i] ?? 0);
        $note = trim($services_notes[$i] ?? '');
        $service_id = (isset($services_service_ids[$i]) && $services_service_ids[$i] !== '') ? intval($services_service_ids[$i]) : null;

        if ($name === '') continue;
        // Allow empty or 0 prices
        if ($up_raw === '') $up_raw = '0';
        if (!is_numeric($up_raw)) { $errors[] = "Prix unitaire invalide pour un service: " . h($name); break; }
        if ($qty <= 0) { $errors[] = "Quantité invalide pour le service: " . h($name); break; }
        $up = number_format((float)$up_raw, 2, '.', '');
        $total = number_format((float)$up * $qty, 2, '.', '');
        $services_to_insert[] = compact('service_id','name','up','qty','total','note');
    }

    if (empty($errors)) {
        try {
            // Ensure vehicle_id column allows NULL
            try {
                $pdo->exec("ALTER TABLE interventions MODIFY COLUMN vehicle_id INT NULL");
            } catch (Exception $alter_err) {
                // Ignore if already nullable
            }
            
            // Ensure `is_paid` and `amount_paid` columns exist (best-effort)
            try {
                $pdo->exec("ALTER TABLE interventions ADD COLUMN is_paid TINYINT(1) DEFAULT 0");
            } catch (Exception $e) {
                // ignore
            }
            try {
                $pdo->exec("ALTER TABLE interventions ADD COLUMN amount_paid DECIMAL(10,2) DEFAULT 0.00");
            } catch (Exception $e) {
                // ignore
            }
            try {
              $pdo->exec("ALTER TABLE interventions ADD COLUMN payment_method VARCHAR(32) DEFAULT ''");
            } catch (Exception $e) {
              // ignore
            }

            $pdo->beginTransaction();

            // prepare vehicle snapshot (if vehicle selected)
            $vehicle_plate = null;
            $vehicle_vin = null;
            $vehicle_client_name = null;
            if ($vrow) {
                $vehicle_plate = $vrow['plate'] ?? null;
                $vehicle_vin = $vrow['vin'] ?? null;
                if (!empty($vrow['client_id'])) {
                    $cstmt = $pdo->prepare('SELECT name FROM clients WHERE id = ? LIMIT 1');
                    $cstmt->execute([$vrow['client_id']]);
                    $crow = $cstmt->fetch();
                    $vehicle_client_name = $crow['name'] ?? null;
                }
            }

            // insert intervention
            $stmt = $pdo->prepare('INSERT INTO interventions (vehicle_id, user_id, category_id, description, status, start_date, end_date, total, vehicle_plate, vehicle_vin, vehicle_client_name, is_paid, amount_paid, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $vehicle_id,
                $_SESSION['user_id'] ?? null,
                $category_id,
                $description,
                $status,
                $start_date,
                $end_date ?: null,
                $intervention_total_val,
                $vehicle_plate,
                $vehicle_vin,
                $vehicle_client_name
                , $is_paid,
                $amount_paid
              , $payment_method
            ]);
            $intervention_id = $pdo->lastInsertId();

            // insert parts (check if benefit column exists)
            $has_benefit = false;
            try {
                $check_benefit = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '" . DB_NAME . "' AND TABLE_NAME = 'intervention_parts' AND COLUMN_NAME = 'benefit'");
                $has_benefit = $check_benefit->fetchColumn() > 0;
            } catch (Exception $e) {
                // If check fails, assume column doesn't exist
                $has_benefit = false;
            }
            
            if (!$has_benefit) {
                // Add benefit column if it doesn't exist - commit current transaction first
                $pdo->commit();
                try {
                    $pdo->exec("ALTER TABLE intervention_parts ADD COLUMN benefit DECIMAL(10,2) DEFAULT 0.00 AFTER note");
                } catch (Exception $alter_ex) {
                    // Column might already exist or other issue, continue
                }
                // Start new transaction
                $pdo->beginTransaction();
                $has_benefit = true;
            }
            
            if ($has_benefit) {
                $pstmt = $pdo->prepare('INSERT INTO intervention_parts (intervention_id, part_id, name, unit_price, quantity, total, note, benefit) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                foreach ($parts_to_insert as $p) {
                    $pstmt->execute([$intervention_id, $p['part_id'], $p['name'], $p['up'], $p['qty'], $p['total'], $p['note'] ?: null, $p['benefit']]);
                }
            } else {
                $pstmt = $pdo->prepare('INSERT INTO intervention_parts (intervention_id, part_id, name, unit_price, quantity, total, note) VALUES (?, ?, ?, ?, ?, ?, ?)');
                foreach ($parts_to_insert as $p) {
                    $pstmt->execute([$intervention_id, $p['part_id'], $p['name'], $p['up'], $p['qty'], $p['total'], $p['note'] ?: null]);
                }
            }

            // insert services
            $spstmt = $pdo->prepare('INSERT INTO intervention_services (intervention_id, service_id, name, unit_price, quantity, total, note) VALUES (?, ?, ?, ?, ?, ?, ?)');
            foreach ($services_to_insert as $s) {
                $spstmt->execute([$intervention_id, $s['service_id'], $s['name'], $s['up'], $s['qty'], $s['total'], $s['note'] ?: null]);
            }

                // insert assignments (employee_id[], assign_percent[])
                $assign_employee_ids = $_POST['assign_employee_id'] ?? [];
                $assign_percents = $_POST['assign_percent'] ?? [];
                if (!empty($assign_employee_ids)) {
                  $aip = $pdo->prepare('INSERT INTO intervention_assignments (intervention_id, employee_id, percent) VALUES (?, ?, ?)');
                  for ($k = 0; $k < count($assign_employee_ids); $k++) {
                    $eid = intval($assign_employee_ids[$k]);
                    if ($eid <= 0) continue;
                    $pct_raw = isset($assign_percents[$k]) ? str_replace(',', '.', trim($assign_percents[$k])) : '';
                    if ($pct_raw === '' || !is_numeric($pct_raw)) {
                      $pct = 0.0;
                    } else {
                      $pct = number_format((float)$pct_raw, 2, '.', '');
                    }
                    $aip->execute([$intervention_id, $eid, $pct]);
                  }
                }

            $pdo->commit();
            redirectTo('interventions/list.php?id=' . $intervention_id);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Erreur serveur: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?=BASE_URL?>css/status-badges.css">
<div class="d-flex justify-content-between align-items-center mb-4">
  <h2 class="mb-0"><i class="bi bi-plus-circle"></i> Nouvelle intervention</h2>
  <a class="btn btn-outline-secondary" href="<?=h(BASE_URL . 'interventions/list.php')?>">
    <i class="bi bi-arrow-left"></i> Retour à la liste
  </a>
</div>

<?php if ($errors): ?>
  <div class="alert alert-danger">
    <i class="bi bi-exclamation-triangle"></i>
    <?php foreach ($errors as $e) echo '<div>' . h($e) . '</div>'; ?>
  </div>
<?php endif; ?>

<form method="post" id="intervention-form">
  <!-- Section 1: Informations principales -->
  <div class="card mb-4">
    <div class="card-header bg-primary text-white">
      <i class="bi bi-info-circle"></i> Informations principales
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label"><i class="bi bi-person"></i> Client (optionnel)</label>
          <div class="input-group">
            <select id="client-select" name="client_id" class="form-select">
              <option value="">-- Tous / Non mentionné --</option>
              <?php foreach($clients as $c): ?>
                <option value="<?=intval($c['id'])?>" <?= ($client_id !== null && intval($client_id) === intval($c['id'])) ? 'selected' : '' ?>><?=h($c['name'])?></option>
              <?php endforeach; ?>
            </select>
            <button type="button" class="btn btn-success" onclick="openQuickClientModal()" title="Ajouter un client rapide">
              <i class="bi bi-plus-circle"></i>
            </button>
          </div>
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label"><i class="bi bi-car-front"></i> Véhicule (optionnel)</label>
          <div class="input-group">
            <select id="vehicle-select" name="vehicle_id" class="form-select">
              <option value="">-- Non mentionné(e) --</option>
              <?php foreach($vehicles as $v): ?>
                <?php
                  $label = trim(($v['plate'] ?: '') . ' — ' . trim(($v['make'] ?? '') . ' ' . ($v['model'] ?? '')));
                  if ($label === '—') $label = ($v['vin'] ?? 'Véhicule #' . intval($v['id']));
                ?>
                <option value="<?=intval($v['id'])?>" data-client="<?=intval($v['client_id'])?>" <?= ($vehicle_id == $v['id']) ? 'selected' : '' ?>><?=h($label)?></option>
              <?php endforeach; ?>
            </select>
            <button type="button" class="btn btn-success" onclick="openQuickVehicleModal()" title="Ajouter un véhicule rapide">
              <i class="bi bi-plus-circle"></i>
            </button>
          </div>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label"><i class="bi bi-tag"></i> Catégorie</label>
        <div class="input-group">
          <select name="category_id" id="category-select" class="form-select">
            <option value="">-- Non mentionné(e) --</option>
            <?php foreach($categories as $c): ?>
              <option value="<?=intval($c['id'])?>" <?= ($category_id !== null && intval($category_id) === intval($c['id'])) ? 'selected' : '' ?>><?=h($c['name'])?></option>
            <?php endforeach; ?>
          </select>
          <button type="button" class="btn btn-success" onclick="openQuickCategoryModal()" title="Ajouter une catégorie rapide">
            <i class="bi bi-plus-circle"></i>
          </button>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label"><i class="bi bi-file-text"></i> Description</label>
        <textarea name="description" class="form-control" rows="3" placeholder="Décrivez l'intervention..."><?=h($description)?></textarea>
      </div>

      <div class="row">
        <div class="col-md-4 mb-3">
          <label class="form-label"><i class="bi bi-circle-fill"></i> Statut</label>
          <select name="status" class="form-select" id="status-select">
            <?php 
            $status_options = get_status_labels();
            foreach ($status_options as $k=>$vtext): ?>
              <option value="<?=h($k)?>" <?= ($status === $k) ? 'selected' : '' ?>><?=h($vtext)?></option>
            <?php endforeach; ?>
          </select>
          <div class="mt-2">
            <span id="status-preview"></span>
          </div>
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label"><i class="bi bi-calendar-event"></i> Date début</label>
          <input name="start_date" type="datetime-local" class="form-control" value="<?=h(date('Y-m-d\TH:i', strtotime($start_date)))?>">
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label"><i class="bi bi-calendar-check"></i> Date fin</label>
          <input name="end_date" type="datetime-local" class="form-control" value="<?=h($end_date ? date('Y-m-d\TH:i', strtotime($end_date)) : '')?>">
        </div>
      </div>
    </div>
  </div>

  <!-- Section 2: Pièces -->
  <div class="card mb-4">
    <div class="card-header bg-info text-white">
      <i class="bi bi-gear"></i> Pièces utilisées
    </div>
    <div class="card-body">
      <table class="table table-sm table-hover" id="parts-table">
        <thead class="table-light">
          <tr>
            <th width="25%">Catalogue</th>
            <th width="20%">Nom</th>
            <th width="12%" class="text-end">PU (DA)</th>
            <th width="8%" class="text-end">Qté</th>
            <th width="12%" class="text-end">Total (DA)</th>
            <th width="13%" class="text-end">Bénéfice <i class="bi bi-info-circle" title="Affiché uniquement pour les pièces non cataloguées"></i></th>
            <th width="5%"></th>
          </tr>
        </thead>
        <tbody></tbody>
        <tfoot>
          <tr>
            <td colspan="7">
              <button type="button" class="btn btn-sm btn-outline-info" id="add-part">
                <i class="bi bi-plus-circle"></i> Ajouter pièce
              </button>
              <small class="text-muted ms-3">💡 Le champ "Bénéfice" apparaît pour les pièces achetées hors stock avec remises non déclarées au client</small>
            </td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>

  <!-- Section 3: Services -->
  <div class="card mb-4">
    <div class="card-header bg-success text-white">
      <i class="bi bi-tools"></i> Services appliqués
    </div>
    <div class="card-body">
      <table class="table table-sm table-hover" id="services-table">
        <thead class="table-light">
          <tr>
            <th width="30%">Catalogue</th>
            <th width="25%">Nom</th>
            <th width="15%" class="text-end">PU (DA)</th>
            <th width="10%" class="text-end">Qté</th>
            <th width="15%" class="text-end">Total (DA)</th>
            <th width="5%"></th>
          </tr>
        </thead>
        <tbody></tbody>
        <tfoot>
          <tr>
            <td colspan="6">
              <button type="button" class="btn btn-sm btn-outline-success" id="add-service">
                <i class="bi bi-plus-circle"></i> Ajouter service
              </button>
            </td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>

  <!-- Section 4: Assignations -->
  <div class="card mb-4">
    <div class="card-header bg-warning text-dark">
      <i class="bi bi-person-badge"></i> Assignation des employés
    </div>
    <div class="card-body">
      <table class="table table-sm table-hover" id="assignments-table">
        <thead class="table-light">
          <tr>
            <th width="70%">Employé</th>
            <th width="25%" class="text-end">Pourcentage (%)</th>
            <th width="5%"></th>
          </tr>
        </thead>
        <tbody></tbody>
        <tfoot>
          <tr>
            <td colspan="3">
              <button type="button" class="btn btn-sm btn-outline-warning" id="add-assignment">
                <i class="bi bi-plus-circle"></i> Ajouter assignation
              </button>
            </td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>

  <!-- Section 5: Totaux -->
  <div class="card mb-4">
    <div class="card-header bg-secondary text-white">
      <i class="bi bi-cash-stack"></i> Montants et totaux
    </div>
    <div class="card-body">
      <div class="row mb-3">
        <div class="col-md-4">
          <div class="alert alert-info mb-0">
            <strong>Sous-total pièces:</strong><br>
            <span class="h5"><span id="parts-subtotal">0,00</span> DA</span>
          </div>
        </div>
        <div class="col-md-4">
          <div class="alert alert-success mb-0">
            <strong>Sous-total services:</strong><br>
            <span class="h5"><span id="services-subtotal">0,00</span> DA</span>
          </div>
        </div>
        <div class="col-md-4">
          <div class="alert alert-warning mb-0">
            <strong>Total lignes:</strong><br>
            <span class="h5"><span id="lines-subtotal">0,00</span> DA</span>
          </div>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label"><strong><i class="bi bi-currency-exchange"></i> Montant total (intervention) (DA)</strong></label>
        <input name="intervention_total" id="intervention_total" class="form-control form-control-lg" value="<?=h($intervention_total)?>" placeholder="0,00">
        <div class="form-text">Le montant peut être ajusté manuellement. Il se calcule automatiquement si laissé vide.</div>
      </div>
      <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" value="1" id="is_paid" name="is_paid">
        <label class="form-check-label" for="is_paid">Marquer comme payé / Avance</label>
        <div class="form-text">Cochez pour indiquer qu'un acompte a été payé (affichera "Avance" sur la facture).</div>
      </div>
      <div class="mb-3" id="amount-paid-group" style="display:none;">
        <label class="form-label"><i class="bi bi-cash"></i> Montant payé (acompte) (DA)</label>
        <input type="text" name="amount_paid" id="amount_paid" class="form-control" placeholder="0,00" value="">
        <div class="form-text">Entrez le montant avancé par le client.</div>
      </div>
      <div class="mb-3">
        <label class="form-label"><i class="bi bi-credit-card-2-front"></i> Mode de paiement</label>
        <select name="payment_method" class="form-select">
          <option value="" <?=($_POST['payment_method'] ?? '') === '' ? 'selected' : ''?>>-- Non précisé --</option>
          <option value="cash" <?=($_POST['payment_method'] ?? '') === 'cash' ? 'selected' : ''?>>Espèces</option>
          <option value="check" <?=($_POST['payment_method'] ?? '') === 'check' ? 'selected' : ''?>>Chèque</option>
        </select>
      </div>
    </div>
  </div>

  <!-- Boutons d'action -->
  <div class="d-flex gap-2 mb-4">
    <button type="submit" class="btn btn-success btn-lg">
      <i class="bi bi-check-circle"></i> Enregistrer l'intervention
    </button>
    <a class="btn btn-secondary btn-lg" href="<?=h(BASE_URL . 'interventions/list.php')?>">
      <i class="bi bi-x-circle"></i> Annuler
    </a>
  </div>
</form>

<script>
// Status preview
const statusSelect = document.getElementById('status-select');
const statusPreview = document.getElementById('status-preview');

function updateStatusPreview() {
  const selected = statusSelect.value;
  const labels = <?=json_encode(get_status_labels())?>;
  const label = labels[selected] || selected;
  statusPreview.className = 'status-badge status-' + selected;
  statusPreview.textContent = label;
}

if (statusSelect) {
  statusSelect.addEventListener('change', updateStatusPreview);
  updateStatusPreview();
}

// Helpers
function parseNum(v){ v = String(v||'').trim().replace(/\s+/g,'').replace(',', '.'); const n = parseFloat(v); return isNaN(n) ? 0 : n; }
function fmt(n){ return n.toLocaleString('fr-FR', {minimumFractionDigits:2, maximumFractionDigits:2}); }

// Catalog data
const partsCatalog = <?= json_encode($parts_catalog, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
const servicesCatalog = <?= json_encode($services_catalog, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;

// Row templates
function createPartRow(data = {}) {
  const tbody = document.querySelector('#parts-table tbody');
  const tr = document.createElement('tr');
  tr.innerHTML = `
    <td>
      <select class="form-select form-select-sm part-catalog">
        <option value="">--</option>
        ${partsCatalog.map(p => `<option value="${p.id}" data-price="${p.price}" data-purchase="${p.purchase_price||0}" data-sale="${p.sale_price||p.price||0}">${p.name} (${Number(p.price).toLocaleString('fr-FR', {minimumFractionDigits:2})} DA)</option>`).join('')}
      </select>
    </td>
    <td><input name="parts_name[]" class="form-control form-control-sm part-name" value="${(data.name||'').replace(/"/g,'&quot;')}"></td>
    <td class="text-end"><input name="parts_unit_price[]" class="form-control form-control-sm part-up text-end" value="${data.unit_price||''}"></td>
    <td class="text-end"><input name="parts_quantity[]" type="number" min="1" class="form-control form-control-sm part-qty text-end" value="${data.quantity||1}"></td>
    <td class="text-end"><input name="parts_total[]" class="form-control form-control-sm part-total text-end" readonly value="${data.total||'0,00'}"></td>
    <td class="text-end benefit-cell">
      <div class="input-group input-group-sm">
        <input name="parts_benefit[]" type="number" step="0.01" class="form-control form-control-sm part-benefit text-end" value="${data.benefit||'0'}" placeholder="0.00">
        <span class="input-group-text">DA</span>
      </div>
    </td>
    <td><input type="hidden" name="parts_part_id[]" class="part-id" value="${data.part_id||''}"><button type="button" class="btn btn-sm btn-danger remove-row">X</button></td>
  `;
  tbody.appendChild(tr);

  const select = tr.querySelector('.part-catalog');
  const partIdInput = tr.querySelector('.part-id');
  const nameInput = tr.querySelector('.part-name');
  const upInput = tr.querySelector('.part-up');
  const qtyInput = tr.querySelector('.part-qty');
  const totalInput = tr.querySelector('.part-total');
  const benefitCell = tr.querySelector('.benefit-cell');
  const benefitInput = tr.querySelector('.part-benefit');

  if (data.part_id) {
    select.value = data.part_id;
    partIdInput.value = data.part_id;
  }
  if (data.part_id) {
    // if catalog selected, autofill name/price
    const opt = select.selectedOptions[0];
    if (opt && opt.dataset.price) upInput.value = opt.dataset.price;
  }

  // Le champ bénéfice est toujours visible pour toutes les pièces
  // (cataloguées ou non)
  benefitCell.style.display = '';

  // Define recalcRow function before using it
  function recalcRow(){
    const pu = parseNum(upInput.value);
    const q = parseInt(qtyInput.value) || 0;
    const t = pu * q;
    totalInput.value = fmt(t);
    recalcAll();
  }
  
  upInput.addEventListener('input', recalcRow);
  qtyInput.addEventListener('input', recalcRow);

  select.addEventListener('change', function(){
    const opt = this.selectedOptions[0];
    if (!opt) return;
    partIdInput.value = this.value || '';
    if (opt.dataset.price) {
      upInput.value = opt.dataset.price;
    }
    if (opt.textContent && (!nameInput.value || nameInput.value.trim()==='')) {
      // optionally set name if empty
      nameInput.value = opt.textContent.replace(/\s*\(\d+[^\)]*\)$/,'').trim();
    }
    // Calculer automatiquement la marge pour les pièces cataloguées
    if (this.value && opt.dataset.purchase && opt.dataset.sale) {
      const purchasePrice = parseFloat(opt.dataset.purchase) || 0;
      const salePrice = parseFloat(opt.dataset.sale) || 0;
      const margin = salePrice - purchasePrice;
      benefitInput.value = margin.toFixed(2);
    }
    recalcRow(); // Recalculate after price change
  });

  tr.querySelector('.remove-row').addEventListener('click', function(){
    tr.remove();
    recalcAll();
  });

  // initial calc
  recalcRow();
}

function createServiceRow(data = {}) {
  const tbody = document.querySelector('#services-table tbody');
  const tr = document.createElement('tr');
  tr.innerHTML = `
    <td>
      <select class="form-select form-select-sm service-catalog">
        <option value="">--</option>
        ${servicesCatalog.map(s => `<option value="${s.id}" data-price="${s.price}">${s.name} (${Number(s.price).toLocaleString('fr-FR', {minimumFractionDigits:2})} DA)</option>`).join('')}
      </select>
    </td>
    <td><input name="services_name[]" class="form-control form-control-sm service-name" value="${(data.name||'').replace(/"/g,'&quot;')}"></td>
    <td class="text-end"><input name="services_unit_price[]" class="form-control form-control-sm service-up text-end" value="${data.unit_price||''}"></td>
    <td class="text-end"><input name="services_quantity[]" type="number" min="1" class="form-control form-control-sm service-qty text-end" value="${data.quantity||1}"></td>
    <td class="text-end"><input name="services_total[]" class="form-control form-control-sm service-total text-end" readonly value="${data.total||'0,00'}"></td>
    <td><input type="hidden" name="services_service_id[]" class="service-id" value="${data.service_id||''}"><button type="button" class="btn btn-sm btn-danger remove-row">X</button></td>
  `;
  tbody.appendChild(tr);

  const select = tr.querySelector('.service-catalog');
  const servIdInput = tr.querySelector('.service-id');
  const nameInput = tr.querySelector('.service-name');
  const upInput = tr.querySelector('.service-up');
  const qtyInput = tr.querySelector('.service-qty');
  const totalInput = tr.querySelector('.service-total');

  if (data.service_id) {
    select.value = data.service_id;
    servIdInput.value = data.service_id;
  }
  if (data.service_id) {
    const opt = select.selectedOptions[0];
    if (opt && opt.dataset.price) upInput.value = opt.dataset.price;
  }

  select.addEventListener('change', function(){
    const opt = this.selectedOptions[0];
    if (!opt) return;
    servIdInput.value = this.value || '';
    if (opt.dataset.price) upInput.value = opt.dataset.price;
    if (opt.textContent && (!nameInput.value || nameInput.value.trim()==='')) {
      nameInput.value = opt.textContent.replace(/\s*\(\d+[^\)]*\)$/,'').trim();
    }
    recalcAll();
  });

  function recalcRow(){
    const pu = parseNum(upInput.value);
    const q = parseInt(qtyInput.value) || 0;
    const t = pu * q;
    totalInput.value = fmt(t);
    recalcAll();
  }
  upInput.addEventListener('input', recalcRow);
  qtyInput.addEventListener('input', recalcRow);

  tr.querySelector('.remove-row').addEventListener('click', function(){
    tr.remove();
    recalcAll();
  });

  recalcRow();
}

// recalc totals
function recalcAll(){
  let partsSum = 0, servicesSum = 0;
  document.querySelectorAll('.part-total').forEach(el => { partsSum += parseNum(el.value); });
  document.querySelectorAll('.service-total').forEach(el => { servicesSum += parseNum(el.value); });
  const lines = partsSum + servicesSum;
  document.getElementById('parts-subtotal').textContent = fmt(partsSum);
  document.getElementById('services-subtotal').textContent = fmt(servicesSum);
  document.getElementById('lines-subtotal').textContent = fmt(lines);

  // Always update intervention_total automatically
  const itEl = document.getElementById('intervention_total');
  if (itEl) {
    itEl.value = fmt(lines);
  }
}

// init handlers
document.getElementById('add-part').addEventListener('click', function(){ createPartRow(); });
document.getElementById('add-service').addEventListener('click', function(){ createServiceRow(); });

// prepopulate with one empty row
createPartRow();
createServiceRow();

// show/hide amount_paid when is_paid toggled
const isPaidCheckbox = document.getElementById('is_paid');
const amountPaidGroup = document.getElementById('amount-paid-group');
const amountPaidInput = document.getElementById('amount_paid');
if (isPaidCheckbox) {
  isPaidCheckbox.addEventListener('change', function(){
    if (this.checked) amountPaidGroup.style.display = '';
    else amountPaidGroup.style.display = 'none';
  });
}
if (amountPaidInput) {
  amountPaidInput.addEventListener('input', function(){
    const v = parseNum(this.value);
    if (v > 0) isPaidCheckbox.checked = true;
  });
  amountPaidInput.addEventListener('blur', function(){ this.value = fmt(parseNum(this.value)); });
}

(function(){
  // client -> vehicle filter
  const clientSel = document.getElementById('client-select');
  const vehicleSel = document.getElementById('vehicle-select');
  function filterVehicles(){
    const client = clientSel.value;
    for (const opt of vehicleSel.options) {
      const optClient = opt.getAttribute('data-client') || '';
      if (!opt.value) { opt.hidden = false; opt.disabled = false; continue; }
      if (client === '' || String(optClient) === String(client)) { opt.hidden = false; opt.disabled = false; }
      else { opt.hidden = true; opt.disabled = true; }
    }
    if (vehicleSel.selectedOptions.length && vehicleSel.selectedOptions[0].disabled) vehicleSel.value = '';
  }
  clientSel.addEventListener('change', filterVehicles);
  filterVehicles();
})();
// Assignments UI
const employeesList = <?= json_encode($employees, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
function createAssignmentRow(data = {}){
  const tbody = document.querySelector('#assignments-table tbody');
  const tr = document.createElement('tr');
  tr.innerHTML = `
    <td>
      <select name="assign_employee_id[]" class="form-select form-select-sm assign-employee">
        <option value="">--</option>
        ${employeesList.map(e => `<option value="${e.id}" data-default="${e.default_percent}">${e.name}</option>`).join('')}
      </select>
    </td>
    <td class="text-end"><input name="assign_percent[]" class="form-control form-control-sm assign-percent text-end" value="${data.percent||''}"></td>
    <td><button type="button" class="btn btn-sm btn-danger remove-row">X</button></td>
  `;
  tbody.appendChild(tr);
  const sel = tr.querySelector('.assign-employee');
  const pct = tr.querySelector('.assign-percent');
  // Removed auto-fill of default percentage
  tr.querySelector('.remove-row').addEventListener('click', function(){ tr.remove(); });
}
document.getElementById('add-assignment').addEventListener('click', function(){ createAssignmentRow(); });
// add one empty row by default
createAssignmentRow();

// ========== QUICK CREATE MODALS ==========
function openQuickCategoryModal() {
  const modal = document.createElement('div');
  modal.className = 'modal fade';
  modal.innerHTML = `
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title"><i class="bi bi-tag"></i> Ajouter une catégorie rapide</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div id="quick-category-error" class="alert alert-danger" style="display:none;"></div>
          <div class="mb-3">
            <label class="form-label">Nom de la catégorie *</label>
            <input type="text" id="quick-category-name" class="form-control" placeholder="Ex: Révision, Pneus..." autofocus>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
          <button type="button" class="btn btn-success" onclick="saveQuickCategory()">
            <i class="bi bi-check-circle"></i> Créer
          </button>
        </div>
      </div>
    </div>
  `;
  document.body.appendChild(modal);
  const bsModal = new bootstrap.Modal(modal);
  bsModal.show();
  modal.addEventListener('hidden.bs.modal', () => modal.remove());
}

function saveQuickCategory() {
  const name = document.getElementById('quick-category-name').value.trim();
  const errorDiv = document.getElementById('quick-category-error');
  
  if (!name) {
    errorDiv.textContent = 'Le nom est requis';
    errorDiv.style.display = 'block';
    return;
  }
  
  fetch('<?=BASE_URL?>interventions/ajax_quick_category.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'name=' + encodeURIComponent(name)
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      const select = document.getElementById('category-select');
      const option = document.createElement('option');
      option.value = data.id;
      option.textContent = data.name;
      option.selected = true;
      select.appendChild(option);
      bootstrap.Modal.getInstance(document.querySelector('.modal.show')).hide();
    } else {
      errorDiv.textContent = data.error;
      errorDiv.style.display = 'block';
    }
  });
}

function openQuickClientModal() {
  const modal = document.createElement('div');
  modal.className = 'modal fade';
  modal.innerHTML = `
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title"><i class="bi bi-person"></i> Ajouter un client rapide</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div id="quick-client-error" class="alert alert-danger" style="display:none;"></div>
          <div class="mb-3">
            <label class="form-label">Nom *</label>
            <input type="text" id="quick-client-name" class="form-control" placeholder="Nom du client" autofocus>
          </div>
          <div class="mb-3">
            <label class="form-label">Téléphone</label>
            <input type="tel" id="quick-client-phone" class="form-control" placeholder="Ex: 0555123456">
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" id="quick-client-email" class="form-control" placeholder="email@exemple.com">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
          <button type="button" class="btn btn-success" onclick="saveQuickClient()">
            <i class="bi bi-check-circle"></i> Créer
          </button>
        </div>
      </div>
    </div>
  `;
  document.body.appendChild(modal);
  const bsModal = new bootstrap.Modal(modal);
  bsModal.show();
  modal.addEventListener('hidden.bs.modal', () => modal.remove());
}

function saveQuickClient() {
  const name = document.getElementById('quick-client-name').value.trim();
  const phone = document.getElementById('quick-client-phone').value.trim();
  const email = document.getElementById('quick-client-email').value.trim();
  const errorDiv = document.getElementById('quick-client-error');
  
  if (!name) {
    errorDiv.textContent = 'Le nom est requis';
    errorDiv.style.display = 'block';
    return;
  }
  
  const formData = new URLSearchParams();
  formData.append('name', name);
  formData.append('phone', phone);
  formData.append('email', email);
  
  fetch('<?=BASE_URL?>clients/ajax_quick_create.php', {
    method: 'POST',
    body: formData
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      const select = document.getElementById('client-select');
      const option = document.createElement('option');
      option.value = data.id;
      option.textContent = data.name;
      option.selected = true;
      select.appendChild(option);
      select.dispatchEvent(new Event('change'));
      bootstrap.Modal.getInstance(document.querySelector('.modal.show')).hide();
    } else {
      errorDiv.textContent = data.error;
      errorDiv.style.display = 'block';
    }
  });
}

function openQuickVehicleModal() {
  const modal = document.createElement('div');
  modal.className = 'modal fade';
  modal.innerHTML = `
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header bg-success text-white">
          <h5 class="modal-title"><i class="bi bi-car-front"></i> Ajouter un véhicule rapide</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div id="quick-vehicle-error" class="alert alert-danger" style="display:none;"></div>
          <div class="mb-3">
            <label class="form-label">Client (optionnel)</label>
            <select id="quick-vehicle-client" class="form-select">
              <option value="">-- Non mentionné --</option>
              ${Array.from(document.getElementById('client-select').options).slice(1).map(o => 
                `<option value="${o.value}">${o.textContent}</option>`
              ).join('')}
            </select>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Plaque</label>
              <input type="text" id="quick-vehicle-plate" class="form-control" placeholder="Ex: 123456-16">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">VIN</label>
              <input type="text" id="quick-vehicle-vin" class="form-control" placeholder="Numéro châssis">
            </div>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Marque</label>
              <input type="text" id="quick-vehicle-make" class="form-control" placeholder="Ex: Renault">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Modèle</label>
              <input type="text" id="quick-vehicle-model" class="form-control" placeholder="Ex: Clio">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
          <button type="button" class="btn btn-success" onclick="saveQuickVehicle()">
            <i class="bi bi-check-circle"></i> Créer
          </button>
        </div>
      </div>
    </div>
  `;
  document.body.appendChild(modal);
  const bsModal = new bootstrap.Modal(modal);
  bsModal.show();
  
  // Pre-select current client if any
  const currentClient = document.getElementById('client-select').value;
  if (currentClient) {
    setTimeout(() => {
      document.getElementById('quick-vehicle-client').value = currentClient;
    }, 50);
  }
  
  modal.addEventListener('hidden.bs.modal', () => modal.remove());
}

function saveQuickVehicle() {
  const clientId = document.getElementById('quick-vehicle-client').value;
  const plate = document.getElementById('quick-vehicle-plate').value.trim();
  const vin = document.getElementById('quick-vehicle-vin').value.trim();
  const make = document.getElementById('quick-vehicle-make').value.trim();
  const model = document.getElementById('quick-vehicle-model').value.trim();
  const errorDiv = document.getElementById('quick-vehicle-error');
  
  const formData = new URLSearchParams();
  formData.append('client_id', clientId);
  formData.append('plate', plate);
  formData.append('vin', vin);
  formData.append('make', make);
  formData.append('model', model);
  
  fetch('<?=BASE_URL?>vehicles/ajax_quick_create.php', {
    method: 'POST',
    body: formData
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      const select = document.getElementById('vehicle-select');
      const option = document.createElement('option');
      option.value = data.id;
      option.textContent = data.label;
      option.setAttribute('data-client', data.client_id || '');
      option.selected = true;
      select.appendChild(option);
      bootstrap.Modal.getInstance(document.querySelector('.modal.show')).hide();
    } else {
      errorDiv.textContent = data.error;
      errorDiv.style.display = 'block';
    }
  });
}

</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
