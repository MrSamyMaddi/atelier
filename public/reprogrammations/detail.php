<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    redirectTo('reprogrammations/list.php');
}

$stmt = $pdo->prepare('SELECT * FROM reprogrammations WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$reprog = $stmt->fetch();

if (!$reprog) {
    redirectTo('reprogrammations/list.php');
}

// Fonction pour obtenir le libellé du type d'intervention
function get_intervention_label($type, $autre = '') {
    $labels = [
        'stage1' => 'Stage 1',
        'stage2' => 'Stage 2',
        'stage3' => 'Stage 3',
        'egr_off' => 'EGR OFF',
        'fap_off' => 'FAP OFF / DPF OFF',
        'dtc_off' => 'DTC OFF',
        'e85' => 'Conversion E85',
        'adblue_off' => 'AdBlue OFF',
        'immo_off' => 'IMMO OFF',
        'autre' => $autre ?: 'Autre'
    ];
    return $labels[$type] ?? $type;
}

function get_methode_label($methode) {
    $labels = [
        'obd' => 'OBD',
        'bdm' => 'BDM',
        'boot' => 'BOOT',
        'bench' => 'BENCH',
        'autre' => 'Autre'
    ];
    return $labels[$methode] ?? $methode;
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h2 class="mb-0"><i class="bi bi-cpu"></i> Détails Reprogrammation #<?=h($reprog['id'])?></h2>
  <div class="btn-group">
    <a href="<?=h(BASE_URL . 'reprogrammations/pdf.php?id=' . $id)?>" class="btn btn-danger" target="_blank">
      <i class="bi bi-file-pdf"></i> PDF
    </a>
    <a href="<?=h(BASE_URL . 'reprogrammations/update.php?id=' . $id)?>" class="btn btn-warning">
      <i class="bi bi-pencil"></i> Modifier
    </a>
    <a href="<?=h(BASE_URL . 'reprogrammations/list.php')?>" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left"></i> Retour
    </a>
  </div>
</div>

<div class="row">
  <div class="col-md-6">
    <!-- Informations Client -->
    <div class="card mb-4">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-person"></i> Client</h5>
      </div>
      <div class="card-body">
        <table class="table table-sm">
          <tr>
            <th width="40%">Nom</th>
            <td><strong><?=h($reprog['client_nom'])?></strong></td>
          </tr>
          <tr>
            <th>Prénom</th>
            <td><?=h($reprog['client_prenom'] ?: '<em class="text-muted">Non mentionné</em>')?></td>
          </tr>
          <tr>
            <th>Téléphone</th>
            <td><?=h($reprog['client_telephone'] ?: '<em class="text-muted">Non mentionné</em>')?></td>
          </tr>
          <tr>
            <th>Adresse</th>
            <td><?=h($reprog['client_adresse'] ?: '<em class="text-muted">Non mentionnée</em>')?></td>
          </tr>
        </table>
      </div>
    </div>

    <!-- Type d'Intervention -->
    <div class="card mb-4">
      <div class="card-header bg-warning">
        <h5 class="mb-0"><i class="bi bi-tools"></i> Intervention</h5>
      </div>
      <div class="card-body">
        <h4>
          <span class="badge bg-primary">
            <?=h(get_intervention_label($reprog['type_intervention'], $reprog['type_intervention_autre']))?>
          </span>
        </h4>
      </div>
    </div>

    <!-- Prix -->
    <div class="card mb-4">
      <div class="card-header bg-success text-white">
        <h5 class="mb-0"><i class="bi bi-cash"></i> Prix</h5>
      </div>
      <div class="card-body text-center">
        <h2 class="text-success"><?=h(number_format((float)$reprog['amount_paid'], 2, ',', ' '))?> DA</h2>
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <!-- Informations Véhicule -->
    <div class="card mb-4">
      <div class="card-header bg-success text-white">
        <h5 class="mb-0"><i class="bi bi-car-front"></i> Véhicule</h5>
      </div>
      <div class="card-body">
        <table class="table table-sm">
          <tr>
            <th width="40%">Véhicule</th>
            <td><strong><?=h(trim(($reprog['vehicule_marque'] ?? 'Non mentionnée') . ' ' . ($reprog['vehicule_modele'] ?? '')))?></strong></td>
          </tr>
          <tr>
            <th>Année</th>
            <td><?=h($reprog['vehicule_annee'] ?: '<em class="text-muted">Non mentionnée</em>')?></td>
          </tr>
          <tr>
            <th>Immatriculation</th>
            <td><?=h($reprog['vehicule_immatriculation'] ?: '<em class="text-muted">Non mentionnée</em>')?></td>
          </tr>
          <tr>
            <th>VIN</th>
            <td><?php if ($reprog['vehicule_vin']): ?><code><?=h($reprog['vehicule_vin'])?></code><?php else: ?><em class="text-muted">Non mentionné</em><?php endif; ?></td>
          </tr>
          <tr>
            <th>Type moteur</th>
            <td><?=h($reprog['vehicule_type_moteur'] ?: '<em class="text-muted">Non mentionné</em>')?></td>
          </tr>
          <tr>
            <th>Puissance origine</th>
            <td><?=h($reprog['vehicule_puissance_origine'] ?: '<em class="text-muted">Non mentionnée</em>')?></td>
          </tr>
          <tr>
            <th>Couple origine</th>
            <td><?=h($reprog['vehicule_couple_origine'] ?: '<em class="text-muted">Non mentionné</em>')?></td>
          </tr>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Résultats de la Reprogrammation -->
<div class="card mb-4">
  <div class="card-header bg-info text-white">
    <h5 class="mb-0"><i class="bi bi-graph-up"></i> Résultats</h5>
  </div>
  <div class="card-body">
    <div class="row text-center">
      <div class="col-md-3 mb-3">
        <div class="p-3 border rounded bg-light">
          <h6 class="text-muted mb-2">Puissance après</h6>
          <h4 class="text-primary"><?=h($reprog['puissance_apres'] ?: '-')?></h4>
        </div>
      </div>
      <div class="col-md-3 mb-3">
        <div class="p-3 border rounded bg-light">
          <h6 class="text-muted mb-2">Couple après</h6>
          <h4 class="text-primary"><?=h($reprog['couple_apres'] ?: '-')?></h4>
        </div>
      </div>
      <div class="col-md-3 mb-3">
        <div class="p-3 border rounded bg-success bg-opacity-10">
          <h6 class="text-muted mb-2">Gain puissance</h6>
          <h4 class="text-success"><?=h($reprog['gains_puissance'] ?: '-')?></h4>
        </div>
      </div>
      <div class="col-md-3 mb-3">
        <div class="p-3 border rounded bg-success bg-opacity-10">
          <h6 class="text-muted mb-2">Gain couple</h6>
          <h4 class="text-success"><?=h($reprog['gains_couple'] ?: '-')?></h4>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Méthode et Outils -->
<div class="card mb-4">
  <div class="card-header bg-secondary text-white">
    <h5 class="mb-0"><i class="bi bi-wrench"></i> Méthode et Outils</h5>
  </div>
  <div class="card-body">
    <table class="table table-sm">
      <tr>
        <th width="30%">Méthode</th>
        <td><?php if ($reprog['methode']): ?><span class="badge bg-secondary"><?=h(get_methode_label($reprog['methode']))?></span><?php else: ?><em class="text-muted">Non mentionnée</em><?php endif; ?></td>
      </tr>
      <tr>
        <th>Outil utilisé</th>
        <td><?=h($reprog['outil_utilise'] ?: '<em class="text-muted">Non mentionné</em>')?></td>
      </tr>
      <tr>
        <th>Fichier origine</th>
        <td><?php if ($reprog['fichier_origine']): ?><code><?=h($reprog['fichier_origine'])?></code><?php else: ?><em class="text-muted">Non mentionné</em><?php endif; ?></td>
      </tr>
      <tr>
        <th>Fichier modifié</th>
        <td><?php if ($reprog['fichier_modifie']): ?><code><?=h($reprog['fichier_modifie'])?></code><?php else: ?><em class="text-muted">Non mentionné</em><?php endif; ?></td>
      </tr>
    </table>
  </div>
</div>

<!-- Observations et Tests -->
<div class="card mb-4">
  <div class="card-header bg-dark text-white">
    <h5 class="mb-0"><i class="bi bi-file-text"></i> Observations et Tests</h5>
  </div>
  <div class="card-body">
    <div class="mb-3">
      <h6>Observations :</h6>
      <?php if ($reprog['observations']): ?>
      <p class="text-muted"><?=nl2br(h($reprog['observations']))?></p>
      <?php else: ?>
      <p><em class="text-muted">Non mentionnées</em></p>
      <?php endif; ?>
    </div>
    
    <div class="d-flex gap-3">
      <?php if ($reprog['essai_routier']): ?>
      <div class="badge bg-info">
        <i class="bi bi-road"></i> Essai routier effectué
      </div>
      <?php else: ?>
      <div class="badge bg-secondary">
        <i class="bi bi-road"></i> Essai routier non effectué
      </div>
      <?php endif; ?>
      <?php if ($reprog['essai_banc']): ?>
      <div class="badge bg-info">
        <i class="bi bi-speedometer2"></i> Passage au banc effectué
      </div>
      <?php else: ?>
      <div class="badge bg-secondary">
        <i class="bi bi-speedometer2"></i> Passage au banc non effectué
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Métadonnées -->
<div class="card mb-4">
  <div class="card-body">
    <small class="text-muted">
      <i class="bi bi-clock"></i> Créé le : <?=h(date('d/m/Y à H:i', strtotime($reprog['created_at'])))?><br>
      <?php if ($reprog['updated_at'] && $reprog['updated_at'] !== $reprog['created_at']): ?>
      <i class="bi bi-pencil"></i> Modifié le : <?=h(date('d/m/Y à H:i', strtotime($reprog['updated_at'])))?>
      <?php endif; ?>
    </small>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
