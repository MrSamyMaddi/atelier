<?php
// public/assets/list.php - Liste des actifs avec calcul d'amortissement
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

// Fonction pour calculer l'amortissement et la valeur nette comptable
function calculateDepreciation($asset) {
    $purchasePrice = (float)$asset['purchase_price'];
    $residualValue = (float)$asset['residual_value'];
    $depreciationYears = (float)$asset['depreciation_years'];
    $purchaseDate = new DateTime($asset['purchase_date']);
    $today = new DateTime();
    
    // Calculer le nombre d'années écoulées
    $interval = $purchaseDate->diff($today);
    $yearsElapsed = $interval->y + ($interval->m / 12) + ($interval->d / 365);
    
    if ($asset['depreciation_method'] === 'none') {
        return [
            'accumulated' => 0.00,
            'current_value' => $purchasePrice,
            'annual_rate' => 0.00,
            'monthly_amount' => 0.00,
            'is_fully_depreciated' => false
        ];
    }
    
    $depreciableAmount = $purchasePrice - $residualValue;
    
    if ($asset['depreciation_method'] === 'linear') {
        // Amortissement linéaire
        $annualDepreciation = $depreciableAmount / $depreciationYears;
        $monthlyDepreciation = $annualDepreciation / 12;
        $accumulatedDepreciation = min($annualDepreciation * $yearsElapsed, $depreciableAmount);
        $currentValue = max($purchasePrice - $accumulatedDepreciation, $residualValue);
        $annualRate = ($depreciationYears > 0) ? (100 / $depreciationYears) : 0;
        
    } else {
        // Amortissement dégressif (coefficient 2.5 pour simplifier)
        $coefficient = 2.5;
        $degressiveRate = ($coefficient / $depreciationYears) * 100;
        $accumulatedDepreciation = 0;
        $remainingValue = $purchasePrice;
        
        for ($year = 0; $year < floor($yearsElapsed); $year++) {
            $yearDepreciation = $remainingValue * ($degressiveRate / 100);
            $accumulatedDepreciation += $yearDepreciation;
            $remainingValue -= $yearDepreciation;
        }
        
        // Prorata pour l'année en cours
        $partialYear = $yearsElapsed - floor($yearsElapsed);
        $currentYearDepreciation = $remainingValue * ($degressiveRate / 100) * $partialYear;
        $accumulatedDepreciation += $currentYearDepreciation;
        
        $accumulatedDepreciation = min($accumulatedDepreciation, $depreciableAmount);
        $currentValue = max($purchasePrice - $accumulatedDepreciation, $residualValue);
        $annualRate = $degressiveRate;
        $monthlyDepreciation = ($accumulatedDepreciation / max($yearsElapsed * 12, 1));
    }
    
    $isFullyDepreciated = ($currentValue <= $residualValue) && ($yearsElapsed >= $depreciationYears);
    
    return [
        'accumulated' => $accumulatedDepreciation,
        'current_value' => $currentValue,
        'annual_rate' => $annualRate,
        'monthly_amount' => $monthlyDepreciation ?? 0,
        'is_fully_depreciated' => $isFullyDepreciated
    ];
}

// Récupérer tous les actifs
$stmt = $pdo->query("SELECT * FROM assets ORDER BY purchase_date DESC, name ASC");
$assets = $stmt->fetchAll();

// Calculer les totaux
$totalPurchaseValue = 0;
$totalCurrentValue = 0;
$totalAccumulatedDepreciation = 0;
$totalMonthlyDepreciation = 0;

foreach ($assets as $asset) {
    if ($asset['status'] !== 'sold' && $asset['status'] !== 'scrapped') {
        $totalPurchaseValue += (float)$asset['purchase_price'];
        $depreciation = calculateDepreciation($asset);
        $totalCurrentValue += $depreciation['current_value'];
        $totalAccumulatedDepreciation += $depreciation['accumulated'];
        $totalMonthlyDepreciation += $depreciation['monthly_amount'];
    }
}

// Labels pour les catégories
function getCategoryLabel($category) {
    $labels = [
        'tool' => 'Outil',
        'equipment' => 'Équipement',
        'subscription' => 'Abonnement',
        'software' => 'Logiciel',
        'vehicle_tool' => 'Outillage véhicule',
        'other' => 'Autre'
    ];
    return $labels[$category] ?? $category;
}

function getStatusLabel($status) {
    $labels = [
        'active' => 'En service',
        'maintenance' => 'Maintenance',
        'sold' => 'Vendu',
        'scrapped' => 'Mis au rebut'
    ];
    return $labels[$status] ?? $status;
}

function getStatusBadgeClass($status) {
    $classes = [
        'active' => 'bg-success',
        'maintenance' => 'bg-warning text-dark',
        'sold' => 'bg-secondary',
        'scrapped' => 'bg-danger'
    ];
    return $classes[$status] ?? 'bg-secondary';
}

$formatDA = function($n) {
    return number_format((float)$n, 2, ',', ' ') . ' DA';
};

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid mt-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="bi bi-tools"></i> Gestion des Actifs & Amortissements</h1>
    <a href="create.php" class="btn btn-primary">
      <i class="bi bi-plus-circle"></i> Nouvel actif
    </a>
  </div>

  <?php if (isset($_GET['deleted'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
      <i class="bi bi-check-circle"></i> Actif supprimé avec succès.
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
  
  <?php if (isset($_GET['created'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
      <i class="bi bi-check-circle"></i> Actif créé avec succès.
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
  
  <?php if (isset($_GET['updated'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
      <i class="bi bi-check-circle"></i> Actif mis à jour avec succès.
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- Vue d'ensemble financière -->
  <div class="row mb-4">
    <div class="col-md-3">
      <div class="card border-primary">
        <div class="card-body text-center">
          <i class="bi bi-cash-stack text-primary" style="font-size: 2rem;"></i>
          <h6 class="mt-2 text-muted">Valeur d'achat totale</h6>
          <h4 class="text-primary mb-0"><?=h($formatDA($totalPurchaseValue))?></h4>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card border-success">
        <div class="card-body text-center">
          <i class="bi bi-graph-up text-success" style="font-size: 2rem;"></i>
          <h6 class="mt-2 text-muted">Valeur nette comptable</h6>
          <h4 class="text-success mb-0"><?=h($formatDA($totalCurrentValue))?></h4>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card border-danger">
        <div class="card-body text-center">
          <i class="bi bi-graph-down text-danger" style="font-size: 2rem;"></i>
          <h6 class="mt-2 text-muted">Amortissement cumulé</h6>
          <h4 class="text-danger mb-0"><?=h($formatDA($totalAccumulatedDepreciation))?></h4>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card border-info">
        <div class="card-body text-center">
          <i class="bi bi-calendar-month text-info" style="font-size: 2rem;"></i>
          <h6 class="mt-2 text-muted">Amortissement mensuel</h6>
          <h4 class="text-info mb-0"><?=h($formatDA($totalMonthlyDepreciation))?></h4>
        </div>
      </div>
    </div>
  </div>

  <!-- Tableau des actifs -->
  <div class="card">
    <div class="card-header bg-dark text-white">
      <h5 class="mb-0"><i class="bi bi-list-ul"></i> Liste des Actifs (<?=count($assets)?>)</h5>
    </div>
    <div class="card-body p-0">
      <?php if (empty($assets)): ?>
        <div class="p-5 text-center text-muted">
          <i class="bi bi-inbox" style="font-size: 3rem;"></i>
          <p class="mt-3">Aucun actif enregistré.</p>
          <a href="create.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Ajouter le premier actif
          </a>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="table-light">
              <tr>
                <th>Nom</th>
                <th>Catégorie</th>
                <th>Date d'achat</th>
                <th class="text-end">Prix d'achat</th>
                <th class="text-end">Valeur actuelle</th>
                <th class="text-end">Amortissement</th>
                <th>Méthode</th>
                <th>Statut</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($assets as $asset): 
                $depreciation = calculateDepreciation($asset);
                $depreciationPercent = $asset['purchase_price'] > 0 
                  ? ($depreciation['accumulated'] / $asset['purchase_price']) * 100 
                  : 0;
              ?>
                <tr>
                  <td>
                    <strong><?=h($asset['name'])?></strong>
                    <?php if ($asset['serial_number']): ?>
                      <br><small class="text-muted">S/N: <?=h($asset['serial_number'])?></small>
                    <?php endif; ?>
                    <?php if ($asset['is_recurring']): ?>
                      <?php 
                        $periodLabels = ['monthly' => 'mois', 'quarterly' => 'trimestre', 'biannual' => 'semestre', 'annual' => 'an'];
                        $periodLabel = $periodLabels[$asset['recurring_period'] ?? 'monthly'] ?? 'mois';
                      ?>
                      <br><span class="badge bg-warning text-dark">
                        <i class="bi bi-arrow-repeat"></i> Abonnement: <?=h($formatDA($asset['recurring_amount']))?>/<?=$periodLabel?>
                      </span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <span class="badge bg-secondary"><?=h(getCategoryLabel($asset['category']))?></span>
                  </td>
                  <td><?=h(date('d/m/Y', strtotime($asset['purchase_date'])))?></td>
                  <td class="text-end"><?=h($formatDA($asset['purchase_price']))?></td>
                  <td class="text-end">
                    <strong class="<?= $depreciation['is_fully_depreciated'] ? 'text-warning' : 'text-success' ?>">
                      <?=h($formatDA($depreciation['current_value']))?>
                    </strong>
                    <?php if ($depreciation['is_fully_depreciated']): ?>
                      <br><small class="text-warning">Totalement amorti</small>
                    <?php endif; ?>
                  </td>
                  <td class="text-end">
                    <span class="text-danger"><?=h($formatDA($depreciation['accumulated']))?></span>
                    <br>
                    <div class="progress" style="height: 5px;">
                      <div class="progress-bar bg-danger" role="progressbar" 
                           style="width: <?=min($depreciationPercent, 100)?>%">
                      </div>
                    </div>
                    <small class="text-muted"><?=number_format($depreciationPercent, 1)?>%</small>
                  </td>
                  <td>
                    <?php if ($asset['depreciation_method'] === 'linear'): ?>
                      <small>Linéaire<br><?=$asset['depreciation_years']?> ans</small>
                    <?php elseif ($asset['depreciation_method'] === 'degressive'): ?>
                      <small>Dégressif<br><?=$asset['depreciation_years']?> ans</small>
                    <?php else: ?>
                      <small class="text-muted">Aucun</small>
                    <?php endif; ?>
                  </td>
                  <td>
                    <span class="badge <?=getStatusBadgeClass($asset['status'])?>">
                      <?=h(getStatusLabel($asset['status']))?>
                    </span>
                  </td>
                  <td class="text-end">
                    <div class="btn-group btn-group-sm">
                      <a href="detail.php?id=<?=$asset['id']?>" class="btn btn-outline-info" title="Détails">
                        <i class="bi bi-eye"></i>
                      </a>
                      <a href="update.php?id=<?=$asset['id']?>" class="btn btn-outline-primary" title="Modifier">
                        <i class="bi bi-pencil"></i>
                      </a>
                      <a href="delete.php?id=<?=$asset['id']?>" class="btn btn-outline-danger" 
                         onclick="return confirm('Supprimer cet actif ?')" title="Supprimer">
                        <i class="bi bi-trash"></i>
                      </a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Légende -->
  <div class="card mt-3 bg-light">
    <div class="card-body">
      <h6><i class="bi bi-info-circle"></i> Informations sur l'amortissement</h6>
      <ul class="small mb-0">
        <li><strong>Amortissement linéaire</strong> : Répartition égale sur toute la durée (ex: 20% par an sur 5 ans)</li>
        <li><strong>Amortissement dégressif</strong> : Montant plus élevé les premières années (coefficient 2.5)</li>
        <li><strong>Valeur nette comptable</strong> : Prix d'achat - Amortissement cumulé (minimum = valeur résiduelle)</li>
        <li><strong>Abonnements</strong> : Les montants récurrents s'ajoutent aux dépenses mensuelles</li>
      </ul>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
