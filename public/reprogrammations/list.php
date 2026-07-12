<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$success = isset($_GET['success']);

// Récupérer toutes les reprogrammations
$stmt = $pdo->query('
    SELECT 
        id, client_nom, client_prenom,
        vehicule_marque, vehicule_modele, vehicule_immatriculation,
        type_intervention, type_intervention_autre,
        amount_paid, created_at
    FROM reprogrammations
    ORDER BY created_at DESC
');
$reprogrammations = $stmt->fetchAll();

// Fonction pour obtenir le libellé du type d'intervention
function get_intervention_label($type, $autre = '') {
    $labels = [
        'stage1' => 'Stage 1',
        'stage2' => 'Stage 2',
        'stage3' => 'Stage 3',
        'egr_off' => 'EGR OFF',
        'fap_off' => 'FAP OFF',
        'dtc_off' => 'DTC OFF',
        'e85' => 'Conversion E85',
        'adblue_off' => 'AdBlue OFF',
        'immo_off' => 'IMMO OFF',
        'autre' => $autre ?: 'Autre'
    ];
    return $labels[$type] ?? $type;
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h2 class="mb-0"><i class="bi bi-cpu"></i> Reprogrammations</h2>
  <div>
    <a class="btn btn-success" href="<?=h(BASE_URL . 'reprogrammations/create.php')?>">
      <i class="bi bi-plus-circle"></i> Nouvelle reprogrammation
    </a>
    <a class="btn btn-outline-secondary" href="<?=h(BASE_URL)?>">
      <i class="bi bi-house"></i> Dashboard
    </a>
  </div>
</div>

<?php if ($success): ?>
  <div class="alert alert-success alert-dismissible fade show">
    <i class="bi bi-check-circle"></i> Reprogrammation enregistrée avec succès !
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<?php if (empty($reprogrammations)): ?>
  <div class="alert alert-info">
    <i class="bi bi-info-circle"></i> Aucune reprogrammation enregistrée pour le moment.
  </div>
<?php else: ?>
  
  <div class="card">
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-hover">
          <thead class="table-light">
            <tr>
              <th>Date</th>
              <th>Client</th>
              <th>Véhicule</th>
              <th>Immatriculation</th>
              <th>Type Intervention</th>
              <th class="text-end">Montant</th>
              <th class="text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($reprogrammations as $r): 
              $client_display = trim(($r['client_nom'] ?? '') . ' ' . ($r['client_prenom'] ?? ''));
              $vehicule_display = trim(($r['vehicule_marque'] ?? '') . ' ' . ($r['vehicule_modele'] ?? ''));
              $intervention_label = get_intervention_label($r['type_intervention'], $r['type_intervention_autre']);
            ?>
            <tr>
              <td><?=h(date('d/m/Y', strtotime($r['created_at'])))?></td>
              <td>
                <i class="bi bi-person"></i>
                <strong><?=h($client_display)?></strong>
              </td>
              <td>
                <i class="bi bi-car-front"></i>
                <?=h($vehicule_display ?: 'Non renseigné')?>
              </td>
              <td><?=h($r['vehicule_immatriculation'] ?: '-')?></td>
              <td>
                <span class="badge bg-primary"><?=h($intervention_label)?></span>
              </td>
              <td class="text-end">
                <strong><?=h(number_format((float)$r['amount_paid'], 2, ',', ' '))?> DA</strong>
              </td>
              <td class="text-center">
                <div class="btn-group btn-group-sm">
                  <a href="<?=h(BASE_URL . 'reprogrammations/detail.php?id=' . intval($r['id']))?>" 
                     class="btn btn-outline-info" title="Voir détails">
                    <i class="bi bi-eye"></i>
                  </a>
                  <a href="<?=h(BASE_URL . 'reprogrammations/pdf.php?id=' . intval($r['id']))?>" 
                     class="btn btn-outline-danger" title="PDF" target="_blank">
                    <i class="bi bi-file-pdf"></i>
                  </a>
                  <a href="<?=h(BASE_URL . 'reprogrammations/update.php?id=' . intval($r['id']))?>" 
                     class="btn btn-outline-warning" title="Modifier">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <a href="<?=h(BASE_URL . 'reprogrammations/delete.php?id=' . intval($r['id']))?>" 
                     class="btn btn-outline-danger" title="Supprimer"
                     onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette reprogrammation ?');">
                    <i class="bi bi-trash"></i>
                  </a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="mt-3">
    <p class="text-muted">
      <i class="bi bi-info-circle"></i>
      Total : <strong><?=count($reprogrammations)?></strong> reprogrammation(s)
    </p>
  </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
