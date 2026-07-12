<?php
// public/assets/detail.php - Détail d'un actif avec historique d'amortissement
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: list.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM assets WHERE id = ?");
$stmt->execute([$id]);
$asset = $stmt->fetch();

if (!$asset) {
    header('Location: list.php');
    exit;
}

// Fonction de calcul d'amortissement (identique à list.php)
function calculateDepreciation($asset) {
    $purchasePrice = (float)$asset['purchase_price'];
    $residualValue = (float)$asset['residual_value'];
    $depreciationYears = (float)$asset['depreciation_years'];
    $purchaseDate = new DateTime($asset['purchase_date']);
    $today = new DateTime();
    
    $interval = $purchaseDate->diff($today);
    $yearsElapsed = $interval->y + ($interval->m / 12) + ($interval->d / 365);
    
    if ($asset['depreciation_method'] === 'none') {
        return [
            'accumulated' => 0.00,
            'current_value' => $purchasePrice,
            'annual_rate' => 0.00,
            'monthly_amount' => 0.00,
            'is_fully_depreciated' => false,
            'years_elapsed' => $yearsElapsed,
            'years_remaining' => 0
        ];
    }
    
    $depreciableAmount = $purchasePrice - $residualValue;
    
    if ($asset['depreciation_method'] === 'linear') {
        $annualDepreciation = $depreciableAmount / $depreciationYears;
        $monthlyDepreciation = $annualDepreciation / 12;
        $accumulatedDepreciation = min($annualDepreciation * $yearsElapsed, $depreciableAmount);
        $currentValue = max($purchasePrice - $accumulatedDepreciation, $residualValue);
        $annualRate = ($depreciationYears > 0) ? (100 / $depreciationYears) : 0;
    } else {
        $coefficient = 2.5;
        $degressiveRate = ($coefficient / $depreciationYears) * 100;
        $accumulatedDepreciation = 0;
        $remainingValue = $purchasePrice;
        
        for ($year = 0; $year < floor($yearsElapsed); $year++) {
            $yearDepreciation = $remainingValue * ($degressiveRate / 100);
            $accumulatedDepreciation += $yearDepreciation;
            $remainingValue -= $yearDepreciation;
        }
        
        $partialYear = $yearsElapsed - floor($yearsElapsed);
        $currentYearDepreciation = $remainingValue * ($degressiveRate / 100) * $partialYear;
        $accumulatedDepreciation += $currentYearDepreciation;
        
        $accumulatedDepreciation = min($accumulatedDepreciation, $depreciableAmount);
        $currentValue = max($purchasePrice - $accumulatedDepreciation, $residualValue);
        $annualRate = $degressiveRate;
        $monthlyDepreciation = ($accumulatedDepreciation / max($yearsElapsed * 12, 1));
    }
    
    $isFullyDepreciated = ($currentValue <= $residualValue) && ($yearsElapsed >= $depreciationYears);
    $yearsRemaining = max(0, $depreciationYears - $yearsElapsed);
    
    return [
        'accumulated' => $accumulatedDepreciation,
        'current_value' => $currentValue,
        'annual_rate' => $annualRate,
        'monthly_amount' => $monthlyDepreciation ?? 0,
        'is_fully_depreciated' => $isFullyDepreciated,
        'years_elapsed' => $yearsElapsed,
        'years_remaining' => $yearsRemaining
    ];
}

$depreciation = calculateDepreciation($asset);

// Générer un tableau d'amortissement année par année
$depreciationSchedule = [];
if ($asset['depreciation_method'] !== 'none') {
    $purchasePrice = (float)$asset['purchase_price'];
    $residualValue = (float)$asset['residual_value'];
    $depreciationYears = (float)$asset['depreciation_years'];
    $depreciableAmount = $purchasePrice - $residualValue;
    $purchaseDate = new DateTime($asset['purchase_date']);
    
    if ($asset['depreciation_method'] === 'linear') {
        $annualDepreciation = $depreciableAmount / $depreciationYears;
        $accumulated = 0;
        
        for ($year = 1; $year <= ceil($depreciationYears); $year++) {
            $yearDate = clone $purchaseDate;
            $yearDate->modify("+" . ($year - 1) . " year");
            
            $isPartialYear = ($year > $depreciationYears);
            $yearAmount = $isPartialYear 
                ? ($depreciableAmount - $accumulated) 
                : $annualDepreciation;
            
            $accumulated += $yearAmount;
            $netValue = $purchasePrice - $accumulated;
            
            $depreciationSchedule[] = [
                'year' => $year,
                'date' => $yearDate->format('Y'),
                'depreciation' => $yearAmount,
                'accumulated' => $accumulated,
                'net_value' => max($netValue, $residualValue)
            ];
            
            if ($accumulated >= $depreciableAmount) break;
        }
    } else {
        // Dégressif
        $coefficient = 2.5;
        $rate = ($coefficient / $depreciationYears);
        $accumulated = 0;
        $remainingValue = $purchasePrice;
        
        for ($year = 1; $year <= ceil($depreciationYears * 1.5); $year++) {
            $yearDate = clone $purchaseDate;
            $yearDate->modify("+" . ($year - 1) . " year");
            
            $yearAmount = min($remainingValue * $rate, $depreciableAmount - $accumulated);
            $accumulated += $yearAmount;
            $remainingValue -= $yearAmount;
            $netValue = $purchasePrice - $accumulated;
            
            $depreciationSchedule[] = [
                'year' => $year,
                'date' => $yearDate->format('Y'),
                'depreciation' => $yearAmount,
                'accumulated' => $accumulated,
                'net_value' => max($netValue, $residualValue)
            ];
            
            if ($accumulated >= $depreciableAmount || $yearAmount < 0.01) break;
        }
    }
}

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

$formatDA = function($n) {
    return number_format((float)$n, 2, ',', ' ') . ' DA';
};

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="bi bi-tools"></i> Détail de l'Actif</h1>
    <div>
      <a href="update.php?id=<?=$asset['id']?>" class="btn btn-primary">
        <i class="bi bi-pencil"></i> Modifier
      </a>
      <a href="list.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Retour
      </a>
    </div>
  </div>

  <?php if (isset($_GET['updated'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
      <i class="bi bi-check-circle"></i> Actif mis à jour avec succès.
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <div class="row">
    <!-- Informations principales -->
    <div class="col-md-8">
      <div class="card mb-3">
        <div class="card-header bg-primary text-white">
          <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informations Générales</h5>
        </div>
        <div class="card-body">
          <div class="row mb-3">
            <div class="col-md-6">
              <h3 class="mb-2"><?=h($asset['name'])?></h3>
              <span class="badge bg-secondary fs-6"><?=h(getCategoryLabel($asset['category']))?></span>
              <span class="badge <?= $asset['status'] === 'active' ? 'bg-success' : 'bg-warning' ?> fs-6">
                <?=h(getStatusLabel($asset['status']))?>
              </span>
            </div>
            <div class="col-md-6 text-end">
              <small class="text-muted d-block">Acheté le</small>
              <h4><?=h(date('d/m/Y', strtotime($asset['purchase_date'])))?></h4>
            </div>
          </div>
          
          <?php if ($asset['description']): ?>
            <div class="mb-3">
              <strong>Description:</strong>
              <p class="mb-0"><?=nl2br(h($asset['description']))?></p>
            </div>
          <?php endif; ?>
          
          <div class="row">
            <?php if ($asset['serial_number']): ?>
              <div class="col-md-6 mb-2">
                <strong><i class="bi bi-hash"></i> N° Série:</strong> <?=h($asset['serial_number'])?>
              </div>
            <?php endif; ?>
            <?php if ($asset['location']): ?>
              <div class="col-md-6 mb-2">
                <strong><i class="bi bi-geo-alt"></i> Emplacement:</strong> <?=h($asset['location'])?>
              </div>
            <?php endif; ?>
            <?php if ($asset['supplier']): ?>
              <div class="col-md-6 mb-2">
                <strong><i class="bi bi-shop"></i> Fournisseur:</strong> <?=h($asset['supplier'])?>
              </div>
            <?php endif; ?>
            <?php if ($asset['invoice_number']): ?>
              <div class="col-md-6 mb-2">
                <strong><i class="bi bi-receipt"></i> Facture:</strong> <?=h($asset['invoice_number'])?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Tableau d'amortissement -->
      <?php if (!empty($depreciationSchedule)): ?>
        <div class="card mb-3">
          <div class="card-header bg-warning text-dark">
            <h5 class="mb-0"><i class="bi bi-table"></i> Plan d'Amortissement</h5>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-sm table-hover mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Année</th>
                    <th>Exercice</th>
                    <th class="text-end">Amortissement</th>
                    <th class="text-end">Cumulé</th>
                    <th class="text-end">Valeur nette</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($depreciationSchedule as $row): ?>
                    <tr>
                      <td><strong><?=$row['year']?></strong></td>
                      <td><?=$row['date']?></td>
                      <td class="text-end text-danger"><?=h($formatDA($row['depreciation']))?></td>
                      <td class="text-end"><?=h($formatDA($row['accumulated']))?></td>
                      <td class="text-end text-success"><strong><?=h($formatDA($row['net_value']))?></strong></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <!-- Maintenance & Garantie -->
      <?php if ($asset['warranty_end_date'] || $asset['maintenance_schedule'] || $asset['last_maintenance_date']): ?>
        <div class="card mb-3">
          <div class="card-header bg-info text-white">
            <h5 class="mb-0"><i class="bi bi-wrench"></i> Maintenance & Garantie</h5>
          </div>
          <div class="card-body">
            <div class="row">
              <?php if ($asset['warranty_end_date']): ?>
                <div class="col-md-6 mb-2">
                  <strong><i class="bi bi-shield-check"></i> Garantie jusqu'au:</strong>
                  <?=h(date('d/m/Y', strtotime($asset['warranty_end_date'])))?>
                </div>
              <?php endif; ?>
              <?php if ($asset['maintenance_schedule']): ?>
                <div class="col-md-6 mb-2">
                  <strong><i class="bi bi-calendar-event"></i> Périodicité:</strong>
                  <?=h($asset['maintenance_schedule'])?>
                </div>
              <?php endif; ?>
              <?php if ($asset['last_maintenance_date']): ?>
                <div class="col-md-6 mb-2">
                  <strong><i class="bi bi-clock-history"></i> Dernière maintenance:</strong>
                  <?=h(date('d/m/Y', strtotime($asset['last_maintenance_date'])))?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <!-- Notes -->
      <?php if ($asset['notes']): ?>
        <div class="card mb-3">
          <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-sticky"></i> Notes</h5>
          </div>
          <div class="card-body">
            <p class="mb-0"><?=nl2br(h($asset['notes']))?></p>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Panneau latéral -->
    <div class="col-md-4">
      <!-- Résumé financier -->
      <div class="card mb-3 border-success">
        <div class="card-header bg-success text-white">
          <h6 class="mb-0"><i class="bi bi-cash-stack"></i> Résumé Financier</h6>
        </div>
        <div class="card-body">
          <div class="mb-3">
            <small class="text-muted">Prix d'achat</small>
            <h4 class="mb-0"><?=h($formatDA($asset['purchase_price']))?></h4>
          </div>
          <hr>
          <div class="mb-3">
            <small class="text-muted">Amortissement cumulé</small>
            <h4 class="text-danger mb-0">-<?=h($formatDA($depreciation['accumulated']))?></h4>
            <div class="progress mt-2" style="height: 8px;">
              <?php 
                $percent = $asset['purchase_price'] > 0 
                  ? ($depreciation['accumulated'] / $asset['purchase_price']) * 100 
                  : 0;
              ?>
              <div class="progress-bar bg-danger" role="progressbar" 
                   style="width: <?=min($percent, 100)?>%"></div>
            </div>
            <small class="text-muted"><?=number_format($percent, 1)?>% amorti</small>
          </div>
          <hr>
          <div class="mb-0">
            <small class="text-muted">Valeur nette comptable</small>
            <h3 class="text-success mb-0"><?=h($formatDA($depreciation['current_value']))?></h3>
            <?php if ($depreciation['is_fully_depreciated']): ?>
              <span class="badge bg-warning text-dark mt-2">
                <i class="bi bi-exclamation-triangle"></i> Totalement amorti
              </span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Amortissement -->
      <?php if ($asset['depreciation_method'] !== 'none'): ?>
        <div class="card mb-3 border-warning">
          <div class="card-header bg-warning text-dark">
            <h6 class="mb-0"><i class="bi bi-graph-down"></i> Amortissement</h6>
          </div>
          <div class="card-body">
            <div class="mb-2">
              <strong>Méthode:</strong>
              <span class="badge bg-secondary">
                <?= $asset['depreciation_method'] === 'linear' ? 'Linéaire' : 'Dégressif' ?>
              </span>
            </div>
            <div class="mb-2">
              <strong>Durée:</strong> <?=$asset['depreciation_years']?> ans
            </div>
            <div class="mb-2">
              <strong>Taux annuel:</strong> <?=number_format($depreciation['annual_rate'], 2)?>%
            </div>
            <div class="mb-2">
              <strong>Mensuel:</strong> <?=h($formatDA($depreciation['monthly_amount']))?>
            </div>
            <hr>
            <div class="mb-2">
              <strong>Écoulé:</strong> <?=number_format($depreciation['years_elapsed'], 1)?> ans
            </div>
            <div class="mb-2">
              <strong>Restant:</strong> <?=number_format($depreciation['years_remaining'], 1)?> ans
            </div>
            <?php if ($asset['residual_value'] > 0): ?>
              <div class="mb-0">
                <strong>Valeur résiduelle:</strong> <?=h($formatDA($asset['residual_value']))?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Abonnement -->
      <?php if ($asset['is_recurring']): ?>
        <div class="card mb-3 border-info">
          <div class="card-header bg-info text-white">
            <h6 class="mb-0"><i class="bi bi-arrow-repeat"></i> Abonnement Récurrent</h6>
          </div>
          <div class="card-body">
            <?php if ($asset['subscription_start_date']): ?>
              <div class="mb-2">
                <strong><i class="bi bi-calendar-check"></i> Début de l'abonnement:</strong>
                <?=h(date('d/m/Y', strtotime($asset['subscription_start_date'])))?>
              </div>
              <hr class="my-2">
            <?php endif; ?>
            <div class="mb-2">
              <?php 
                $periodLabels = ['monthly' => 'Mensuel', 'quarterly' => 'Trimestriel', 'biannual' => 'Semestriel', 'annual' => 'Annuel'];
                $periodLabel = $periodLabels[$asset['recurring_period'] ?? 'monthly'] ?? 'Mensuel';
                
                // Calculer le coût journalier
                $amount = (float)$asset['recurring_amount'];
                $daysMap = ['monthly' => 30, 'quarterly' => 90, 'biannual' => 180, 'annual' => 365];
                $days = $daysMap[$asset['recurring_period'] ?? 'monthly'] ?? 30;
                $dailyCost = $amount > 0 ? $amount / $days : 0;
              ?>
              <strong>Montant <?=$periodLabel?>:</strong>
              <h4 class="text-primary mb-0"><?=h($formatDA($asset['recurring_amount']))?></h4>
            </div>
            <div class="mb-2">
              <div class="alert alert-success mb-0 py-2">
                <i class="bi bi-calculator"></i> <strong>Coût journalier:</strong> 
                <span class="fs-5"><?=h($formatDA($dailyCost))?>/jour</span>
              </div>
            </div>
            <?php if ($asset['next_payment_date']): ?>
              <hr class="my-2">
              <div class="mb-0">
                <strong><i class="bi bi-calendar-event"></i> Prochaine échéance:</strong><br>
                <?=h(date('d/m/Y', strtotime($asset['next_payment_date'])))?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Actions -->
      <div class="card border-danger">
        <div class="card-body">
          <a href="delete.php?id=<?=$asset['id']?>" class="btn btn-danger w-100"
             onclick="return confirm('Supprimer définitivement cet actif ?')">
            <i class="bi bi-trash"></i> Supprimer l'actif
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>