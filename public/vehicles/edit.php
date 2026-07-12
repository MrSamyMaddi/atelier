<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id']) ? intval($_POST['id']) : 0);
if ($id <= 0) {
    echo "Véhicule introuvable.";
    exit;
}

// Récupère la liste des clients pour le select
$clients = $pdo->query('SELECT id, name FROM clients ORDER BY name')->fetchAll();

// Récupère le véhicule existant
$stmt = $pdo->prepare('SELECT * FROM vehicles WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$vehicle = $stmt->fetch();
if (!$vehicle) {
    echo "Véhicule introuvable.";
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // client_id vide -> null
    $client_id = (isset($_POST['client_id']) && $_POST['client_id'] !== '') ? intval($_POST['client_id']) : null;
    $make = trim($_POST['make'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $year = ($_POST['year'] ?? '') !== '' ? intval($_POST['year']) : null;
    $plate = trim($_POST['plate'] ?? '');
    $vin = trim($_POST['vin'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $total = trim($_POST['total'] ?? '');
    $fees = trim($_POST['fees'] ?? '');
    $fees_notes = trim($_POST['fees_notes'] ?? '');
    $created_at_input = trim($_POST['created_at'] ?? '');
    $created_at = null;
    if ($created_at_input !== '') {
      $t = strtotime($created_at_input);
      if ($t !== false) $created_at = date('Y-m-d H:i:s', $t);
    }

    if ($client_id !== null) {
        // Vérifie que le client existe
        $cstmt = $pdo->prepare('SELECT id FROM clients WHERE id = ? LIMIT 1');
        $cstmt->execute([$client_id]);
        if (!$cstmt->fetch()) {
            $errors[] = 'Client sélectionné invalide.';
        }
    }

    // Normaliser montants
    $normalizeNumber = function($v) {
        $v = str_replace(' ', '', $v);
        $v = str_replace(',', '.', $v);
        return $v;
    };

    if ($total !== '') {
        $tn = $normalizeNumber($total);
        if (!is_numeric($tn)) $errors[] = 'Total invalide';
        else $total_val = round((float)$tn, 2);
    } else {
        $total_val = 0.00;
    }

    if ($fees !== '') {
        $fn = $normalizeNumber($fees);
        if (!is_numeric($fn)) $errors[] = 'Frais invalide';
        else $fees_val = round((float)$fn, 2);
    } else {
        $fees_val = 0.00;
    }

    // Calcul du bénéfice
    $profit_val = $total_val - $fees_val;

    if (empty($errors)) {
      if ($created_at !== null) {
        $ustmt = $pdo->prepare('UPDATE vehicles SET client_id = ?, make = ?, model = ?, year = ?, plate = ?, vin = ?, notes = ?, total = ?, fees = ?, fees_notes = ?, created_at = ? WHERE id = ?');
        $ustmt->execute([$client_id, $make, $model, $year, $plate, $vin, $notes, number_format($total_val, 2, '.', ''), number_format($fees_val, 2, '.', ''), $fees_notes, $created_at, $id]);
      } else {
        $ustmt = $pdo->prepare('UPDATE vehicles SET client_id = ?, make = ?, model = ?, year = ?, plate = ?, vin = ?, notes = ?, total = ?, fees = ?, fees_notes = ? WHERE id = ?');
        $ustmt->execute([$client_id, $make, $model, $year, $plate, $vin, $notes, number_format($total_val, 2, '.', ''), number_format($fees_val, 2, '.', ''), $fees_notes, $id]);
      }
        redirectTo('vehicles/list.php');
    } else {
        // afficher profit en cas d'erreur
        $profit_display = number_format($profit_val, 2, ',', ' ') . ' DA';
    }
} else {
    // Pré-remplissage (GET)
    $client_id = $vehicle['client_id'] ?? null;
    $make = $vehicle['make'] ?? '';
    $model = $vehicle['model'] ?? '';
    $year = $vehicle['year'] ?? '';
    $plate = $vehicle['plate'] ?? '';
    $vin = $vehicle['vin'] ?? '';
    $notes = $vehicle['notes'] ?? '';
    $total = isset($vehicle['total']) ? number_format((float)$vehicle['total'], 2, ',', '') : '0,00';
    $fees = isset($vehicle['fees']) ? number_format((float)$vehicle['fees'], 2, ',', '') : '0,00';
    $fees_notes = $vehicle['fees_notes'] ?? '';
    $profit_display = number_format((float)($vehicle['total'] ?? 0) - (float)($vehicle['fees'] ?? 0), 2, ',', ' ') . ' DA';
    $created_at = $vehicle['created_at'] ?? '';
}

require_once __DIR__ . '/../../includes/header.php';
?>
<h2>Éditer véhicule</h2>

<?php if ($errors): ?>
  <div class="alert alert-danger">
    <?php foreach ($errors as $e) echo '<div>' . h($e) . '</div>'; ?>
  </div>
<?php endif; ?>

<form method="post" id="vehicle-form">
  <input type="hidden" name="id" value="<?=intval($id)?>">

  <div class="mb-3">
    <label class="form-label">Client</label>
    <select name="client_id" class="form-select">
      <option value="">-- Non mentionné --</option>
      <?php foreach ($clients as $c): ?>
        <option value="<?=intval($c['id'])?>" <?= ($client_id !== null && intval($client_id) === intval($c['id'])) ? 'selected' : '' ?>><?=h($c['name'])?></option>
      <?php endforeach; ?>
    </select>
    <div class="form-text">Laisser vide si tu ne connais pas le client.</div>
  </div>

  <div class="mb-3">
    <label class="form-label">Marque</label>
    <input name="make" class="form-control" value="<?=h($make)?>">
  </div>

  <div class="mb-3">
    <label class="form-label">Modèle</label>
    <input name="model" class="form-control" value="<?=h($model)?>">
  </div>

  <div class="mb-3">
    <label class="form-label">Année</label>
    <input name="year" type="number" class="form-control" value="<?=h($year)?>">
  </div>

  <div class="mb-3">
    <label class="form-label">Plaque</label>
    <input name="plate" class="form-control" value="<?=h($plate)?>">
  </div>

  <div class="mb-3">
    <label class="form-label">VIN</label>
    <input name="vin" class="form-control" value="<?=h($vin)?>">
  </div>

  <div class="mb-3">
    <label class="form-label">Notes</label>
    <textarea name="notes" class="form-control" rows="3"><?=h($notes)?></textarea>
  </div>

  <div class="mb-3">
    <label class="form-label">Date (création)</label>
    <input name="created_at" type="datetime-local" class="form-control" value="<?= $created_at ? date('Y-m-d\\TH:i', strtotime($created_at)) : '' ?>">
    <div class="form-text">Modifier la date de création si besoin.</div>
  </div>

  <div class="row">
    <div class="col-md-3 mb-3">
      <label class="form-label">Total payé (DA)</label>
      <input id="total" name="total" class="form-control" value="<?=h($total)?>" placeholder="0,00">
    </div>
    <div class="col-md-3 mb-3">
      <label class="form-label">Frais (DA)</label>
      <input id="fees" name="fees" class="form-control" value="<?=h($fees)?>" placeholder="0,00">
    </div>
    <div class="col-md-3 mb-3">
      <label class="form-label">Notes frais</label>
      <input name="fees_notes" class="form-control" value="<?=h($fees_notes)?>" placeholder="">
    </div>
    <div class="col-md-3 mb-3">
      <label class="form-label">Bénéfice (DA)</label>
      <input id="profit" class="form-control" value="<?=h($profit_display)?>" readonly>
      <div class="form-text">Calculé : Total - Frais</div>
    </div>
  </div>

  <button class="btn btn-success">Sauvegarder</button>
  <a class="btn btn-secondary" href="<?=h(BASE_URL . 'vehicles/list.php')?>">Annuler</a>
</form>

<script>
// JS live pour calculer le bénéfice (affiche en DA, format fr)
(function(){
  const totalEl = document.getElementById('total');
  const feesEl = document.getElementById('fees');
  const profitEl = document.getElementById('profit');

  function parseNumber(v){
    if (v === null || v === undefined) return 0;
    v = String(v).trim().replace(/\s+/g,'').replace(',', '.');
    const n = parseFloat(v);
    return isNaN(n) ? 0 : n;
  }
  function formatDA(n){
    return n.toLocaleString('fr-FR', {minimumFractionDigits:2, maximumFractionDigits:2}) + ' DA';
  }
  function update(){
    const total = parseNumber(totalEl.value);
    const fees = parseNumber(feesEl.value);
    const profit = total - fees;
    profitEl.value = formatDA(profit);
  }
  totalEl.addEventListener('input', update);
  feesEl.addEventListener('input', update);
  // init
  update();
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>