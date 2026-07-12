<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id']) ? intval($_POST['id']) : 0);
if ($id <= 0) { echo "Intervention introuvable."; exit; }

// Load catalogs & lists
$vehicles = $pdo->query('SELECT id, client_id, plate, make, model, vin FROM vehicles ORDER BY plate')->fetchAll();
$clients = $pdo->query('SELECT id, name FROM clients ORDER BY name')->fetchAll();
$categories = $pdo->query('SELECT id, name FROM intervention_categories ORDER BY name')->fetchAll();
$parts_catalog = $pdo->query('SELECT id, name, COALESCE(sale_price, price, 0) as price, purchase_price, sale_price FROM parts ORDER BY name')->fetchAll();
$services_catalog = $pdo->query('SELECT id, name, price FROM services ORDER BY name')->fetchAll();

// Employees for assignment
$employees = $pdo->query('SELECT id, name, default_percent FROM employees ORDER BY name')->fetchAll();
$employees_map = [];
foreach ($employees as $ee) $employees_map[intval($ee['id'])] = $ee;

// existing assignments for this intervention
$aStmt = $pdo->prepare('SELECT ia.*, e.name AS employee_name FROM intervention_assignments ia JOIN employees e ON ia.employee_id = e.id WHERE ia.intervention_id = ? ORDER BY ia.id');
$aStmt->execute([$id]);
$existing_assignments = $aStmt->fetchAll();

$stmt = $pdo->prepare('SELECT * FROM interventions WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$intervention = $stmt->fetch();
if (!$intervention) { echo "Intervention introuvable."; exit; }

// Si cette intervention est liée à une vérification kilométrage, rediriger vers la liste
if (!empty($intervention['verification_id'])) {
    header('Location: verification_kilometrage_list.php?msg=edit');
    exit;
}

// fetch existing parts/services
$parts_rows = $pdo->prepare('SELECT * FROM intervention_parts WHERE intervention_id = ? ORDER BY id');
$parts_rows->execute([$id]);
$parts_rows = $parts_rows->fetchAll();

$services_rows = $pdo->prepare('SELECT * FROM intervention_services WHERE intervention_id = ? ORDER BY id');
$services_rows->execute([$id]);
$services_rows = $services_rows->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // same processing as create but update
    $client_id = (isset($_POST['client_id']) && $_POST['client_id'] !== '') ? intval($_POST['client_id']) : null;
    $vehicle_id = (isset($_POST['vehicle_id']) && $_POST['vehicle_id'] !== '') ? intval($_POST['vehicle_id']) : null;
    $category_id = (isset($_POST['category_id']) && $_POST['category_id'] !== '') ? intval($_POST['category_id']) : null;
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? $intervention['status'];
    $start_date = $_POST['start_date'] ?? $intervention['start_date'];
    $end_date = $_POST['end_date'] ?? $intervention['end_date'];
    $created_at_input = trim($_POST['created_at'] ?? '');
    $created_at = null;
    if ($created_at_input !== '') {
      $t = strtotime($created_at_input);
      if ($t !== false) $created_at = date('Y-m-d H:i:s', $t);
    }
    $intervention_total = trim($_POST['intervention_total'] ?? '');
    $is_paid = isset($_POST['is_paid']) ? 1 : 0;
    $amount_paid_raw = trim($_POST['amount_paid'] ?? '');
    $amount_paid = 0.00;
    if ($amount_paid_raw !== '') {
      $ap = str_replace(' ', '', $amount_paid_raw);
      $ap = str_replace(',', '.', $ap);
      $ap = preg_replace('/[^\d.-]/', '', $ap);
      if ($ap === '') $amount_paid = 0.00;
      elseif (!is_numeric($ap)) $errors[] = 'Montant payé invalide';
      else $amount_paid = number_format((float)$ap, 2, '.', '');
    }

    // validate vehicle
    if ($vehicle_id === null) { $errors[] = 'Véhicule requis.'; }
    else {
        $vstmt = $pdo->prepare('SELECT id, plate, vin, client_id FROM vehicles WHERE id = ? LIMIT 1');
        $vstmt->execute([$vehicle_id]);
        $vrow = $vstmt->fetch();
        if (!$vrow) $errors[] = 'Véhicule invalide.';
    }

    // normalize total
    $it = str_replace(' ', '', $intervention_total);
    $it = str_replace(',', '.', $it);
    // Supprimer tout caractère non numérique sauf le point et le signe moins
    $it = preg_replace('/[^\d.-]/', '', $it);
    if ($it === '') $intervention_total_val = 0.00;
    elseif (!is_numeric($it)) $errors[] = 'Montant total invalide';
    else $intervention_total_val = number_format((float)$it, 2, '.', '');

    // gather parts/services from POST
    $parts_names = $_POST['parts_name'] ?? [];
    $parts_unit_prices = $_POST['parts_unit_price'] ?? [];
    $parts_quantities = $_POST['parts_quantity'] ?? [];
    $parts_notes = $_POST['parts_note'] ?? [];
    $parts_part_ids = $_POST['parts_part_id'] ?? [];
    $parts_benefits = $_POST['parts_benefit'] ?? [];

    $services_names = $_POST['services_name'] ?? [];
    $services_unit_prices = $_POST['services_unit_price'] ?? [];
    $services_quantities = $_POST['services_quantity'] ?? [];
    $services_notes = $_POST['services_note'] ?? [];
    $services_service_ids = $_POST['services_service_id'] ?? [];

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
        
        if ($name === '') continue;
        if ($up_raw === '' || !is_numeric($up_raw)) { $errors[] = "Prix unitaire invalide pour une pièce: " . h($name); break; }
        if ($qty <= 0) { $errors[] = "Quantité invalide pour la pièce: " . h($name); break; }
        // validate part_id: if provided but doesn't exist, set to null to avoid FK error
        if ($part_id !== null) {
            $chk = $pdo->prepare('SELECT id FROM parts WHERE id = ? LIMIT 1');
            $chk->execute([$part_id]);
            if (!$chk->fetch()) $part_id = null;
        }
        $up = number_format((float)$up_raw, 2, '.', '');
        $total = number_format((float)$up * $qty, 2, '.', '');
        $parts_to_insert[] = ['part_id'=>$part_id,'name'=>$name,'up'=>$up,'qty'=>$qty,'total'=>$total,'note'=>$note,'benefit'=>$benefit];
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
        // validate service_id: if provided but doesn't exist, set to null to avoid FK error
        if ($service_id !== null) {
            $chk = $pdo->prepare('SELECT id FROM services WHERE id = ? LIMIT 1');
            $chk->execute([$service_id]);
            if (!$chk->fetch()) $service_id = null;
        }
        $up = number_format((float)$up_raw, 2, '.', '');
        $total = number_format((float)$up * $qty, 2, '.', '');
        $services_to_insert[] = ['service_id'=>$service_id,'name'=>$name,'up'=>$up,'qty'=>$qty,'total'=>$total,'note'=>$note];
    }

    if (empty($errors)) {
        try {
            // Calculer automatiquement le total depuis les pièces et services
            $calculated_total = 0.00;
            foreach ($parts_to_insert as $p) {
                $calculated_total += (float)$p['total'];
            }
            foreach ($services_to_insert as $s) {
                $calculated_total += (float)$s['total'];
            }
            
            // Utiliser le total calculé si le champ intervention_total est vide ou 0
            if (empty($intervention_total_val) || $intervention_total_val == 0) {
                $intervention_total_val = number_format($calculated_total, 2, '.', '');
            }
            
            // Ensure `is_paid` and `amount_paid` columns exist (best-effort)
            try { $pdo->exec("ALTER TABLE interventions ADD COLUMN is_paid TINYINT(1) DEFAULT 0"); } catch (Exception $e) {}
            try { $pdo->exec("ALTER TABLE interventions ADD COLUMN amount_paid DECIMAL(10,2) DEFAULT 0.00"); } catch (Exception $e) {}

            $pdo->beginTransaction();

            // snapshot from vehicle
            $vehicle_plate = $vrow['plate'] ?? null;
            $vehicle_vin = $vrow['vin'] ?? null;
            $vehicle_client_name = null;
            if (!empty($vrow['client_id'])) {
                $cstmt = $pdo->prepare('SELECT name FROM clients WHERE id = ? LIMIT 1');
                $cstmt->execute([$vrow['client_id']]);
                $crow = $cstmt->fetch();
                $vehicle_client_name = $crow['name'] ?? null;
            }

            // update intervention
            if ($created_at !== null) {
              $ustmt = $pdo->prepare('UPDATE interventions SET vehicle_id = ?, user_id = ?, category_id = ?, description = ?, status = ?, start_date = ?, end_date = ?, total = ?, vehicle_plate = ?, vehicle_vin = ?, vehicle_client_name = ?, created_at = ?, is_paid = ?, amount_paid = ? WHERE id = ?');
              $ustmt->execute([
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
                $vehicle_client_name,
                $created_at,
                $is_paid,
                $amount_paid,
                $id
              ]);
            } else {
              $ustmt = $pdo->prepare('UPDATE interventions SET vehicle_id = ?, user_id = ?, category_id = ?, description = ?, status = ?, start_date = ?, end_date = ?, total = ?, vehicle_plate = ?, vehicle_vin = ?, vehicle_client_name = ?, is_paid = ?, amount_paid = ? WHERE id = ?');
              $ustmt->execute([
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
                $vehicle_client_name,
                $is_paid,
                $amount_paid,
                $id
              ]);
            }

            // delete existing items then re-insert (simpler)
            $pdo->prepare('DELETE FROM intervention_parts WHERE intervention_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM intervention_services WHERE intervention_id = ?')->execute([$id]);

            // Check if benefit column exists
            $has_benefit = false;
            try {
                $check_benefit = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '" . DB_NAME . "' AND TABLE_NAME = 'intervention_parts' AND COLUMN_NAME = 'benefit'");
                $has_benefit = $check_benefit->fetchColumn() > 0;
            } catch (Exception $e) {
                $has_benefit = false;
            }
            
            if ($has_benefit) {
                $pstmt = $pdo->prepare('INSERT INTO intervention_parts (intervention_id, part_id, name, unit_price, quantity, total, note, benefit) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                foreach ($parts_to_insert as $p) {
                    $pstmt->execute([$id, $p['part_id'], $p['name'], $p['up'], $p['qty'], $p['total'], $p['note'] ?: null, $p['benefit']]);
                }
            } else {
                $pstmt = $pdo->prepare('INSERT INTO intervention_parts (intervention_id, part_id, name, unit_price, quantity, total, note) VALUES (?, ?, ?, ?, ?, ?, ?)');
                foreach ($parts_to_insert as $p) {
                    $pstmt->execute([$id, $p['part_id'], $p['name'], $p['up'], $p['qty'], $p['total'], $p['note'] ?: null]);
                }
            }

            $spstmt = $pdo->prepare('INSERT INTO intervention_services (intervention_id, service_id, name, unit_price, quantity, total, note) VALUES (?, ?, ?, ?, ?, ?, ?)');
            foreach ($services_to_insert as $s) {
                $spstmt->execute([$id, $s['service_id'], $s['name'], $s['up'], $s['qty'], $s['total'], $s['note'] ?: null]);
            }

            // update assignments: delete old and insert new
            $pdo->prepare('DELETE FROM intervention_assignments WHERE intervention_id = ?')->execute([$id]);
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
                $aip->execute([$id, $eid, $pct]);
              }
            }

            $pdo->commit();
            redirectTo('interventions/list.php?id=' . $id);
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Erreur serveur: ' . $e->getMessage();
        }
    }
} else {
    // prefill form values from intervention
    $client_id = null;
    if ($intervention['vehicle_id']) {
        $vstmt2 = $pdo->prepare('SELECT client_id FROM vehicles WHERE id = ? LIMIT 1');
        $vstmt2->execute([$intervention['vehicle_id']]);
        $vrow2 = $vstmt2->fetch();
        $client_id = $vrow2 ? $vrow2['client_id'] : null;
    }
    $vehicle_id = $intervention['vehicle_id'];
    $category_id = $intervention['category_id'];
    $description = $intervention['description'];
    $status = $intervention['status'];
    $start_date = $intervention['start_date'];
    $end_date = $intervention['end_date'];
    $intervention_total = isset($intervention['total']) ? number_format((float)$intervention['total'], 2, ',', '') : '';
    $is_paid = !empty($intervention['is_paid']) ? 1 : 0;
    $amount_paid = isset($intervention['amount_paid']) ? number_format((float)$intervention['amount_paid'], 2, ',', '') : '';
}

require_once __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?=BASE_URL?>css/status-badges.css">
<h2>Éditer intervention</h2>

<?php if ($errors): ?>
  <div class="alert alert-danger"><?php foreach ($errors as $e) echo '<div>' . h($e) . '</div>'; ?></div>
<?php endif; ?>

<form method="post" id="intervention-form">
  <input type="hidden" name="id" value="<?=intval($id)?>">

  <div class="row">
    <div class="col-md-6 mb-3">
      <label class="form-label">Client (optionnel)</label>
      <select id="client-select" name="client_id" class="form-select">
        <option value="">-- Tous / Non mentionné --</option>
        <?php foreach($clients as $c): ?>
          <option value="<?=intval($c['id'])?>" <?= ($client_id !== null && intval($client_id) === intval($c['id'])) ? 'selected' : '' ?>><?=h($c['name'])?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-6 mb-3">
      <label class="form-label">Véhicule</label>
      <select id="vehicle-select" name="vehicle_id" class="form-select" required>
        <option value="">-- Choisir un véhicule --</option>
        <?php foreach($vehicles as $v): ?>
          <?php
            $label = trim(($v['plate'] ?: '') . ' — ' . trim(($v['make'] ?? '') . ' ' . ($v['model'] ?? '')));
            if ($label === '—') $label = ($v['vin'] ?? 'Véhicule #' . intval($v['id']));
          ?>
          <option value="<?=intval($v['id'])?>" data-client="<?=intval($v['client_id'])?>" <?= ($vehicle_id == $v['id']) ? 'selected' : '' ?>><?=h($label)?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div class="mb-3">
    <label class="form-label">Catégorie</label>
    <select name="category_id" class="form-select">
      <option value="">-- Non catégorisé --</option>
      <?php foreach($categories as $c): ?>
        <option value="<?=intval($c['id'])?>" <?= ($category_id !== null && intval($category_id) === intval($c['id'])) ? 'selected' : '' ?>><?=h($c['name'])?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="mb-3">
    <label class="form-label">Description</label>
    <textarea name="description" class="form-control" rows="3"><?=h($description)?></textarea>
  </div>

  <div class="row mb-3">
    <div class="col-md-4">
      <label class="form-label">Statut</label>
      <select name="status" class="form-select" id="status-select">
        <?php 
        $status_options = get_status_labels();
        foreach ($status_options as $k=>$vtext): ?>
          <option value="<?=h($k)?>" <?= ($status === $k) ? 'selected' : '' ?>><?=h($vtext)?></option>
        <?php endforeach; ?>
      </select>
      <div class="mt-2">
        <span id="status-preview"></span>
      </div>
    </div>
    <div class="col-md-4">
      <label class="form-label">Date début</label>
      <input name="start_date" class="form-control" value="<?=h($start_date)?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">Date fin</label>
      <input name="end_date" class="form-control" value="<?=h($end_date)?>">
    </div>
  </div>
  <div class="mb-3">
    <label class="form-label">Date (création)</label>
    <input name="created_at" type="datetime-local" class="form-control" value="<?= isset($created_at) && $created_at ? date('Y-m-d\\TH:i', strtotime($created_at)) : '' ?>">
    <div class="form-text">Modifier la date de création si besoin.</div>
  </div>

  <h5>Pièces utilisées</h5>
  <table class="table table-sm" id="parts-table">
    <thead><tr><th width="25%">Catalogue</th><th width="20%">Nom</th><th width="12%" class="text-end">PU (DA)</th><th width="8%" class="text-end">Qté</th><th width="12%" class="text-end">Total (DA)</th><th width="13%" class="text-end">Bénéfice</th><th width="5%"></th></tr></thead>
    <tbody>
      <!-- prefill rows from $parts_rows -->
    <?php foreach ($parts_rows as $pr): ?>
      <tr>
        <td>
          <select class="form-select form-select-sm part-catalog">
            <option value="">--</option>
            <?php foreach($parts_catalog as $pc): ?>
              <option value="<?=intval($pc['id'])?>" data-price="<?=h($pc['price'])?>" <?= ($pr['part_id'] == $pc['id']) ? 'selected' : '' ?>><?=h($pc['name'])?> (<?=h(number_format($pc['price'],2,',',' '))?> DA)</option>
            <?php endforeach; ?>
          </select>
        </td>
        <td><input name="parts_name[]" class="form-control form-control-sm part-name" value="<?=h($pr['name'])?>"></td>
        <td class="text-end"><input name="parts_unit_price[]" class="form-control form-control-sm part-up text-end" value="<?=h(number_format($pr['unit_price'],2,',',' '))?>"></td>
        <td class="text-end"><input name="parts_quantity[]" type="number" min="1" class="form-control form-control-sm part-qty text-end" value="<?=intval($pr['quantity'])?>"></td>
        <td class="text-end"><input name="parts_total[]" class="form-control form-control-sm part-total text-end" readonly value="<?=h(number_format($pr['total'],2,',',' '))?>"></td>
        <td class="text-end benefit-cell">
          <div class="input-group input-group-sm">
            <input name="parts_benefit[]" type="number" step="0.01" class="form-control form-control-sm part-benefit text-end" value="<?=h($pr['benefit'] ?? '0')?>" placeholder="0.00">
            <span class="input-group-text">DA</span>
          </div>
        </td>
        <td><input type="hidden" name="parts_part_id[]" class="part-id" value="<?=intval($pr['part_id'])?>"><button type="button" class="btn btn-sm btn-danger remove-row">X</button></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><td colspan="7"><button type="button" class="btn btn-sm btn-outline-primary" id="add-part">Ajouter pièce</button></td></tr>
    </tfoot>
  </table>

  <h5>Services appliqués</h5>
  <table class="table table-sm" id="services-table">
    <thead><tr><th>Catalogue</th><th>Nom</th><th class="text-end">PU (DA)</th><th class="text-end">Qté</th><th class="text-end">Total (DA)</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($services_rows as $sr): ?>
      <tr>
        <td>
          <select class="form-select form-select-sm service-catalog">
            <option value="">--</option>
            <?php foreach($services_catalog as $sc): ?>
              <option value="<?=intval($sc['id'])?>" data-price="<?=h($sc['price'])?>" <?= ($sr['service_id'] == $sc['id']) ? 'selected' : '' ?>><?=h($sc['name'])?> (<?=h(number_format($sc['price'],2,',',' '))?> DA)</option>
            <?php endforeach; ?>
          </select>
        </td>
        <td><input name="services_name[]" class="form-control form-control-sm service-name" value="<?=h($sr['name'])?>"></td>
        <td class="text-end"><input name="services_unit_price[]" class="form-control form-control-sm service-up text-end" value="<?=h(number_format($sr['unit_price'],2,',',' '))?>"></td>
        <td class="text-end"><input name="services_quantity[]" type="number" min="1" class="form-control form-control-sm service-qty text-end" value="<?=intval($sr['quantity'])?>"></td>
        <td class="text-end"><input name="services_total[]" class="form-control form-control-sm service-total text-end" readonly value="<?=h(number_format($sr['total'],2,',',' '))?>"></td>
        <td><input type="hidden" name="services_service_id[]" class="service-id" value="<?=intval($sr['service_id'])?>"><button type="button" class="btn btn-sm btn-danger remove-row">X</button></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><td colspan="6"><button type="button" class="btn btn-sm btn-outline-primary" id="add-service">Ajouter service</button></td></tr>
    </tfoot>
  </table>

  <div class="mb-3">
    <label class="form-label">Montant total (intervention) (DA)</label>
    <input name="intervention_total" id="intervention_total" class="form-control" value="<?=h($intervention_total)?>" placeholder="0,00">
    <div class="form-text">Le montant peut être ajusté manuellement.</div>
  </div>
  <div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" value="1" id="is_paid" name="is_paid" <?= $is_paid ? 'checked' : '' ?>>
    <label class="form-check-label" for="is_paid">Marquer comme payé / Avance</label>
    <div class="form-text">Cochez pour indiquer qu'un acompte a été payé (affichera "Avance" sur la facture).</div>
  </div>
  <div class="mb-3" id="amount-paid-group" style="display:none;">
    <label class="form-label"><i class="bi bi-cash"></i> Montant payé (acompte) (DA)</label>
    <input type="text" name="amount_paid" id="amount_paid" class="form-control" placeholder="0,00" value="<?=h($amount_paid)?>">
    <div class="form-text">Entrez le montant avancé par le client.</div>
  </div>

  <div class="mb-3">
    <strong>Sous-total pièces:</strong> <span id="parts-subtotal">0,00</span> DA —
    <strong>Sous-total services:</strong> <span id="services-subtotal">0,00</span> DA —
    <strong>Total lignes:</strong> <span id="lines-subtotal">0,00</span> DA
  </div>

  <h5>Assignations</h5>
  <p class="text-muted">Assigner cette intervention à un ou plusieurs employés et définir leur pourcentage.</p>
  <table class="table table-sm" id="assignments-table">
    <thead><tr><th>Employé</th><th class="text-end">%</th><th></th></tr></thead>
    <tbody>
      <?php if (!empty($existing_assignments)): foreach ($existing_assignments as $as): ?>
        <tr>
          <td>
            <select name="assign_employee_id[]" class="form-select form-select-sm assign-employee">
              <option value="">--</option>
              <?php foreach ($employees as $ee): ?>
                <option value="<?=intval($ee['id'])?>" data-default="<?=h($ee['default_percent'])?>" <?= ($as['employee_id'] == $ee['id']) ? 'selected' : '' ?>><?=h($ee['name'])?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td class="text-end"><input name="assign_percent[]" class="form-control form-control-sm assign-percent text-end" value="<?=h(number_format($as['percent'],2,',',' '))?>"></td>
          <td><button type="button" class="btn btn-sm btn-danger remove-row">X</button></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
    <tfoot>
      <tr><td colspan="3"><button type="button" class="btn btn-sm btn-outline-primary" id="add-assignment">Ajouter assignation</button></td></tr>
    </tfoot>
  </table>

  <button class="btn btn-success">Sauvegarder</button>
  <a class="btn btn-secondary" href="<?=h(BASE_URL . 'interventions/list.php?id=' . intval($id))?>">Annuler</a>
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

// reuse same JS logic as create but also handle prefilled rows
function parseNum(v){ v = String(v||'').trim().replace(/\s+/g,'').replace(',', '.'); const n = parseFloat(v); return isNaN(n) ? 0 : n; }
function fmt(n){ return n.toLocaleString('fr-FR', {minimumFractionDigits:2, maximumFractionDigits:2}); }

const partsCatalog = <?= json_encode($parts_catalog, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
const servicesCatalog = <?= json_encode($services_catalog, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;

function bindRow(tr, isPart = true){
  const select = tr.querySelector(isPart?'.part-catalog':'.service-catalog');
  const idInput = tr.querySelector(isPart?'.part-id':'.service-id');
  const nameInput = tr.querySelector(isPart?'.part-name':'.service-name');
  const upInput = tr.querySelector(isPart?'.part-up':'.service-up');
  const qtyInput = tr.querySelector(isPart?'.part-qty':'.service-qty');
  const totalInput = tr.querySelector(isPart?'.part-total':'.service-total');
  
  // Benefit field (only for parts)
  const benefitCell = isPart ? tr.querySelector('.benefit-cell') : null;
  const benefitInput = isPart ? tr.querySelector('.part-benefit') : null;
  
  // Le champ bénéfice est toujours visible pour toutes les pièces
  if (benefitCell) benefitCell.style.display = '';

  function recalcRow(){
    const pu = parseNum(upInput.value);
    const q = parseInt(qtyInput.value) || 0;
    totalInput.value = fmt(pu * q);
    recalcAll();
  }

  if (select) {
    select.addEventListener('change', function(){
      const opt = this.selectedOptions[0];
      if (!opt) return;
      idInput.value = this.value || '';
      if (opt.dataset.price) {
        upInput.value = opt.dataset.price;
      }
      if (opt.textContent && (!nameInput.value || nameInput.value.trim()==='')) {
        nameInput.value = opt.textContent.replace(/\s*\(\d+[^\)]*\)$/,'').trim();
      }
      // Calculer automatiquement la marge pour les pièces cataloguées
      if (isPart && this.value && opt.dataset.purchase && opt.dataset.sale) {
        const purchasePrice = parseFloat(opt.dataset.purchase) || 0;
        const salePrice = parseFloat(opt.dataset.sale) || 0;
        const margin = salePrice - purchasePrice;
        if (benefitInput) benefitInput.value = margin.toFixed(2);
      }
      recalcRow();
    });
  }

  upInput.addEventListener('input', recalcRow);
  qtyInput.addEventListener('input', recalcRow);

  const remove = tr.querySelector('.remove-row');
  if (remove) remove.addEventListener('click', function(){ tr.remove(); recalcAll(); });
}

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
  if (data.part_id) tr.querySelector('.part-catalog').value = data.part_id;
  bindRow(tr, true);
}

function createServiceRow(data = {}) {
  const tbody = document.querySelector('#services-table tbody');
  const tr = document.createElement('tr');
  tr.innerHTML = `
    <td>
      <select class="form-select form-select-sm service-catalog">
        <option value="">--</option>
        ${servicesCatalog.map(p => `<option value="${p.id}" data-price="${p.price}">${p.name} (${Number(p.price).toLocaleString('fr-FR', {minimumFractionDigits:2})} DA)</option>`).join('')}
      </select>
    </td>
    <td><input name="services_name[]" class="form-control form-control-sm service-name" value="${(data.name||'').replace(/"/g,'&quot;')}"></td>
    <td class="text-end"><input name="services_unit_price[]" class="form-control form-control-sm service-up text-end" value="${data.unit_price||''}"></td>
    <td class="text-end"><input name="services_quantity[]" type="number" min="1" class="form-control form-control-sm service-qty text-end" value="${data.quantity||1}"></td>
    <td class="text-end"><input name="services_total[]" class="form-control form-control-sm service-total text-end" readonly value="${data.total||'0,00'}"></td>
    <td><input type="hidden" name="services_service_id[]" class="service-id" value="${data.service_id||''}"><button type="button" class="btn btn-sm btn-danger remove-row">X</button></td>
  `;
  tbody.appendChild(tr);
  if (data.service_id) tr.querySelector('.service-catalog').value = data.service_id;
  bindRow(tr, false);
}

function recalcAll(){
  let partsSum = 0, servicesSum = 0;
  document.querySelectorAll('.part-total').forEach(el => partsSum += parseNum(el.value));
  document.querySelectorAll('.service-total').forEach(el => servicesSum += parseNum(el.value));
  const lines = partsSum + servicesSum;
  document.getElementById('parts-subtotal').textContent = fmt(partsSum);
  document.getElementById('services-subtotal').textContent = fmt(servicesSum);
  document.getElementById('lines-subtotal').textContent = fmt(lines);
  
  // Toujours synchroniser le champ intervention_total avec le total calculé
  const itEl = document.getElementById('intervention_total');
  if (itEl) {
    itEl.value = fmt(lines);
  }
}

document.getElementById('add-part').addEventListener('click', () => createPartRow());
document.getElementById('add-service').addEventListener('click', () => createServiceRow());

// bind existing rows
document.querySelectorAll('#parts-table tbody tr').forEach(tr => bindRow(tr, true));
document.querySelectorAll('#services-table tbody tr').forEach(tr => bindRow(tr, false));

// init recalc
recalcAll();

// client->vehicle filter
(function(){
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

// Assignments UI binding and add-row
function bindAssignmentRow(tr){
  const sel = tr.querySelector('.assign-employee');
  const pct = tr.querySelector('.assign-percent');
  // Removed auto-fill of default percentage
  const rem = tr.querySelector('.remove-row'); if (rem) rem.addEventListener('click', function(){ tr.remove(); });
}
document.querySelectorAll('#assignments-table tbody tr').forEach(tr => bindAssignmentRow(tr));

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
  bindAssignmentRow(tr);
}
document.getElementById('add-assignment').addEventListener('click', function(){ createAssignmentRow(); });

// show/hide amount_paid when is_paid toggled (edit)
const isPaidCheckbox = document.getElementById('is_paid');
const amountPaidGroup = document.getElementById('amount-paid-group');
const amountPaidInput = document.getElementById('amount_paid');
if (isPaidCheckbox) {
  function toggleAmountGroup(){ if (isPaidCheckbox.checked) amountPaidGroup.style.display = ''; else amountPaidGroup.style.display = 'none'; }
  isPaidCheckbox.addEventListener('change', toggleAmountGroup);
  // initial
  toggleAmountGroup();
}
if (amountPaidInput) {
  amountPaidInput.addEventListener('input', function(){
    const v = parseNum(this.value);
    if (v > 0) isPaidCheckbox.checked = true;
  });
  amountPaidInput.addEventListener('blur', function(){ this.value = fmt(parseNum(this.value)); });
}

</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>