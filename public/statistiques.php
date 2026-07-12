<?php
// public/statistiques.php - page de statistiques complètes
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/date_filter.php';
require_login();

// Date range filter
[$start_date, $end_date] = getDateRangeFromRequest();

// Helper function to apply date filter
function applyDateFilter($base_query, $table, $date_column = null) {
    global $pdo, $start_date, $end_date;
    
    if (!$date_column) {
        $date_column = findDateColumn($pdo, $table);
    }
    
    if (($start_date !== '' || $end_date !== '') && $date_column) {
        $sd = $start_date !== '' ? $start_date : '1970-01-01';
        $ed = $end_date !== '' ? $end_date : date('Y-m-d');
        // Détecte si la requête contient déjà un WHERE
        $connector = stripos($base_query, 'WHERE') !== false ? ' AND' : ' WHERE';
        return [$base_query . $connector . " DATE($date_column) BETWEEN ? AND ?", [$sd, $ed]];
    }
    return [$base_query, []];
}

// 1. COMPTAGES GÉNÉRAUX
$counts = [];
$tables = ['clients','vehicles','interventions','expenses','parts','employee_salaries'];
foreach ($tables as $t) {
    $dateCol = findDateColumn($pdo, $t);
    if (($start_date !== '' || $end_date !== '') && $dateCol) {
        $sd = $start_date !== '' ? $start_date : '1970-01-01';
        $ed = $end_date !== '' ? $end_date : date('Y-m-d');
        $q = "SELECT COUNT(*) AS c FROM $t WHERE DATE($dateCol) BETWEEN ? AND ?";
        $st = $pdo->prepare($q);
        $st->execute([$sd, $ed]);
        $counts[$t] = (int)$st->fetchColumn();
    } else {
        $stmt = $pdo->query("SELECT COUNT(*) AS c FROM $t");
        $counts[$t] = (int)$stmt->fetchColumn();
    }
}

// Vérifications kilométrage
try {
    [$q, $params] = applyDateFilter("SELECT COUNT(*) AS c FROM verifications_kilometrage", "verifications_kilometrage");
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $counts['verifications'] = (int)$stmt->fetchColumn();
} catch (Exception $e) {
    $counts['verifications'] = 0;
}

// Reprogrammations
try {
    [$q, $params] = applyDateFilter("SELECT COUNT(*) AS c FROM reprogrammations", "reprogrammations");
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $counts['reprogrammations'] = (int)$stmt->fetchColumn();
} catch (Exception $e) {
    $counts['reprogrammations'] = 0;
}

// Pièces vendues directement
try {
    [$q, $params] = applyDateFilter("SELECT COUNT(*) AS c FROM parts_sold", "parts_sold");
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $counts['parts_sold'] = (int)$stmt->fetchColumn();
} catch (Exception $e) {
    $counts['parts_sold'] = 0;
}

// 2. REVENUS DÉTAILLÉS
// Chiffre d'affaires des interventions terminées (pour référence)
[$q, $params] = applyDateFilter("SELECT IFNULL(SUM(total),0) FROM interventions WHERE status = 'completed'", "interventions");
$stmt = $pdo->prepare($q);
$stmt->execute($params);
$interventions_ca = (float)$stmt->fetchColumn();

// Reprogrammations
try {
    [$q, $params] = applyDateFilter("SELECT IFNULL(SUM(amount_paid),0) FROM reprogrammations", "reprogrammations");
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $reprogrammations_revenue = (float)$stmt->fetchColumn();
} catch (Exception $e) {
    $reprogrammations_revenue = 0.0;
}

// 3. PIÈCES - Coûts et Bénéfices
// Coût d'achat des pièces dans interventions (utiliser purchase_price de la table parts pour les pièces de stock)
try {
    [$q, $params] = applyDateFilter("SELECT IFNULL(SUM(p.purchase_price * ip.quantity),0) FROM intervention_parts ip JOIN interventions i ON ip.intervention_id = i.id JOIN parts p ON ip.part_id = p.id WHERE i.status = 'completed' AND ip.part_id IS NOT NULL", "interventions", "i.start_date");
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $parts_intervention_purchase_cost = (float)$stmt->fetchColumn();
} catch (Exception $e) {
    $parts_intervention_purchase_cost = 0.0;
}

// Prix de vente des pièces dans interventions terminées
[$q, $params] = applyDateFilter("SELECT IFNULL(SUM(ip.total),0) FROM intervention_parts ip JOIN interventions i ON ip.intervention_id = i.id WHERE i.status = 'completed'", "interventions", "i.start_date");
$stmt = $pdo->prepare($q);
$stmt->execute($params);
$parts_intervention_sale_price = (float)$stmt->fetchColumn();

// Bénéfices sur pièces d'intervention
try {
    [$q, $params] = applyDateFilter("SELECT IFNULL(SUM(ip.benefit),0) FROM intervention_parts ip JOIN interventions i ON ip.intervention_id = i.id WHERE i.status = 'completed'", "interventions", "i.start_date");
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $parts_intervention_benefit = (float)$stmt->fetchColumn();
} catch (Exception $e) {
    $parts_intervention_benefit = 0.0;
}

// Services (considérés comme 100% bénéfice)
try {
    [$q, $params] = applyDateFilter("SELECT IFNULL(SUM(s.total),0) FROM intervention_services s JOIN interventions i ON s.intervention_id = i.id WHERE i.status = 'completed'", "interventions", "i.start_date");
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $services_total = (float)$stmt->fetchColumn();
} catch (Exception $e) {
    $services_total = 0.0;
}

// Pièces vendues directement
try {
    // Coût d'achat des pièces vendues directement
    [$q, $params] = applyDateFilter("SELECT IFNULL(SUM(COALESCE(unit_purchase_price, 0) * quantity),0) FROM parts_sold", "parts_sold");
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $parts_direct_purchase_cost = (float)$stmt->fetchColumn();
    
    // Prix de vente des pièces vendues directement
    [$q, $params] = applyDateFilter("SELECT IFNULL(SUM(total_price),0) FROM parts_sold", "parts_sold");
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $parts_direct_sale_price = (float)$stmt->fetchColumn();
    
    [$q, $params] = applyDateFilter("SELECT IFNULL(SUM(benefit),0) FROM parts_sold", "parts_sold");
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $parts_direct_benefit = (float)$stmt->fetchColumn();
} catch (Exception $e) {
    $parts_direct_purchase_cost = 0.0;
    $parts_direct_sale_price = 0.0;
    $parts_direct_benefit = 0.0;
}

// COÛT D'ACHAT TOTAL (ce qui est dépensé pour acheter les pièces)
$parts_total_purchase_cost = $parts_intervention_purchase_cost + $parts_direct_purchase_cost;

// PRIX DE VENTE TOTAL (ce que les clients paient)
$parts_total_sale_price = $parts_intervention_sale_price + $parts_direct_sale_price;

// BÉNÉFICE TOTAL sur les pièces
$parts_total_benefit = $parts_intervention_benefit + $parts_direct_benefit;

// BÉNÉFICE TOTAL DES INTERVENTIONS (pièces + services + vérifications)
$interventions_benefit = $parts_intervention_benefit + $services_total;

// Total des revenus = BÉNÉFICE des interventions + reprogrammations (comme financial_summary.php)
$total_revenus = $interventions_benefit + $reprogrammations_revenue;

// 4. DÉPENSES
// Dépenses générales
[$q, $params] = applyDateFilter("SELECT IFNULL(SUM(amount),0) FROM expenses", "expenses");
$stmt = $pdo->prepare($q);
$stmt->execute($params);
$expenses_general = (float)$stmt->fetchColumn();

// Salaires
[$q, $params] = applyDateFilter("SELECT IFNULL(SUM(amount),0) FROM employee_salaries", "employee_salaries");
$stmt = $pdo->prepare($q);
$stmt->execute($params);
$expenses_salaries = (float)$stmt->fetchColumn();

// Frais véhicules
[$q, $params] = applyDateFilter("SELECT IFNULL(SUM(fees),0) FROM vehicles", "vehicles");
$stmt = $pdo->prepare($q);
$stmt->execute($params);
$expenses_vehicles_fees = (float)$stmt->fetchColumn();

$total_depenses = $expenses_general + $expenses_salaries + $expenses_vehicles_fees + $parts_total_purchase_cost;

// 5. BÉNÉFICE NET
// Revenus = bénéfice des interventions + reprogrammations
// Le CA des interventions est déjà décomposé en : bénéfice pièces + services (100% bénéfice)
$benefice_net = $interventions_benefit + $reprogrammations_revenue - $expenses_general - $expenses_salaries - $expenses_vehicles_fees + $parts_direct_benefit;

// 6. STATISTIQUES PAR STATUT D'INTERVENTION
[$q, $params] = applyDateFilter("SELECT status, COUNT(*) as count, IFNULL(SUM(total),0) as total FROM interventions", "interventions");
$q .= " GROUP BY status";
$stmt = $pdo->prepare($q);
$stmt->execute($params);
$interventions_by_status = $stmt->fetchAll();

// 7. TOP CLIENTS (par revenu total)
try {
    [$q, $params] = applyDateFilter("SELECT c.name, COUNT(DISTINCT i.id) as nb_interventions, IFNULL(SUM(i.total),0) as total FROM clients c LEFT JOIN vehicles v ON v.client_id = c.id LEFT JOIN interventions i ON i.vehicle_id = v.id", "interventions", "i.start_date");
    $q .= " GROUP BY c.id, c.name ORDER BY total DESC LIMIT 10";
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $top_clients = $stmt->fetchAll();
} catch (Exception $e) {
    $top_clients = [];
}

// 8. TOP TECHNICIENS (par nombre d'interventions assignées)
try {
    [$base, $params] = applyDateFilter("SELECT e.name, COUNT(DISTINCT ia.intervention_id) as nb_interventions, IFNULL(SUM(i.total * ia.percent / 100), 0) as total_earnings FROM employees e LEFT JOIN intervention_assignments ia ON ia.employee_id = e.id LEFT JOIN interventions i ON i.id = ia.intervention_id", "interventions", "i.start_date");
    $q = $base . " GROUP BY e.id, e.name ORDER BY nb_interventions DESC LIMIT 10";
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $top_technicians = $stmt->fetchAll();
} catch (Exception $e) {
    $top_technicians = [];
}

// 9. TOP CATÉGORIES D'INTERVENTION
try {
    [$q, $params] = applyDateFilter("SELECT ic.name, COUNT(i.id) as count, IFNULL(SUM(i.total),0) as total FROM intervention_categories ic LEFT JOIN interventions i ON i.category_id = ic.id", "interventions", "i.start_date");
    $q .= " GROUP BY ic.id, ic.name ORDER BY count DESC LIMIT 10";
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $top_categories = $stmt->fetchAll();
} catch (Exception $e) {
    $top_categories = [];
}

// 10. TOP PIÈCES VENDUES
try {
    [$q, $params] = applyDateFilter("SELECT ip.name, SUM(ip.quantity) as qty, IFNULL(SUM(ip.total),0) as total FROM intervention_parts ip JOIN interventions i ON ip.intervention_id = i.id", "interventions", "i.start_date");
    $q .= " GROUP BY ip.name ORDER BY qty DESC LIMIT 10";
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $top_parts = $stmt->fetchAll();
} catch (Exception $e) {
    $top_parts = [];
}

// 11. ÉVOLUTION MENSUELLE (12 derniers mois)
$start_chart = date('Y-m-01', strtotime('-11 months'));
[$q, $params] = applyDateFilter("SELECT YEAR(start_date) AS y, MONTH(start_date) AS m, IFNULL(SUM(total),0) AS revenue, COUNT(*) as count FROM interventions", "interventions");
$q .= " GROUP BY y, m ORDER BY y, m";
$stmt = $pdo->prepare($q);
$stmt->execute($params);
$monthly_data = $stmt->fetchAll();

$months = [];
$labels = [];
$revenues = [];
$counts_monthly = [];

for ($i = 0; $i < 12; $i++) {
    $dt = new DateTime($start_chart);
    if ($i) $dt->modify("+{$i} months");
    $key = $dt->format('Y-m');
    $months[$key] = ['revenue' => 0.0, 'count' => 0];
    $labels[] = $dt->format('M Y');
}

foreach ($monthly_data as $r) {
    $key = sprintf('%04d-%02d', $r['y'], $r['m']);
    if (array_key_exists($key, $months)) {
        $months[$key] = ['revenue' => (float)$r['revenue'], 'count' => (int)$r['count']];
    }
}

foreach ($months as $m) {
    $revenues[] = $m['revenue'];
    $counts_monthly[] = $m['count'];
}

// 12. STATISTIQUES PAR TYPE DE DÉPENSE
$expenses_breakdown = [
    'Dépenses générales' => $expenses_general,
    'Salaires' => $expenses_salaries,
    'Frais véhicules' => $expenses_vehicles_fees,
    'Coût pièces (achat)' => $parts_total_purchase_cost
];

// 13. TAUX DE COMPLÉTION
$total_interventions = $counts['interventions'];
$completed_interventions = 0;
foreach ($interventions_by_status as $stat) {
    if ($stat['status'] === 'completed') {
        $completed_interventions = (int)$stat['count'];
    }
}
$completion_rate = $total_interventions > 0 ? ($completed_interventions / $total_interventions * 100) : 0;

// Format helper
$formatDA = function($n) {
    return number_format((float)$n, 2, ',', '') . ' DA';
};

$formatPercent = function($n) {
    return number_format((float)$n, 1, ',', '') . '%';
};

require_once __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?=BASE_URL?>css/status-badges.css">

<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 mb-0"><i class="bi bi-graph-up"></i> Statistiques Complètes</h1>
  <a class="btn btn-outline-primary" href="<?=h(BASE_URL)?>">
    <i class="bi bi-house"></i> Dashboard
  </a>
</div>

<!-- Filtre de date -->
<?php renderDateFilterForm($start_date, $end_date); ?>

<!-- VUE D'ENSEMBLE FINANCIÈRE -->
<div class="card mb-4 border-primary">
  <div class="card-header bg-primary text-white">
    <h5 class="mb-0"><i class="bi bi-cash-stack"></i> Vue d'Ensemble Financière</h5>
  </div>
  <div class="card-body">
    <div class="row">
      <div class="col-md-3 mb-3">
        <div class="card h-100 bg-success bg-opacity-10 border-success">
          <div class="card-body text-center">
            <i class="bi bi-arrow-up-circle text-success" style="font-size: 2rem;"></i>
            <h6 class="mt-2">Total Revenus</h6>
            <p class="display-6 text-success mb-0"><?=h($formatDA($total_revenus))?></p>
            <small class="text-muted">Interventions + Vérifications + Reprogrammations + Véhicules</small>
          </div>
        </div>
      </div>
      <div class="col-md-3 mb-3">
        <div class="card h-100 bg-danger bg-opacity-10 border-danger">
          <div class="card-body text-center">
            <i class="bi bi-arrow-down-circle text-danger" style="font-size: 2rem;"></i>
            <h6 class="mt-2">Total Dépenses</h6>
            <p class="display-6 text-danger mb-0"><?=h($formatDA($total_depenses))?></p>
            <small class="text-muted">Toutes dépenses incluses</small>
          </div>
        </div>
      </div>
      <div class="col-md-3 mb-3">
        <div class="card h-100 bg-info bg-opacity-10 border-info">
          <div class="card-body text-center">
            <i class="bi bi-gift text-info" style="font-size: 2rem;"></i>
            <h6 class="mt-2">Bénéfices Pièces</h6>
            <p class="display-6 text-info mb-0"><?=h($formatDA($parts_total_benefit))?></p>
            <small class="text-muted">Marges sur pièces</small>
          </div>
        </div>
      </div>
      <div class="col-md-3 mb-3">
        <div class="card h-100 <?= $benefice_net >= 0 ? 'bg-success' : 'bg-danger' ?> text-white">
          <div class="card-body text-center">
            <i class="bi bi-trophy" style="font-size: 2rem;"></i>
            <h6 class="mt-2">Bénéfice Net</h6>
            <p class="display-6 mb-0"><?=h($formatDA($benefice_net))?></p>
            <small>Revenus - Dépenses + Bénéfices</small>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- DÉTAIL DES REVENUS -->
<div class="row mb-4">
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header bg-success text-white">
        <h6 class="mb-0"><i class="bi bi-arrow-up-circle"></i> Détail des Revenus</h6>
      </div>
      <div class="card-body">
        <table class="table table-sm">
          <tbody>
            <tr>
              <td><i class="bi bi-tools"></i> Bénéfice interventions</td>
              <td class="text-end"><strong><?=h($formatDA($interventions_benefit))?></strong></td>
            </tr>
            <tr>
              <td><i class="bi bi-cpu"></i> Reprogrammations</td>
              <td class="text-end"><strong><?=h($formatDA($reprogrammations_revenue))?></strong></td>
            </tr>
            <tr class="table-success">
              <td><strong>TOTAL REVENUS</strong></td>
              <td class="text-end"><strong><?=h($formatDA($total_revenus))?></strong></td>
            </tr>
          </tbody>
        </table>
        <canvas id="chartRevenus" height="150"></canvas>
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header bg-danger text-white">
        <h6 class="mb-0"><i class="bi bi-arrow-down-circle"></i> Détail des Dépenses</h6>
      </div>
      <div class="card-body">
        <table class="table table-sm">
          <tbody>
            <tr>
              <td><i class="bi bi-receipt"></i> Dépenses générales</td>
              <td class="text-end"><strong><?=h($formatDA($expenses_general))?></strong></td>
            </tr>
            <tr>
              <td><i class="bi bi-people"></i> Salaires employés</td>
              <td class="text-end"><strong><?=h($formatDA($expenses_salaries))?></strong></td>
            </tr>
            <tr>
              <td><i class="bi bi-car-front"></i> Frais véhicules</td>
              <td class="text-end"><strong><?=h($formatDA($expenses_vehicles_fees))?></strong></td>
            </tr>
            <tr>
              <td><i class="bi bi-gear"></i> Coût pièces (achat)</td>
              <td class="text-end"><strong><?=h($formatDA($parts_total_purchase_cost))?></strong></td>
            </tr>
            <tr class="table-danger">
              <td><strong>TOTAL DÉPENSES</strong></td>
              <td class="text-end"><strong><?=h($formatDA($total_depenses))?></strong></td>
            </tr>
          </tbody>
        </table>
        <canvas id="chartDepenses" height="150"></canvas>
      </div>
    </div>
  </div>
</div>

<!-- COMPTEURS GÉNÉRAUX -->
<div class="card mb-4">
  <div class="card-header bg-info text-white">
    <h6 class="mb-0"><i class="bi bi-calculator"></i> Compteurs Généraux</h6>
  </div>
  <div class="card-body">
    <div class="row text-center">
      <div class="col-md-2 mb-3">
        <div class="p-3 border rounded">
          <i class="bi bi-person-lines-fill text-primary" style="font-size: 2rem;"></i>
          <h3 class="mt-2"><?=h($counts['clients'])?></h3>
          <small class="text-muted">Clients</small>
        </div>
      </div>
      <div class="col-md-2 mb-3">
        <div class="p-3 border rounded">
          <i class="bi bi-car-front text-success" style="font-size: 2rem;"></i>
          <h3 class="mt-2"><?=h($counts['vehicles'])?></h3>
          <small class="text-muted">Véhicules</small>
        </div>
      </div>
      <div class="col-md-2 mb-3">
        <div class="p-3 border rounded">
          <i class="bi bi-tools text-warning" style="font-size: 2rem;"></i>
          <h3 class="mt-2"><?=h($counts['interventions'])?></h3>
          <small class="text-muted">Interventions</small>
        </div>
      </div>
      <div class="col-md-2 mb-3">
        <div class="p-3 border rounded">
          <i class="bi bi-gear text-info" style="font-size: 2rem;"></i>
          <h3 class="mt-2"><?=h($counts['parts'])?></h3>
          <small class="text-muted">Pièces stock</small>
        </div>
      </div>
      <div class="col-md-2 mb-3">
        <div class="p-3 border rounded">
          <i class="bi bi-receipt text-danger" style="font-size: 2rem;"></i>
          <h3 class="mt-2"><?=h($counts['expenses'])?></h3>
          <small class="text-muted">Dépenses</small>
        </div>
      </div>
      <div class="col-md-2 mb-3">
        <div class="p-3 border rounded">
          <i class="bi bi-cash-coin text-success" style="font-size: 2rem;"></i>
          <h3 class="mt-2"><?=h($counts['employee_salaries'])?></h3>
          <small class="text-muted">Paiements</small>
        </div>
      </div>
    </div>
    <div class="row text-center mt-2">
      <div class="col-md-3 mb-3">
        <div class="p-3 border rounded">
          <i class="bi bi-speedometer text-primary" style="font-size: 2rem;"></i>
          <h3 class="mt-2"><?=h($counts['verifications'])?></h3>
          <small class="text-muted">Vérifications</small>
        </div>
      </div>
      <div class="col-md-3 mb-3">
        <div class="p-3 border rounded">
          <i class="bi bi-cpu text-dark" style="font-size: 2rem;"></i>
          <h3 class="mt-2"><?=h($counts['reprogrammations'])?></h3>
          <small class="text-muted">Reprogrammations</small>
        </div>
      </div>
      <div class="col-md-3 mb-3">
        <div class="p-3 border rounded">
          <i class="bi bi-cart-check text-success" style="font-size: 2rem;"></i>
          <h3 class="mt-2"><?=h($counts['parts_sold'])?></h3>
          <small class="text-muted">Ventes directes</small>
        </div>
      </div>
      <div class="col-md-3 mb-3">
        <div class="p-3 border rounded bg-success bg-opacity-10">
          <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
          <h3 class="mt-2"><?=h($completed_interventions)?></h3>
          <small class="text-muted">Terminées</small>
        </div>
      </div>
    </div>
    <div class="row text-center mt-2">
      <div class="col-md-6 offset-md-3 mb-3">
        <div class="p-3 border rounded bg-info bg-opacity-10">
          <i class="bi bi-percent text-info" style="font-size: 2rem;"></i>
          <h3 class="mt-2"><?=h($formatPercent($completion_rate))?></h3>
          <small class="text-muted">Taux complétion</small>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- INTERVENTIONS PAR STATUT -->
<div class="card mb-4">
  <div class="card-header bg-warning">
    <h6 class="mb-0"><i class="bi bi-clipboard-check"></i> Interventions par Statut</h6>
  </div>
  <div class="card-body">
    <div class="row">
      <div class="col-md-6">
        <table class="table table-sm">
          <thead>
            <tr>
              <th>Statut</th>
              <th class="text-end">Nombre</th>
              <th class="text-end">Total (DA)</th>
            </tr>
          </thead>
          <tbody>
            <?php 
            $status_labels = get_status_labels();
            foreach ($interventions_by_status as $stat): 
              $label = $status_labels[$stat['status']] ?? ucfirst($stat['status']);
            ?>
            <tr>
              <td><span class="badge-status badge-<?=h($stat['status'])?>"><?=h($label)?></span></td>
              <td class="text-end"><?=h($stat['count'])?></td>
              <td class="text-end"><?=h($formatDA($stat['total']))?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="col-md-6">
        <canvas id="chartStatus" height="200"></canvas>
      </div>
    </div>
  </div>
</div>

<!-- TOP CLASSEMENTS -->
<div class="row mb-4">
  <!-- TOP CLIENTS -->
  <div class="col-md-6 mb-3">
    <div class="card h-100">
      <div class="card-header bg-primary text-white">
        <h6 class="mb-0"><i class="bi bi-trophy"></i> Top 10 Clients</h6>
      </div>
      <div class="card-body">
        <?php if (empty($top_clients)): ?>
          <p class="text-muted">Aucune donnée disponible</p>
        <?php else: ?>
        <table class="table table-sm table-hover">
          <thead>
            <tr>
              <th>Client</th>
              <th class="text-center">Interventions</th>
              <th class="text-end">Total (DA)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($top_clients as $idx => $client): ?>
            <tr>
              <td>
                <?php if ($idx < 3): ?>
                  <i class="bi bi-award-fill text-warning"></i>
                <?php endif; ?>
                <?=h($client['name'])?>
              </td>
              <td class="text-center"><span class="badge bg-info"><?=h($client['nb_interventions'])?></span></td>
              <td class="text-end"><strong><?=h($formatDA($client['total']))?></strong></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- TOP TECHNICIENS -->
  <div class="col-md-6 mb-3">
    <div class="card h-100">
      <div class="card-header bg-success text-white">
        <h6 class="mb-0"><i class="bi bi-people"></i> Top 10 Techniciens</h6>
      </div>
      <div class="card-body">
        <?php if (empty($top_technicians)): ?>
          <p class="text-muted">Aucune donnée disponible</p>
        <?php else: ?>
        <table class="table table-sm table-hover">
          <thead>
            <tr>
              <th>Technicien</th>
              <th class="text-center">Interventions</th>
              <th class="text-end">Gains (DA)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($top_technicians as $idx => $tech): ?>
            <tr>
              <td>
                <?php if ($idx < 3): ?>
                  <i class="bi bi-star-fill text-warning"></i>
                <?php endif; ?>
                <?=h($tech['name'])?>
              </td>
              <td class="text-center"><span class="badge bg-primary"><?=h($tech['nb_interventions'])?></span></td>
              <td class="text-end"><strong><?=h($formatDA($tech['total_earnings']))?></strong></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="row mb-4">
  <!-- TOP CATÉGORIES -->
  <div class="col-md-6 mb-3">
    <div class="card h-100">
      <div class="card-header bg-info text-white">
        <h6 class="mb-0"><i class="bi bi-tag"></i> Top 10 Catégories</h6>
      </div>
      <div class="card-body">
        <?php if (empty($top_categories)): ?>
          <p class="text-muted">Aucune donnée disponible</p>
        <?php else: ?>
        <table class="table table-sm table-hover">
          <thead>
            <tr>
              <th>Catégorie</th>
              <th class="text-center">Nombre</th>
              <th class="text-end">Total (DA)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($top_categories as $cat): ?>
            <tr>
              <td><?=h($cat['name'])?></td>
              <td class="text-center"><span class="badge bg-secondary"><?=h($cat['count'])?></span></td>
              <td class="text-end"><strong><?=h($formatDA($cat['total']))?></strong></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- TOP PIÈCES -->
  <div class="col-md-6 mb-3">
    <div class="card h-100">
      <div class="card-header bg-warning">
        <h6 class="mb-0"><i class="bi bi-gear"></i> Top 10 Pièces Vendues</h6>
      </div>
      <div class="card-body">
        <?php if (empty($top_parts)): ?>
          <p class="text-muted">Aucune donnée disponible</p>
        <?php else: ?>
        <table class="table table-sm table-hover">
          <thead>
            <tr>
              <th>Pièce</th>
              <th class="text-center">Quantité</th>
              <th class="text-end">Total (DA)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($top_parts as $part): ?>
            <tr>
              <td><?=h($part['name'])?></td>
              <td class="text-center"><span class="badge bg-info"><?=h($part['qty'])?></span></td>
              <td class="text-end"><strong><?=h($formatDA($part['total']))?></strong></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- ÉVOLUTION MENSUELLE -->
<div class="card mb-4">
  <div class="card-header bg-dark text-white">
    <h6 class="mb-0"><i class="bi bi-graph-up"></i> Évolution Mensuelle (12 derniers mois)</h6>
  </div>
  <div class="card-body">
    <canvas id="chartMonths" height="100"></canvas>
  </div>
</div>

<!-- DÉTAIL PIÈCES -->
<div class="card mb-4">
  <div class="card-header bg-secondary text-white">
    <h6 class="mb-0"><i class="bi bi-gear"></i> Analyse des Pièces</h6>
  </div>
  <div class="card-body">
    <div class="row">
      <div class="col-md-4 mb-3">
        <div class="card bg-light">
          <div class="card-body text-center">
            <i class="bi bi-tools text-primary" style="font-size: 2rem;"></i>
            <h6 class="mt-2">Pièces Interventions</h6>
            <p class="h5 text-primary"><?=h($formatDA($parts_intervention_sale_price))?></p>
            <small class="text-muted">Prix de vente</small>
            <hr>
            <p class="text-danger mb-0"><strong>-<?=h($formatDA($parts_intervention_purchase_cost))?></strong></p>
            <small class="text-muted">Coût d'achat</small>
            <hr>
            <p class="text-success mb-0"><strong>+<?=h($formatDA($parts_intervention_benefit))?></strong></p>
            <small class="text-muted">Bénéfice</small>
          </div>
        </div>
      </div>
      <div class="col-md-4 mb-3">
        <div class="card bg-light">
          <div class="card-body text-center">
            <i class="bi bi-cart-check text-success" style="font-size: 2rem;"></i>
            <h6 class="mt-2">Ventes Directes</h6>
            <p class="h5 text-primary"><?=h($formatDA($parts_direct_sale_price))?></p>
            <small class="text-muted">Prix de vente</small>
            <hr>
            <p class="text-danger mb-0"><strong>-<?=h($formatDA($parts_direct_purchase_cost))?></strong></p>
            <small class="text-muted">Coût d'achat</small>
            <hr>
            <p class="text-success mb-0"><strong>+<?=h($formatDA($parts_direct_benefit))?></strong></p>
            <small class="text-muted">Bénéfice</small>
          </div>
        </div>
      </div>
      <div class="col-md-4 mb-3">
        <div class="card bg-success text-white">
          <div class="card-body text-center">
            <i class="bi bi-trophy" style="font-size: 2rem;"></i>
            <h6 class="mt-2">Total Pièces</h6>
            <p class="h5"><?=h($formatDA($parts_total_sale_price))?></p>
            <small>Total vendu</small>
            <hr>
            <p class="text-light mb-0"><strong>-<?=h($formatDA($parts_total_purchase_cost))?></strong></p>
            <small>Coût d'achat total</small>
            <hr>
            <p class="mb-0"><strong>+<?=h($formatDA($parts_total_benefit))?></strong></p>
            <small>Bénéfice total</small>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function(){
  // 1. Évolution mensuelle - Revenue et Count
  const labels = <?= json_encode($labels) ?>;
  const revenues = <?= json_encode($revenues) ?>;
  const counts = <?= json_encode($counts_monthly) ?>;
  
  const ctxMonths = document.getElementById('chartMonths').getContext('2d');
  new Chart(ctxMonths, {
    type: 'line',
    data: {
      labels: labels,
      datasets: [
        {
          label: 'Revenus (DA)',
          data: revenues,
          borderColor: 'rgb(54, 162, 235)',
          backgroundColor: 'rgba(54, 162, 235, 0.2)',
          tension: 0.3,
          yAxisID: 'y',
        },
        {
          label: 'Nombre d\'interventions',
          data: counts,
          borderColor: 'rgb(255, 99, 132)',
          backgroundColor: 'rgba(255, 99, 132, 0.2)',
          tension: 0.3,
          yAxisID: 'y1',
        }
      ]
    },
    options: {
      responsive: true,
      interaction: {
        mode: 'index',
        intersect: false,
      },
      scales: {
        y: {
          type: 'linear',
          display: true,
          position: 'left',
          title: { display: true, text: 'Revenus (DA)' }
        },
        y1: {
          type: 'linear',
          display: true,
          position: 'right',
          title: { display: true, text: 'Nombre' },
          grid: { drawOnChartArea: false }
        }
      }
    }
  });

  // 2. Répartition des revenus
  const ctxRevenus = document.getElementById('chartRevenus').getContext('2d');
  new Chart(ctxRevenus, {
    type: 'doughnut',
    data: {
      labels: ['Interventions', 'Vérifications', 'Reprogrammations'],
      datasets: [{
        data: [<?=json_encode($interventions_revenue)?>, <?=json_encode($verifications_revenue)?>, <?=json_encode($reprogrammations_revenue)?>],
        backgroundColor: [
          'rgba(54, 162, 235, 0.8)',
          'rgba(255, 206, 86, 0.8)',
          'rgba(153, 102, 255, 0.8)'
        ]
      }]
    },
    options: {
      responsive: true,
      plugins: {
        legend: { position: 'bottom' }
      }
    }
  });

  // 3. Répartition des dépenses
  const ctxDepenses = document.getElementById('chartDepenses').getContext('2d');
  new Chart(ctxDepenses, {
    type: 'doughnut',
    data: {
      labels: ['Dépenses générales', 'Salaires', 'Frais véhicules', 'Coût pièces'],
      datasets: [{
        data: [
          <?=json_encode($expenses_general)?>,
          <?=json_encode($expenses_salaries)?>,
          <?=json_encode($expenses_vehicles_fees)?>,
          <?=json_encode($parts_total_cost)?>
        ],
        backgroundColor: [
          'rgba(255, 99, 132, 0.8)',
          'rgba(255, 159, 64, 0.8)',
          'rgba(153, 102, 255, 0.8)',
          'rgba(201, 203, 207, 0.8)'
        ]
      }]
    },
    options: {
      responsive: true,
      plugins: {
        legend: { position: 'bottom' }
      }
    }
  });

  // 4. Interventions par statut
  const statusData = <?= json_encode($interventions_by_status) ?>;
  const statusLabels = [];
  const statusCounts = [];
  const statusColors = {
    'pending': 'rgba(255, 193, 7, 0.8)',
    'in_progress': 'rgba(13, 110, 253, 0.8)',
    'completed': 'rgba(25, 135, 84, 0.8)',
    'cancelled': 'rgba(220, 53, 69, 0.8)'
  };
  const statusBgColors = [];
  
  const statusLabelMap = <?= json_encode(get_status_labels()) ?>;
  
  statusData.forEach(s => {
    statusLabels.push(statusLabelMap[s.status] || s.status);
    statusCounts.push(s.count);
    statusBgColors.push(statusColors[s.status] || 'rgba(108, 117, 125, 0.8)');
  });

  const ctxStatus = document.getElementById('chartStatus').getContext('2d');
  new Chart(ctxStatus, {
    type: 'pie',
    data: {
      labels: statusLabels,
      datasets: [{
        data: statusCounts,
        backgroundColor: statusBgColors
      }]
    },
    options: {
      responsive: true,
      plugins: {
        legend: { position: 'right' }
      }
    }
  });
})();
</script>
