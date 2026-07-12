<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    redirectTo('interventions/list.php');
}

$stmt = $pdo->prepare('
    SELECT 
        i.*,
        ic.name as category_name,
        u.username as user_name
    FROM interventions i
    LEFT JOIN intervention_categories ic ON i.category_id = ic.id
    LEFT JOIN users u ON i.user_id = u.id
    WHERE i.id = ?
    LIMIT 1
');
$stmt->execute([$id]);
$intervention = $stmt->fetch();

if (!$intervention) {
    redirectTo('interventions/list.php');
}

// Si cette intervention est liée à une vérification kilométrage, rediriger vers la page de vérification
if (!empty($intervention['verification_id'])) {
    redirectTo('interventions/verification_kilometrage_pdf.php?id=' . intval($intervention['verification_id']));
}

// Récupérer les pièces utilisées
$stmt = $pdo->prepare('SELECT * FROM intervention_parts WHERE intervention_id = ? ORDER BY id');
$stmt->execute([$id]);
$parts = $stmt->fetchAll();

// Récupérer les services
$stmt = $pdo->prepare('SELECT * FROM intervention_services WHERE intervention_id = ? ORDER BY id');
$stmt->execute([$id]);
$services = $stmt->fetchAll();

// Calculer le total des pièces
$total_parts = 0;
foreach ($parts as $part) {
    $total_parts += floatval($part['unit_price'] ?? 0) * intval($part['quantity'] ?? 1);
}

// Calculer le total des services
$total_services = 0;
foreach ($services as $service) {
    $total_services += floatval($service['unit_price'] ?? 0) * intval($service['quantity'] ?? 1);
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h2 class="mb-0"><i class="bi bi-tools"></i> Détails Intervention #<?= h($intervention['id']) ?></h2>
  <div class="btn-group">
    <a href="<?= h(BASE_URL . 'interventions/invoice_pdf.php?id=' . $id) ?>" class="btn btn-danger" target="_blank">
      <i class="bi bi-file-pdf"></i> Imprimer PDF
    </a>
    <a href="<?= h(BASE_URL . 'interventions/edit.php?id=' . $id) ?>" class="btn btn-warning">
      <i class="bi bi-pencil"></i> Modifier
    </a>
    <a href="<?= h(BASE_URL . 'interventions/list.php') ?>" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left"></i> Retour
    </a>
  </div>
</div>

<div class="row">
  <div class="col-md-6">
    <!-- Informations Générales -->
    <div class="card mb-4">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informations Générales</h5>
      </div>
      <div class="card-body">
        <table class="table table-sm">
          <tr>
            <th width="40%">Catégorie</th>
            <td><span class="badge bg-primary"><?= h($intervention['category_name'] ?: 'Non catégorisée') ?></span></td>
          </tr>
          <tr>
            <th>Description</th>
            <td><strong><?= h($intervention['description'] ?: 'Aucune description') ?></strong></td>
          </tr>
          <tr>
            <th>Statut</th>
            <td>
              <?php
              $status_colors = [
                  'pending' => 'warning',
                  'in_progress' => 'info',
                  'completed' => 'success',
                  'cancelled' => 'danger'
              ];
              $status_labels = [
                  'pending' => 'En attente',
                  'in_progress' => 'En cours',
                  'completed' => 'Terminée',
                  'cancelled' => 'Annulée'
              ];
              $status = $intervention['status'] ?? 'pending';
              $color = $status_colors[$status] ?? 'secondary';
              $label = $status_labels[$status] ?? $status;
              ?>
              <span class="badge bg-<?= $color ?>"><?= h($label) ?></span>
            </td>
          </tr>
          <tr>
            <th>Technicien</th>
            <td><?= h($intervention['user_name'] ?: 'Non assigné') ?></td>
          </tr>
          <tr>
            <th>Date début</th>
            <td><?= h($intervention['start_date'] ? date('d/m/Y H:i', strtotime($intervention['start_date'])) : '-') ?></td>
          </tr>
          <tr>
            <th>Date fin</th>
            <td><?= h($intervention['end_date'] ? date('d/m/Y H:i', strtotime($intervention['end_date'])) : '-') ?></td>
          </tr>
        </table>
      </div>
    </div>

    <!-- Informations Client -->
    <?php if (!empty($intervention['vehicle_client_name'])): ?>
    <div class="card mb-4">
      <div class="card-header bg-info text-white">
        <h5 class="mb-0"><i class="bi bi-person"></i> Client</h5>
      </div>
      <div class="card-body">
        <table class="table table-sm">
          <tr>
            <th width="40%">Nom</th>
            <td><strong><?= h($intervention['vehicle_client_name']) ?></strong></td>
          </tr>
        </table>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <div class="col-md-6">
    <!-- Informations Véhicule -->
    <div class="card mb-4">
      <div class="card-header bg-success text-white">
        <h5 class="mb-0"><i class="bi bi-car-front"></i> Véhicule</h5>
      </div>
      <div class="card-body">
        <table class="table table-sm">
          <?php if (!empty($intervention['vehicle_plate'])): ?>
          <tr>
            <th width="40%">Immatriculation</th>
            <td><strong><?= h($intervention['vehicle_plate']) ?></strong></td>
          </tr>
          <?php endif; ?>
          <?php if (!empty($intervention['vehicle_vin'])): ?>
          <tr>
            <th>VIN</th>
            <td><?= h($intervention['vehicle_vin']) ?></td>
          </tr>
          <?php endif; ?>
          <?php if (empty($intervention['vehicle_plate']) && empty($intervention['vehicle_vin'])): ?>
          <tr>
            <td colspan="2" class="text-muted text-center">Aucune information véhicule</td>
          </tr>
          <?php endif; ?>
        </table>
      </div>
    </div>

    <!-- Coûts et Facturation -->
    <div class="card mb-4">
      <div class="card-header bg-warning">
        <h5 class="mb-0"><i class="bi bi-currency-dollar"></i> Coûts</h5>
      </div>
      <div class="card-body">
        <table class="table table-sm">
          <tr>
            <th width="40%">Total Pièces</th>
            <td><strong><?= number_format($total_parts, 2, ',', ' ') ?> DZD</strong></td>
          </tr>
          <tr>
            <th>Total Services</th>
            <td><strong><?= number_format($total_services, 2, ',', ' ') ?> DZD</strong></td>
          </tr>
          <tr>
            <th>Main d'œuvre</th>
            <td><?= number_format(floatval($intervention['labor_cost'] ?? 0), 2, ',', ' ') ?> DZD</td>
          </tr>
          <tr>
            <th>Avance</th>
            <td><strong><?= number_format(floatval($intervention['amount_paid'] ?? 0), 2, ',', ' ') ?> DZD</strong></td>
          </tr>
          <tr class="table-active">
            <th>Total</th>
            <td><strong class="text-success fs-5"><?= number_format(floatval($intervention['total'] ?? 0), 2, ',', ' ') ?> DZD</strong></td>
          </tr>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Pièces utilisées -->
<?php if (!empty($parts)): ?>
<div class="card mb-4">
  <div class="card-header bg-secondary text-white">
    <h5 class="mb-0"><i class="bi bi-gear"></i> Pièces Utilisées (<?= count($parts) ?>)</h5>
  </div>
  <div class="card-body">
    <table class="table table-striped table-hover">
      <thead>
        <tr>
          <th style="width: 15%;">Référence</th>
          <th style="width: 35%;">Nom</th>
          <th style="width: 10%;" class="text-center">Qté</th>
          <th style="width: 15%;" class="text-end">Prix unit.</th>
          <th style="width: 15%;" class="text-end">Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($parts as $part): ?>
        <tr>
          <td><code><?= h($part['reference'] ?? '-') ?></code></td>
          <td>
            <div><strong><?= h($part['name'] ?? $part['description'] ?? '-') ?></strong></div>
            <?php if (!empty($part['note'])): ?>
              <small class="text-muted"><?= nl2br(h($part['note'])) ?></small>
            <?php endif; ?>
          </td>
          <td class="text-center"><span class="badge bg-secondary"><?= h($part['quantity'] ?? 1) ?></span></td>
          <td class="text-end"><?= number_format(floatval($part['unit_price'] ?? 0), 2, ',', ' ') ?> DZD</td>
          <td class="text-end"><strong class="text-primary"><?= number_format(floatval($part['unit_price'] ?? 0) * intval($part['quantity'] ?? 1), 2, ',', ' ') ?> DZD</strong></td>
        </tr>
        <?php endforeach; ?>
        <tr class="table-active">
          <td colspan="4" class="text-end"><strong>Sous-total Pièces</strong></td>
          <td class="text-end"><strong class="text-success"><?= number_format($total_parts, 2, ',', ' ') ?> DZD</strong></td>
        </tr>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- Services effectués -->
<?php if (!empty($services)): ?>
<div class="card mb-4">
  <div class="card-header bg-info text-white">
    <h5 class="mb-0"><i class="bi bi-wrench"></i> Services Effectués (<?= count($services) ?>)</h5>
  </div>
  <div class="card-body">
    <table class="table table-striped table-hover">
      <thead>
        <tr>
          <th style="width: 45%;">Service</th>
          <th style="width: 10%;" class="text-center">Qté</th>
          <th style="width: 15%;" class="text-end">Prix unit.</th>
          <th style="width: 15%;" class="text-end">Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($services as $service): ?>
        <tr>
          <td>
            <div><strong><?= h($service['name'] ?? '-') ?></strong></div>
            <?php if (!empty($service['note'])): ?>
              <small class="text-muted"><?= nl2br(h($service['note'])) ?></small>
            <?php endif; ?>
          </td>
          <td class="text-center"><span class="badge bg-info"><?= h($service['quantity'] ?? 1) ?></span></td>
          <td class="text-end"><?= number_format(floatval($service['unit_price'] ?? 0), 2, ',', ' ') ?> DZD</td>
          <td class="text-end"><strong class="text-primary"><?= number_format(floatval($service['unit_price'] ?? 0) * intval($service['quantity'] ?? 1), 2, ',', ' ') ?> DZD</strong></td>
        </tr>
        <?php endforeach; ?>
        <tr class="table-active">
          <td colspan="3" class="text-end"><strong>Sous-total Services</strong></td>
          <td class="text-end"><strong class="text-success"><?= number_format($total_services, 2, ',', ' ') ?> DZD</strong></td>
        </tr>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- Notes -->
<?php if (!empty($intervention['notes'])): ?>
<div class="card mb-4">
  <div class="card-header bg-light">
    <h5 class="mb-0"><i class="bi bi-journal-text"></i> Notes</h5>
  </div>
  <div class="card-body">
    <p class="mb-0"><?= nl2br(h($intervention['notes'])) ?></p>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
