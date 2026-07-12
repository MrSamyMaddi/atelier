<?php
// public/index.php
// Assure les chemins pointent vers le dossier includes à la racine (htdocs/atelier/includes)

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/date_filter.php';
require_login();

// Date range filter (optional) - use centralized helper
[$start_date, $end_date] = getDateRangeFromRequest();

// Comptages rapides
$counts = [];
$tables = ['clients','vehicles','interventions','parts','verifications_kilometrage','reprogrammations'];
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
    try {
      $stmt = $pdo->query("SELECT COUNT(*) AS c FROM $t");
      $counts[$t] = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
      $counts[$t] = 0;
    }
  }
}

// Totaux financiers (vehicles.total, vehicles.fees) — filtrer si période fournie
$total_sum = 0.0;
$fees_sum = 0.0;
$vehicles_date_col = findDateColumn($pdo, 'vehicles');
if (($start_date !== '' || $end_date !== '') && $vehicles_date_col) {
  $sd = $start_date !== '' ? $start_date : '1970-01-01';
  $ed = $end_date !== '' ? $end_date : date('Y-m-d');
  $qv = "SELECT IFNULL(SUM(total),0) AS total_sum, IFNULL(SUM(fees),0) AS fees_sum FROM vehicles WHERE DATE($vehicles_date_col) BETWEEN ? AND ?";
  $st = $pdo->prepare($qv);
  $st->execute([$sd, $ed]);
  $totals = $st->fetch();
  $total_sum = (float)($totals['total_sum'] ?? 0.0);
  $fees_sum = (float)($totals['fees_sum'] ?? 0.0);
} else {
  $stmt = $pdo->query('SELECT IFNULL(SUM(total),0) AS total_sum, IFNULL(SUM(fees),0) AS fees_sum FROM vehicles');
  $totals = $stmt->fetch();
  $total_sum = (float)($totals['total_sum'] ?? 0.0);
  $fees_sum = (float)($totals['fees_sum'] ?? 0.0);
}

// Somme des dépenses générales (filtrable par date si fournie)
$expenses_sum = 0.0;
$expenses_date_col = findDateColumn($pdo, 'expenses');
if ($start_date !== '' || $end_date !== '') {
  $sd = $start_date !== '' ? $start_date : '1970-01-01';
  $ed = $end_date !== '' ? $end_date : date('Y-m-d');
  if ($expenses_date_col) {
    $q = "SELECT IFNULL(SUM(amount),0) AS expenses_sum FROM expenses WHERE DATE($expenses_date_col) BETWEEN ? AND ?";
    $est = $pdo->prepare($q);
    $est->execute([$sd, $ed]);
    $expenses_sum = (float)$est->fetchColumn();
  } else {
    $stmt2 = $pdo->query('SELECT IFNULL(SUM(amount),0) AS expenses_sum FROM expenses');
    $expRow = $stmt2->fetch();
    $expenses_sum = (float)($expRow['expenses_sum'] ?? 0.0);
  }
} else {
  $stmt2 = $pdo->query('SELECT IFNULL(SUM(amount),0) AS expenses_sum FROM expenses');
  $expRow = $stmt2->fetch();
  $expenses_sum = (float)($expRow['expenses_sum'] ?? 0.0);
}
// ======= Total pièces vendues et bénéfices =======
// UNIQUEMENT POUR LES INTERVENTIONS TERMINÉES (status = 'completed')
$parts_sold_total = 0.0;
$parts_benefit_total = 0.0;
$parts_benefit_interventions = 0.0;
$parts_cost_interventions = 0.0; // Coût d'achat des pièces vendues dans interventions
try {
    // Vérifier si la colonne benefit existe
    $check_benefit = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '" . DB_NAME . "' AND TABLE_NAME = 'intervention_parts' AND COLUMN_NAME = 'benefit'");
    $has_benefit_col = $check_benefit->fetchColumn() > 0;
    
    // Vérifier si la colonne purchase_price existe
    $check_purchase = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '" . DB_NAME . "' AND TABLE_NAME = 'intervention_parts' AND COLUMN_NAME = 'purchase_price'");
    $has_purchase_col = $check_purchase->fetchColumn() > 0;
    
    if ($start_date !== '' || $end_date !== '') {
        $sd = $start_date !== '' ? $start_date : '1970-01-01';
        $ed = $end_date !== '' ? $end_date : date('Y-m-d');
        
        // Total des pièces vendues via les interventions TERMINÉES
        $stmt_parts = $pdo->prepare('SELECT IFNULL(SUM(ip.total),0) FROM intervention_parts ip JOIN interventions i ON ip.intervention_id = i.id WHERE i.status = "completed" AND DATE(i.start_date) BETWEEN ? AND ?');
        $stmt_parts->execute([$sd, $ed]);
        $parts_sold_total = (float)$stmt_parts->fetchColumn();
        
        // Coût d'achat des pièces vendues (INTERVENTIONS TERMINÉES - UNIQUEMENT PIÈCES ATELIER)
        // On ne compte que les pièces qui viennent du stock (part_id IS NOT NULL)
        $stmt_cost = $pdo->prepare('SELECT IFNULL(SUM(p.purchase_price * ip.quantity),0) FROM intervention_parts ip JOIN interventions i ON ip.intervention_id = i.id JOIN parts p ON ip.part_id = p.id WHERE i.status = "completed" AND ip.part_id IS NOT NULL AND DATE(i.start_date) BETWEEN ? AND ?');
        $stmt_cost->execute([$sd, $ed]);
        $parts_cost_interventions = (float)$stmt_cost->fetchColumn();
        
        // Bénéfices si la colonne existe (INTERVENTIONS TERMINÉES)
        if ($has_benefit_col) {
            $stmt_benefit = $pdo->prepare('SELECT IFNULL(SUM(ip.benefit),0) FROM intervention_parts ip JOIN interventions i ON ip.intervention_id = i.id WHERE i.status = "completed" AND DATE(i.start_date) BETWEEN ? AND ?');
            $stmt_benefit->execute([$sd, $ed]);
            $parts_benefit_interventions = (float)$stmt_benefit->fetchColumn();
        }
    } else {
        // Total sans filtre de date (INTERVENTIONS TERMINÉES)
        $stmt_parts = $pdo->query('SELECT IFNULL(SUM(ip.total),0) FROM intervention_parts ip JOIN interventions i ON ip.intervention_id = i.id WHERE i.status = "completed"');
        $parts_sold_total = (float)$stmt_parts->fetchColumn();
        
        // Coût d'achat (UNIQUEMENT PIÈCES ATELIER - part_id IS NOT NULL)
        $stmt_cost = $pdo->query('SELECT IFNULL(SUM(p.purchase_price * ip.quantity),0) FROM intervention_parts ip JOIN interventions i ON ip.intervention_id = i.id JOIN parts p ON ip.part_id = p.id WHERE i.status = "completed" AND ip.part_id IS NOT NULL');
        $parts_cost_interventions = (float)$stmt_cost->fetchColumn();
        
        if ($has_benefit_col) {
            $stmt_benefit = $pdo->query('SELECT IFNULL(SUM(ip.benefit),0) FROM intervention_parts ip JOIN interventions i ON ip.intervention_id = i.id WHERE i.status = "completed"');
            $parts_benefit_interventions = (float)$stmt_benefit->fetchColumn();
        }
    }
} catch (Exception $e) {
    // En cas d'erreur, laisser à 0
    $parts_sold_total = 0.0;
    $parts_benefit_interventions = 0.0;
    $parts_cost_interventions = 0.0;
}

// ======= Bénéfices sur pièces vendues directement (hors interventions) =======
$parts_sold_direct_total = 0.0;
$parts_sold_direct_benefit = 0.0;
$parts_cost_direct = 0.0; // Coût d'achat des pièces vendues directement
try {
    // Vérifier si la table parts_sold existe (pour les ventes directes de pièces)
    $check_table = $pdo->query("SHOW TABLES LIKE 'parts_sold'");
    if ($check_table->rowCount() > 0) {
        // Vérifier si la colonne benefit existe dans parts_sold
        $check_benefit_sold = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '" . DB_NAME . "' AND TABLE_NAME = 'parts_sold' AND COLUMN_NAME = 'benefit'");
        $has_benefit_sold = $check_benefit_sold->fetchColumn() > 0;
        
        $parts_sold_date_col = findDateColumn($pdo, 'parts_sold');
        
        if ($start_date !== '' || $end_date !== '') {
            $sd = $start_date !== '' ? $start_date : '1970-01-01';
            $ed = $end_date !== '' ? $end_date : date('Y-m-d');
            
            if ($parts_sold_date_col) {
                // Total des ventes directes
                $stmt_direct = $pdo->prepare("SELECT IFNULL(SUM(total_price),0) FROM parts_sold WHERE DATE($parts_sold_date_col) BETWEEN ? AND ?");
                $stmt_direct->execute([$sd, $ed]);
                $parts_sold_direct_total = (float)$stmt_direct->fetchColumn();
                
                // Coût d'achat des ventes directes
                $stmt_cost_direct = $pdo->prepare("SELECT IFNULL(SUM(COALESCE(unit_purchase_price, 0) * quantity),0) FROM parts_sold WHERE DATE($parts_sold_date_col) BETWEEN ? AND ?");
                $stmt_cost_direct->execute([$sd, $ed]);
                $parts_cost_direct = (float)$stmt_cost_direct->fetchColumn();
                
                // Bénéfices sur ventes directes
                if ($has_benefit_sold) {
                    $stmt_direct_benefit = $pdo->prepare("SELECT IFNULL(SUM(benefit),0) FROM parts_sold WHERE DATE($parts_sold_date_col) BETWEEN ? AND ?");
                    $stmt_direct_benefit->execute([$sd, $ed]);
                    $parts_sold_direct_benefit = (float)$stmt_direct_benefit->fetchColumn();
                } else {
                    // Calculer le bénéfice à partir des prix d'achat et de vente
                    $stmt_direct_benefit = $pdo->prepare("SELECT IFNULL(SUM((unit_sale_price - COALESCE(unit_purchase_price, 0)) * quantity),0) FROM parts_sold WHERE DATE($parts_sold_date_col) BETWEEN ? AND ?");
                    $stmt_direct_benefit->execute([$sd, $ed]);
                    $parts_sold_direct_benefit = (float)$stmt_direct_benefit->fetchColumn();
                }
            }
        } else {
            // Sans filtre de date
            $stmt_direct = $pdo->query("SELECT IFNULL(SUM(total_price),0) FROM parts_sold");
            $parts_sold_direct_total = (float)$stmt_direct->fetchColumn();
            
            // Coût d'achat
            $stmt_cost_direct = $pdo->query("SELECT IFNULL(SUM(COALESCE(unit_purchase_price, 0) * quantity),0) FROM parts_sold");
            $parts_cost_direct = (float)$stmt_cost_direct->fetchColumn();
            
            if ($has_benefit_sold) {
                $stmt_direct_benefit = $pdo->query("SELECT IFNULL(SUM(benefit),0) FROM parts_sold");
                $parts_sold_direct_benefit = (float)$stmt_direct_benefit->fetchColumn();
            } else {
                $stmt_direct_benefit = $pdo->query("SELECT IFNULL(SUM((unit_sale_price - COALESCE(unit_purchase_price, 0)) * quantity),0) FROM parts_sold");
                $parts_sold_direct_benefit = (float)$stmt_direct_benefit->fetchColumn();
            }
        }
    }
} catch (Exception $e) {
    // Table n'existe pas ou erreur
    $parts_sold_direct_total = 0.0;
    $parts_sold_direct_benefit = 0.0;
    $parts_cost_direct = 0.0;
}

// Total combiné des bénéfices sur pièces (interventions + ventes directes)
$parts_benefit_total = $parts_benefit_interventions + $parts_sold_direct_benefit;

// ======= Bénéfice sur services (100% bénéfice) =======
$services_benefit_total = 0.0;
try {
    if ($start_date !== '' || $end_date !== '') {
        $sd = $start_date !== '' ? $start_date : '1970-01-01';
        $ed = $end_date !== '' ? $end_date : date('Y-m-d');
        $stmt_services = $pdo->prepare('SELECT IFNULL(SUM(s.total),0) FROM intervention_services s JOIN interventions i ON s.intervention_id = i.id WHERE i.status = "completed" AND DATE(i.start_date) BETWEEN ? AND ?');
        $stmt_services->execute([$sd, $ed]);
        $services_benefit_total = (float)$stmt_services->fetchColumn();
    } else {
        $stmt_services = $pdo->query('SELECT IFNULL(SUM(s.total),0) FROM intervention_services s JOIN interventions i ON s.intervention_id = i.id WHERE i.status = "completed"');
        $services_benefit_total = (float)$stmt_services->fetchColumn();
    }
} catch (Exception $e) {
    $services_benefit_total = 0.0;
}

// ======= Bénéfice sur vérifications kilométriques (100% bénéfice) =======
$verifications_benefit_total = 0.0;
try {
    if ($start_date !== '' || $end_date !== '') {
        $sd = $start_date !== '' ? $start_date : '1970-01-01';
        $ed = $end_date !== '' ? $end_date : date('Y-m-d');
        $stmt_verif = $pdo->prepare('SELECT IFNULL(SUM(total),0) FROM interventions WHERE status = "completed" AND verification_id IS NOT NULL AND DATE(start_date) BETWEEN ? AND ?');
        $stmt_verif->execute([$sd, $ed]);
        $verifications_benefit_total = (float)$stmt_verif->fetchColumn();
    } else {
        $stmt_verif = $pdo->query('SELECT IFNULL(SUM(total),0) FROM interventions WHERE status = "completed" AND verification_id IS NOT NULL');
        $verifications_benefit_total = (float)$stmt_verif->fetchColumn();
    }
} catch (Exception $e) {
    $verifications_benefit_total = 0.0;
}

// Bénéfice total des interventions = bénéfice pièces + bénéfice services + bénéfice vérifications
$interventions_benefit_total = $parts_benefit_total + $services_benefit_total + $verifications_benefit_total;

// Total des pièces vendues (prix de vente total)
$parts_sold_combined_total = $parts_sold_total + $parts_sold_direct_total;
// Calcul final : bénéfice = total reçu - frais véhicules - dépenses générales
$profit_sum = $total_sum - $fees_sum - $expenses_sum;

// ======= Masse salariale (employee_salaries) =======
$salaries_sum = 0.0;
try {
    // Check if table exists
    $check_table = $pdo->query("SHOW TABLES LIKE 'employee_salaries'");
    if ($check_table->rowCount() > 0) {
        if ($start_date !== '' || $end_date !== '') {
            $sd = $start_date !== '' ? $start_date : '1970-01-01';
            $ed = $end_date !== '' ? $end_date : date('Y-m-d');
            $stmt_sal = $pdo->prepare('SELECT IFNULL(SUM(amount),0) FROM employee_salaries WHERE DATE(payment_date) BETWEEN ? AND ?');
            $stmt_sal->execute([$sd, $ed]);
            $salaries_sum = (float)$stmt_sal->fetchColumn();
        } else {
            $stmt_sal = $pdo->query('SELECT IFNULL(SUM(amount),0) FROM employee_salaries');
            $salaries_sum = (float)$stmt_sal->fetchColumn();
        }
    }
} catch (Exception $e) {
    // Table doesn't exist yet, create it
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS employee_salaries (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            employee_id INT UNSIGNED NULL,
            employee_name VARCHAR(191) NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            payment_date DATE NOT NULL,
            note TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX(employee_id),
            INDEX(payment_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Exception $create_err) {
        // Ignore creation errors
    }
}

// ======= Totaux pièces (stock & valeur) =======
function findAnyColumnLocal(PDO $pdo, string $table, array $candidates): ?string {
  foreach ($candidates as $col) {
    $st = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $st->execute([DB_NAME, $table, $col]);
    if ($st->fetchColumn() > 0) return $col;
  }
  return null;
}

$parts_stock_qty = null;
$parts_value_purchase = null;
$parts_value_sale = null;
$parts_date_col = findDateColumn($pdo, 'parts');
$col_stock = findAnyColumnLocal($pdo, 'parts', ['stock','quantity','qty']);
$col_purchase = findAnyColumnLocal($pdo, 'parts', ['purchase_price','prix_achat','cost_price']);
$col_sale = findAnyColumnLocal($pdo, 'parts', ['sale_price','prix_de_vente','price']);

if ($col_stock) {
  if (($start_date !== '' || $end_date !== '') && $parts_date_col) {
    $sd = $start_date !== '' ? $start_date : '1970-01-01';
    $ed = $end_date !== '' ? $end_date : date('Y-m-d');
    $q = "SELECT IFNULL(SUM($col_stock),0) FROM parts WHERE DATE($parts_date_col) BETWEEN ? AND ?";
    $st = $pdo->prepare($q);
    $st->execute([$sd, $ed]);
    $parts_stock_qty = (int)$st->fetchColumn();
  } else {
    $st = $pdo->query("SELECT IFNULL(SUM($col_stock),0) FROM parts");
    $parts_stock_qty = (int)$st->fetchColumn();
  }
}

if ($col_stock && $col_purchase) {
  if (($start_date !== '' || $end_date !== '') && $parts_date_col) {
    $sd = $start_date !== '' ? $start_date : '1970-01-01';
    $ed = $end_date !== '' ? $end_date : date('Y-m-d');
    $q = "SELECT IFNULL(SUM(COALESCE($col_stock,0)*COALESCE($col_purchase,0)),0) FROM parts WHERE DATE($parts_date_col) BETWEEN ? AND ?";
    $st = $pdo->prepare($q);
    $st->execute([$sd, $ed]);
    $parts_value_purchase = (float)$st->fetchColumn();
  } else {
    $st = $pdo->query("SELECT IFNULL(SUM(COALESCE($col_stock,0)*COALESCE($col_purchase,0)),0) FROM parts");
    $parts_value_purchase = (float)$st->fetchColumn();
  }
}

if ($col_stock && $col_sale) {
  if (($start_date !== '' || $end_date !== '') && $parts_date_col) {
    $sd = $start_date !== '' ? $start_date : '1970-01-01';
    $ed = $end_date !== '' ? $end_date : date('Y-m-d');
    $q = "SELECT IFNULL(SUM(COALESCE($col_stock,0)*COALESCE($col_sale,0)),0) FROM parts WHERE DATE($parts_date_col) BETWEEN ? AND ?";
    $st = $pdo->prepare($q);
    $st->execute([$sd, $ed]);
    $parts_value_sale = (float)$st->fetchColumn();
  } else {
    $st = $pdo->query("SELECT IFNULL(SUM(COALESCE($col_stock,0)*COALESCE($col_sale,0)),0) FROM parts");
    $parts_value_sale = (float)$st->fetchColumn();
  }
}

// ======= Totaux interventions (nouveau widget) =======
// Total reçu via interventions (colonne interventions.total), aujourd'hui et ce mois
// UNIQUEMENT LES INTERVENTIONS TERMINÉES (status = 'completed')
try {
    $stmtI = $pdo->query("SELECT IFNULL(SUM(total),0) AS interventions_total_all FROM interventions WHERE status = 'completed'");
    $interventions_total_all = (float)$stmtI->fetchColumn();

    $stmtI = $pdo->prepare("SELECT IFNULL(SUM(total),0) FROM interventions WHERE status = 'completed' AND DATE(start_date) = CURDATE()");
    $stmtI->execute();
    $interventions_total_today = (float)$stmtI->fetchColumn();

    $stmtI = $pdo->prepare("SELECT IFNULL(SUM(total),0) FROM interventions WHERE status = 'completed' AND YEAR(start_date) = YEAR(CURDATE()) AND MONTH(start_date) = MONTH(CURDATE())");
    $stmtI->execute();
    $interventions_total_month = (float)$stmtI->fetchColumn();
    // total pour la période demandée (si fournie)
    if ($start_date !== '' || $end_date !== '') {
      $sd = $start_date !== '' ? $start_date : '1970-01-01';
      $ed = $end_date !== '' ? $end_date : date('Y-m-d');
      $rstmt = $pdo->prepare("SELECT IFNULL(SUM(total),0) FROM interventions WHERE status = 'completed' AND DATE(start_date) BETWEEN ? AND ?");
      $rstmt->execute([$sd, $ed]);
      $interventions_total_range = (float)$rstmt->fetchColumn();
    } else {
      $interventions_total_range = null;
    }
    // Note: Les vérifications kilométrage sont déjà incluses dans les totaux des interventions
    // car elles créent automatiquement une intervention avec statut 'completed'
    
    // ======= Reprogrammations (amount_paid) =======
    try {
      $rpstmt = $pdo->query('SELECT IFNULL(SUM(amount_paid),0) FROM reprogrammations');
      $reprog_total_all = (float)$rpstmt->fetchColumn();

      $rpstmt = $pdo->prepare('SELECT IFNULL(SUM(amount_paid),0) FROM reprogrammations WHERE DATE(created_at) = CURDATE()');
      $rpstmt->execute();
      $reprog_total_today = (float)$rpstmt->fetchColumn();

      $rpstmt = $pdo->prepare('SELECT IFNULL(SUM(amount_paid),0) FROM reprogrammations WHERE YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())');
      $rpstmt->execute();
      $reprog_total_month = (float)$rpstmt->fetchColumn();

      if ($start_date !== '' || $end_date !== '') {
        $rrp = $pdo->prepare('SELECT IFNULL(SUM(amount_paid),0) FROM reprogrammations WHERE DATE(created_at) BETWEEN ? AND ?');
        $rrp->execute([$sd, $ed]);
        $reprog_total_range = (float)$rrp->fetchColumn();
      } else {
        $reprog_total_range = null;
      }

      // Les totaux des reprogrammations seront affichés dans un widget séparé
    } catch (Exception $e) {
      // si table manquante ou autre erreur, ignorer l'ajout
      $reprog_total_all = $reprog_total_today = $reprog_total_month = 0.0;
      $reprog_total_range = null;
    }
} catch (Exception $e) {
    $interventions_total_all = $interventions_total_today = $interventions_total_month = 0.0;
}

// Format FR
$formatDA = function($n) {
    return number_format((float)$n, 2, ',', ' ') . ' DA';
};

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="bi bi-speedometer2"></i> Tableau de bord</h1>
    <div>
      <a href="<?=h(BASE_URL . 'statistiques.php')?>" class="btn btn-sm btn-outline-primary">
        <i class="bi bi-graph-up"></i> Statistiques
  <script>
  document.getElementById('quick-quote-btn').addEventListener('click', function(){
    document.getElementById('quick-quote-form').style.display = '';
    this.scrollIntoView({behavior:'smooth', block:'center'});
  });
  document.getElementById('quick-quote-cancel').addEventListener('click', function(){
    document.getElementById('quick-quote-form').style.display = 'none';
  });
  </script>

      </a>
    </div>
  </div>

  <?php renderDateFilterForm($start_date, $end_date); ?>

  <!-- Accès rapides en haut -->
  <div class="card mb-4 bg-light">
    <div class="card-body">
      <h6 class="card-subtitle mb-3"><i class="bi bi-lightning-charge"></i> Actions rapides</h6>
      <div class="row g-2">
        <div class="col-md-3">
          <a href="<?=h(BASE_URL . 'interventions/create.php')?>" class="btn btn-primary w-100">
            <i class="bi bi-plus-circle"></i> Nouvelle intervention
          </a>
        </div>
        <div class="col-md-3">
          <a href="<?=h(BASE_URL . 'clients/create.php')?>" class="btn btn-outline-primary w-100">
            <i class="bi bi-person-plus"></i> Nouveau client
          </a>
        </div>
        <div class="col-md-3">
          <a href="<?=h(BASE_URL . 'vehicles/create.php')?>" class="btn btn-outline-success w-100">
            <i class="bi bi-car-front"></i> Nouveau véhicule
          </a>
        </div>
        <div class="col-md-3">
          <a href="<?=h(BASE_URL . 'expenses/create.php')?>" class="btn btn-outline-danger w-100">
            <i class="bi bi-receipt"></i> Nouvelle dépense
          </a>
        </div>
        <div class="col-md-3">
          <button id="quick-quote-btn" class="btn btn-outline-secondary w-100" type="button">
            <i class="bi bi-file-earmark-text"></i> Devis rapide
          </button>
        </div>
      </div>
    </div>
  </div>

  <div id="quick-quote-form" class="card mb-4" style="display:none;">
    <div class="card-header bg-secondary text-white">Devis rapide</div>
    <div class="card-body">
      <form method="post" action="<?=h(BASE_URL . 'invoice_generator/generate.php')?>" target="_blank">
        <div class="row g-2">
          <div class="col-md-4">
            <label class="form-label">Client</label>
            <input name="client_name" class="form-control" placeholder="Nom du client">
          </div>
          <div class="col-md-2">
            <label class="form-label">Marque</label>
            <input name="vehicle_make" class="form-control" placeholder="Marque">
          </div>
          <div class="col-md-2">
            <label class="form-label">Modèle</label>
            <input name="vehicle_model" class="form-control" placeholder="Modèle">
          </div>
          <div class="col-md-2">
            <label class="form-label">Matricule</label>
            <input name="vehicle_plate" class="form-control" placeholder="Immatriculation">
          </div>
          <div class="col-md-2">
            <label class="form-label">Paiement</label>
            <select name="payment_method" class="form-select">
              <option value="">--</option>
              <option value="cash">Espèces</option>
              <option value="check">Chèque</option>
            </select>
          </div>
        </div>
        <hr>
        <div class="row g-2">
          <div class="col-md-8">
            <label class="form-label">Désignation</label>
            <input name="lines[0][desc]" class="form-control" placeholder="Désignation (ex: Révision)">
          </div>
          <div class="col-md-2">
            <label class="form-label">Qté</label>
            <input name="lines[0][qty]" class="form-control" value="1">
          </div>
          <div class="col-md-2">
            <label class="form-label">PU (DA)</label>
            <input name="lines[0][unit]" class="form-control" value="0.00">
          </div>
        </div>
        <div class="mt-3 d-flex gap-2">
          <button class="btn btn-primary" type="submit">Ouvrir devis</button>
          <button id="quick-quote-cancel" type="button" class="btn btn-outline-secondary">Annuler</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Vue d'ensemble financière -->
  <div class="row mb-4">
    <div class="col-12">
      <div class="card shadow-lg border-0">
        <div class="card-header text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 1.5rem;">
          <span style="font-size: 1.3rem;"><i class="bi bi-cash-stack"></i> <strong>Résumé Financier Global</strong></span>
          <button class="btn btn-sm btn-light" onclick="showGlobalSummaryDetails()" style="box-shadow: 0 2px 4px rgba(0,0,0,0.2);">
            <i class="bi bi-calculator"></i> Voir calcul détaillé
          </button>
        </div>
        <div class="card-body" style="padding: 2rem;">
          <!-- Bénéfice NET mis en avant -->
          <div class="row mb-4">
            <div class="col-12">
              <?php 
                // Total revenus = bénéfice des interventions + reprogrammations
                // Le bénéfice des interventions = bénéfice pièces + services (qui sont 100% bénéfice)
                $reprog_display = $reprog_total_range !== null ? $reprog_total_range : (isset($reprog_total_all) ? $reprog_total_all : 0.0);
                $total_revenus = $interventions_benefit_total + $reprog_display;
                // Total dépenses = dépenses diverses + salaires + coût d'achat des pièces atelier vendues
                $parts_cost_combined = $parts_cost_interventions + $parts_cost_direct;
                $total_depenses = $expenses_sum + $salaries_sum + $parts_cost_combined;
                $benefice_global = $total_revenus - $total_depenses;
                $bg_gradient = $benefice_global < 0 ? 'background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);' : 'background: linear-gradient(135deg, #51cf66 0%, #37b24d 100%);';
                $bg_color = $benefice_global < 0 ? 'background-color: #ff6b6b;' : 'background-color: #51cf66;';
              ?>
              <div class="text-center p-4 rounded-3" style="<?=$bg_gradient?> <?=$bg_color?> box-shadow: 0 8px 16px rgba(0,0,0,0.15);">
                <div class="d-flex justify-content-center align-items-center mb-2">
                  <i class="bi bi-trophy-fill" style="font-size: 2.5rem; margin-right: 15px; color: #ffffff;"></i>
                  <div class="text-start">
                    <small class="d-block" style="font-size: 0.85rem; opacity: 0.9; font-weight: 500; letter-spacing: 1px; color: #ffffff;">BÉNÉFICE NET</small>
                    <h1 class="mb-0" style="font-size: 3rem; font-weight: 700; text-shadow: 0 2px 4px rgba(0,0,0,0.2); color: #ffffff;">
                      <?=h($formatDA($benefice_global))?>
                    </h1>
                  </div>
                </div>
                <small class="d-block" style="font-size: 0.9rem; opacity: 0.85; color: #ffffff;">
                  <i class="bi bi-info-circle"></i> Total = Revenus - Dépenses 
                </small>
              </div>
            </div>
          </div>

          <!-- Détails financiers en dessous -->
          <div class="row text-center g-3">
            <div class="col-md-4">
              <div class="p-3 rounded-3 h-100" style="background-color: #e7f5ff; border-left: 4px solid #339af0;">
                <div class="d-flex align-items-center justify-content-center mb-2">
                  <i class="bi bi-arrow-up-circle-fill text-success" style="font-size: 1.5rem; margin-right: 8px;"></i>
                  <small class="text-muted d-block" style="font-weight: 600;">TOTAL REVENUS<?php if ($interventions_total_range !== null || $reprog_total_range !== null) echo ' (Période)'; ?></small>
                </div>
                <h3 class="text-success mb-2" style="font-weight: 700;"><?=h($formatDA($total_revenus))?></h3>
                <small class="text-muted" style="font-size: 0.85rem;">
                  <i class="bi bi-wrench"></i> Interventions + <i class="bi bi-cpu"></i> Reprogrammations
                </small>
              </div>
            </div>
            <div class="col-md-4">
              <div class="p-3 rounded-3 h-100" style="background-color: #ffe3e3; border-left: 4px solid #fa5252;">
                <div class="d-flex align-items-center justify-content-center mb-2">
                  <i class="bi bi-arrow-down-circle-fill text-danger" style="font-size: 1.5rem; margin-right: 8px;"></i>
                  <small class="text-muted d-block" style="font-weight: 600;">TOTAL DÉPENSES<?php if ($start_date !== '' || $end_date !== '') echo ' (Période)'; ?></small>
                </div>
                <h3 class="text-danger mb-2" style="font-weight: 700;"><?=h($formatDA($total_depenses))?></h3>
                <small class="text-muted" style="font-size: 0.85rem;">
                  <i class="bi bi-receipt"></i> Dépenses + <i class="bi bi-people"></i> Salaires 
                </small>
              </div>
            </div>
            <div class="col-md-4">
              <div class="p-3 rounded-3 h-100" style="background-color: #f3f0ff; border-left: 4px solid #7950f2;">
                <div class="d-flex align-items-center justify-content-center mb-2">
                  <i class="bi bi-percent text-primary" style="font-size: 1.5rem; margin-right: 8px;"></i>
                  <small class="text-muted d-block" style="font-weight: 600;">MARGE NETTE</small>
                </div>
                <?php 
                  $marge_pct = $total_revenus > 0 ? ($benefice_global / $total_revenus) * 100 : 0; 
                  $marge_class = $marge_pct < 0 ? 'text-danger' : ($marge_pct > 20 ? 'text-success' : 'text-warning'); 
                ?>
                <h3 class="<?=$marge_class?> mb-2" style="font-weight: 700;"><?=h(number_format($marge_pct, 1, ',', ' '))?>%</h3>
                <small class="text-muted" style="font-size: 0.85rem;">
                  <i class="bi bi-graph-up"></i> Rentabilité globale
                </small>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Cartes de comptage -->
  <div class="row mb-3">
    <div class="col-md-3">
      <a href="<?=h(BASE_URL . 'clients/list.php')?>" class="text-decoration-none">
        <div class="card text-bg-primary mb-3 h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <h6 class="card-title mb-1">Clients</h6>
                <p class="card-text display-6 mb-0"><?=intval($counts['clients'])?></p>
              </div>
              <i class="bi bi-people display-4 opacity-50"></i>
            </div>
          </div>
        </div>
      </a>
    </div>
    <div class="col-md-3">
      <a href="<?=h(BASE_URL . 'vehicles/list.php')?>" class="text-decoration-none">
        <div class="card text-bg-success mb-3 h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <h6 class="card-title mb-1">Véhicules</h6>
                <p class="card-text display-6 mb-0"><?=intval($counts['vehicles'])?></p>
              </div>
              <i class="bi bi-car-front-fill display-4 opacity-50"></i>
            </div>
          </div>
        </div>
      </a>
    </div>
    <div class="col-md-3">
      <a href="<?=h(BASE_URL . 'interventions/list.php')?>" class="text-decoration-none">
        <div class="card text-bg-warning mb-3 h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <h6 class="card-title mb-1">Interventions</h6>
                <p class="card-text display-6 mb-0"><?=intval($counts['interventions'])?></p>
              </div>
              <i class="bi bi-wrench display-4 opacity-50"></i>
            </div>
          </div>
        </div>
      </a>
    </div>
    <div class="col-md-3">
      <a href="<?=h(BASE_URL . 'parts/list.php')?>" class="text-decoration-none">
        <div class="card text-bg-secondary mb-3 h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <h6 class="card-title mb-1">Pièces</h6>
                <p class="card-text display-6 mb-0"><?=intval($counts['parts'])?></p>
                <div class="small mt-1">
                  <?php if ($parts_stock_qty !== null): ?>
                    <i class="bi bi-box"></i> Stock: <?=h(number_format($parts_stock_qty,0,',',' '))?>
                  <?php endif; ?>
                </div>
              </div>
              <i class="bi bi-gear-fill display-4 opacity-50"></i>
            </div>
          </div>
        </div>
      </a>
    </div>
  </div>

  <!-- Cartes de comptage - Vérifications & Reprogrammations -->
  <div class="row mb-3">
    <div class="col-md-6">
      <a href="<?=h(BASE_URL . 'interventions/verification_kilometrage_list.php')?>" class="text-decoration-none">
        <div class="card text-bg-info mb-3 h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <h6 class="card-title mb-1">Vérifications Kilométrage</h6>
                <p class="card-text display-6 mb-0"><?=intval($counts['verifications_kilometrage'] ?? 0)?></p>
              </div>
              <i class="bi bi-speedometer2 display-4 opacity-50"></i>
            </div>
          </div>
        </div>
      </a>
    </div>
    <div class="col-md-6">
      <a href="<?=h(BASE_URL . 'reprogrammations/list.php')?>" class="text-decoration-none">
        <div class="card text-bg-dark mb-3 h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <h6 class="card-title mb-1">Reprogrammations</h6>
                <p class="card-text display-6 mb-0"><?=intval($counts['reprogrammations'] ?? 0)?></p>
              </div>
              <i class="bi bi-cpu display-4 opacity-50"></i>
            </div>
          </div>
        </div>
      </a>
    </div>
  </div>

  <div class="row mb-4">
    <!-- Widget interventions total -->
    <div class="col-md-6">
      <div class="card mb-3 border-warning">
        <div class="card-header bg-warning text-dark">
          <i class="bi bi-wrench"></i> <strong>Interventions</strong>
        </div>
        <div class="card-body">
          <div class="row">
            <div class="col-6">
              <small class="text-muted d-block">Total reçu<?php if ($interventions_total_range !== null) echo ' (Période)'; ?></small>
              <h4 class="text-success mb-2"><?=h($formatDA($interventions_total_range !== null ? $interventions_total_range : $interventions_total_all))?></h4>
            </div>
            <div class="col-6">
              <small class="text-muted d-block">Dépenses générales*</small>
              <h4 class="text-danger mb-2">-<?=h($formatDA($expenses_sum))?></h4>
            </div>
          </div>
          <hr class="my-2">
          <div class="d-flex justify-content-between align-items-center">
            <strong>Total NET</strong>
            <?php 
              $interv_total_display = $interventions_total_range !== null ? $interventions_total_range : $interventions_total_all;
              $net_interventions = $interv_total_display - $expenses_sum; 
            ?>
            <?php $net_class = $net_interventions < 0 ? 'text-danger' : 'text-success'; ?>
            <h3 class="mb-0 <?=$net_class?>"><?=h($formatDA($net_interventions))?></h3>
          </div>
          <div class="mt-3 small">
            <div class="d-flex justify-content-between">
              <span class="text-muted">Aujourd'hui:</span>
              <strong><?=h($formatDA($interventions_total_today))?></strong>
            </div>
            <div class="d-flex justify-content-between">
              <span class="text-muted">Ce mois:</span>
              <strong><?=h($formatDA($interventions_total_month))?></strong>
            </div>
            <?php if ($interventions_total_range !== null): ?>
              <div class="d-flex justify-content-between">
                <span class="text-muted">Période:</span>
                <strong><?=h($formatDA($interventions_total_range))?></strong>
              </div>
            <?php endif; ?>
          </div>
          <div class="form-text mt-2">* Dépenses générales (loyers, fournitures, etc.)</div>
        </div>
      </div>
    </div>

    <!-- Widget vérifications kilométrage -->
    <!-- Note: Les vérifications sont maintenant incluses dans les interventions terminées -->
    <div class="col-md-6">
      <div class="card mb-3 border-info">
        <div class="card-header bg-info text-white">
          <i class="bi bi-speedometer2"></i> <strong>Vérifications Kilométrage</strong>
        </div>
        <div class="card-body">
          <div class="alert alert-info mb-0">
            <i class="bi bi-info-circle"></i> Les vérifications kilométrage sont maintenant incluses dans les <strong>Interventions terminées</strong>.
          </div>
          <div class="mt-3">
            <a href="<?=h(BASE_URL . 'interventions/verification_kilometrage_list.php')?>" class="btn btn-sm btn-outline-info w-100">
              <i class="bi bi-list-ul"></i> Voir la liste complète
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Widget reprogrammations -->
    <div class="col-md-6">
      <div class="card mb-3 border-primary">
        <div class="card-header bg-primary text-white">
          <i class="bi bi-cpu"></i> <strong>Reprogrammations</strong>
        </div>
        <div class="card-body">
          <div class="text-center mb-3">
            <small class="text-muted d-block">Total reçu<?php if (isset($reprog_total_range) && $reprog_total_range !== null) echo ' (Période)'; ?></small>
            <h2 class="text-success mb-0"><?=h($formatDA((isset($reprog_total_range) && $reprog_total_range !== null) ? $reprog_total_range : (isset($reprog_total_all) ? $reprog_total_all : 0.0)))?></h2>
          </div>
          <hr class="my-3">
          <div class="mt-3 small">
            <div class="d-flex justify-content-between">
              <span class="text-muted">Aujourd'hui:</span>
              <strong><?=h($formatDA(isset($reprog_total_today) ? $reprog_total_today : 0.0))?></strong>
            </div>
            <div class="d-flex justify-content-between">
              <span class="text-muted">Ce mois:</span>
              <strong><?=h($formatDA(isset($reprog_total_month) ? $reprog_total_month : 0.0))?></strong>
            </div>
            <?php if (isset($reprog_total_range) && $reprog_total_range !== null): ?>
              <div class="d-flex justify-content-between">
                <span class="text-muted">Période:</span>
                <strong><?=h($formatDA($reprog_total_range))?></strong>
              </div>
            <?php endif; ?>
          </div>
          <div class="mt-3">
            <a href="<?=h(BASE_URL . 'reprogrammations/list.php')?>" class="btn btn-sm btn-outline-primary w-100">
              <i class="bi bi-list-ul"></i> Voir la liste complète
            </a>
          </div>
        </div>
      </div>
    </div>

  </div>

  <!-- Détails finances (véhicules, dépenses, etc.) -->
  <div class="row mb-4">
    <div class="col-md-12">
      <div class="card">
        <div class="card-header bg-secondary text-white">
          <i class="bi bi-info-circle"></i> Détails Financiers Complémentaires
        </div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-3">
              <div class="text-center p-3 border rounded">
                <small class="text-muted d-block">Pièces (Interventions)<?php if ($start_date !== '' || $end_date !== '') echo ' (Période)'; ?></small>
                <h5 class="text-primary mb-1"><?=h($formatDA($parts_sold_total))?></h5>
                <small class="text-muted"><i class="bi bi-gear"></i> CA interventions terminées</small>
                <button class="btn btn-sm btn-outline-primary mt-2 w-100" onclick="showPartsDetails()">
                  <i class="bi bi-list-ul"></i> Voir détails
                </button>
              </div>
            </div>

            <div class="col-md-3">
              <div class="text-center p-3 border rounded">
                <small class="text-muted d-block">Bénéfices pièces (Interventions)<?php if ($start_date !== '' || $end_date !== '') echo ' (Période)'; ?></small>
                <h5 class="text-success mb-1"><?=h($formatDA($parts_benefit_interventions))?></h5>
                <small class="text-muted"><i class="bi bi-cash-coin"></i> Marge sur interventions terminées</small>
                <button class="btn btn-sm btn-outline-success mt-2 w-100" onclick="showPartsDetails()">
                  <i class="bi bi-list-ul"></i> Voir détails
                </button>
              </div>
            </div>

            <div class="col-md-3">
              <div class="text-center p-3 border rounded">
                <small class="text-muted d-block">Pièces vendues directement<?php if ($start_date !== '' || $end_date !== '') echo ' (Période)'; ?></small>
                <h5 class="text-info mb-1"><?=h($formatDA($parts_sold_direct_total))?></h5>
                <small class="text-muted"><i class="bi bi-cart"></i> Ventes hors interventions</small>
                <button class="btn btn-sm btn-outline-info mt-2 w-100" onclick="showDirectSalesDetails()">
                  <i class="bi bi-list-ul"></i> Voir détails
                </button>
              </div>
            </div>

            <div class="col-md-3">
              <div class="text-center p-3 border rounded">
                <small class="text-muted d-block">Bénéfices ventes directes<?php if ($start_date !== '' || $end_date !== '') echo ' (Période)'; ?></small>
                <h5 class="text-success mb-1"><?=h($formatDA($parts_sold_direct_benefit))?></h5>
                <small class="text-muted"><i class="bi bi-cash-coin"></i> Marge sur ventes directes</small>
                <button class="btn btn-sm btn-outline-success mt-2 w-100" onclick="showDirectSalesDetails()">
                  <i class="bi bi-list-ul"></i> Voir détails
                </button>
              </div>
            </div>
          </div>
          
          <hr class="my-3">
          
          <div class="row">
            <div class="col-md-4">
              <div class="text-center p-3 border rounded bg-light">
                <small class="text-muted d-block"><strong>TOTAL BÉNÉFICES PIÈCES</strong><?php if ($start_date !== '' || $end_date !== '') echo ' (Période)'; ?></small>
                <h4 class="text-success mb-1"><?=h($formatDA($parts_benefit_total))?></h4>
                <small class="text-muted">Interventions + Ventes directes</small>
              </div>
            </div>

            <div class="col-md-4">
              <div class="text-center p-3 border rounded">
                <small class="text-muted d-block">Masse salariale<?php if ($start_date !== '' || $end_date !== '') echo ' (Période)'; ?></small>
                <h5 class="text-danger mb-0"><?=h($formatDA($salaries_sum))?></h5>
                <small class="text-muted">Paiements employés</small>
                <button class="btn btn-sm btn-outline-danger mt-2 w-100" onclick="showSalariesDetails()">
                  <i class="bi bi-list-ul"></i> Voir détails
                </button>
              </div>
            </div>

            <div class="col-md-4">
              <div class="text-center p-3 border rounded">
                <small class="text-muted d-block">Dépenses générales<?php if ($start_date !== '' || $end_date !== '') echo ' (Période)'; ?></small>
                <h5 class="text-warning mb-0"><?=h($formatDA($expenses_sum))?></h5>
                <small class="text-muted">Loyers, fournitures...</small>
                <button class="btn btn-sm btn-outline-warning mt-2 w-100" onclick="showExpensesDetails()">
                  <i class="bi bi-list-ul"></i> Voir détails
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header bg-primary text-white">
          <i class="bi bi-clock-history"></i> Interventions récentes
        </div>
        <div class="card-body">
          <?php
          $stmt = $pdo->query('SELECT i.id, i.start_date, i.status, i.description, COALESCE(cl.name, i.vehicle_client_name) AS client_name, v.plate
                               FROM interventions i
                               LEFT JOIN vehicles v ON i.vehicle_id = v.id
                               LEFT JOIN clients cl ON v.client_id = cl.id
                               ORDER BY i.start_date DESC, i.created_at DESC
                               LIMIT 6');
          $rows = $stmt->fetchAll();
          if (empty($rows)): ?>
            <div class="text-muted"><i class="bi bi-info-circle"></i> Aucune intervention récente.</div>
          <?php else: ?>
            <div class="list-group list-group-flush">
              <?php foreach ($rows as $r): ?>
                <a href="<?=h(BASE_URL . 'interventions/list.php?q=' . urlencode($r['description']))?>" 
                   class="list-group-item list-group-item-action py-2">
                  <div class="d-flex justify-content-between align-items-start">
                    <div>
                      <strong class="text-primary">#<?=intval($r['id'])?></strong>
                      <span class="text-muted">— <?=h($r['client_name'] ?: 'Client non renseigné')?></span>
                      <?php if ($r['plate']): ?>
                        <br><small class="text-muted"><i class="bi bi-car-front"></i> <?=h($r['plate'])?></small>
                      <?php endif; ?>
                    </div>
                    <div class="text-end">
                      <small class="text-muted"><?=h($r['start_date'])?></small>
                      <br><span class="badge bg-secondary"><?=h($r['status'])?></span>
                    </div>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
            <div class="card-footer text-center">
              <a href="<?=h(BASE_URL . 'interventions/list.php')?>" class="btn btn-sm btn-outline-primary">
                Voir toutes les interventions <i class="bi bi-arrow-right"></i>
              </a>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header bg-info text-white">
          <i class="bi bi-bookmark-star"></i> Raccourcis utiles
        </div>
        <div class="card-body">
          <div class="row g-2">
            <div class="col-6">
              <a href="<?=h(BASE_URL . 'interventions/list.php')?>" class="btn btn-outline-secondary w-100 text-start">
                <i class="bi bi-list-ul"></i> Liste interventions
              </a>
            </div>
            <div class="col-6">
              <a href="<?=h(BASE_URL . 'vehicles/list.php')?>" class="btn btn-outline-secondary w-100 text-start">
                <i class="bi bi-list-ul"></i> Liste véhicules
              </a>
            </div>
            <div class="col-6">
              <a href="<?=h(BASE_URL . 'clients/list.php')?>" class="btn btn-outline-secondary w-100 text-start">
                <i class="bi bi-list-ul"></i> Liste clients
              </a>
            </div>
            <div class="col-6">
              <a href="<?=h(BASE_URL . 'parts/list.php')?>" class="btn btn-outline-secondary w-100 text-start">
                <i class="bi bi-list-ul"></i> Liste pièces
              </a>
            </div>
            <div class="col-6">
              <a href="<?=h(BASE_URL . 'employees/list.php')?>" class="btn btn-outline-secondary w-100 text-start">
                <i class="bi bi-person-badge"></i> Employés
              </a>
            </div>
            <div class="col-6">
              <a href="<?=h(BASE_URL . 'expenses/list.php')?>" class="btn btn-outline-secondary w-100 text-start">
                <i class="bi bi-receipt"></i> Dépenses
              </a>
            </div>
            <div class="col-6">
              <a href="<?=h(BASE_URL . 'employees/summary.php')?>" class="btn btn-outline-secondary w-100 text-start">
                <i class="bi bi-calendar-check"></i> Résumé employés
              </a>
            </div>
            <div class="col-6">
              <a href="<?=h(BASE_URL . 'note.php')?>" class="btn btn-outline-secondary w-100 text-start">
                <i class="bi bi-journal-text"></i> Notes
              </a>
            </div>
            <div class="col-6">
              <a href="<?=h(BASE_URL . 'statistiques.php')?>" class="btn btn-outline-secondary w-100 text-start">
                <i class="bi bi-graph-up"></i> Statistiques
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- Modal pour les détails des pièces (Interventions) -->
<div class="modal fade" id="partsDetailsModal" tabindex="-1" aria-labelledby="partsDetailsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="partsDetailsModalLabel">
          <i class="bi bi-gear"></i> Détails des pièces vendues (Interventions)
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="partsDetailsContent">
          <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
              <span class="visually-hidden">Chargement...</span>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal pour les détails des ventes directes -->
<div class="modal fade" id="directSalesModal" tabindex="-1" aria-labelledby="directSalesModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header bg-info text-white">
        <h5 class="modal-title" id="directSalesModalLabel">
          <i class="bi bi-cart"></i> Détails des ventes directes
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="directSalesContent">
          <div class="text-center py-5">
            <div class="spinner-border text-info" role="status">
              <span class="visually-hidden">Chargement...</span>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal pour les détails des salaires -->
<div class="modal fade" id="salariesModal" tabindex="-1" aria-labelledby="salariesModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title" id="salariesModalLabel">
          <i class="bi bi-cash-stack"></i> Détails de la masse salariale
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="salariesContent">
          <div class="text-center py-5">
            <div class="spinner-border text-danger" role="status">
              <span class="visually-hidden">Chargement...</span>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal pour les détails des dépenses -->
<div class="modal fade" id="expensesModal" tabindex="-1" aria-labelledby="expensesModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header bg-warning text-dark">
        <h5 class="modal-title" id="expensesModalLabel">
          <i class="bi bi-receipt"></i> Détails des dépenses générales
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="expensesContent">
          <div class="text-center py-5">
            <div class="spinner-border text-warning" role="status">
              <span class="visually-hidden">Chargement...</span>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal pour le résumé global détaillé -->
<div class="modal fade" id="globalSummaryModal" tabindex="-1" aria-labelledby="globalSummaryModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title" id="globalSummaryModalLabel">
          <i class="bi bi-calculator"></i> Calcul détaillé du bénéfice net
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="globalSummaryContent">
          <!-- Le contenu sera injecté par JavaScript -->
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
      </div>
    </div>
  </div>
</div>

<script>
function showPartsDetails() {
  const modal = new bootstrap.Modal(document.getElementById('partsDetailsModal'));
  modal.show();
  
  const startDate = '<?= $start_date ?>';
  const endDate = '<?= $end_date ?>';
  
  // Charger les données via AJAX
  fetch('<?= BASE_URL ?>ajax_parts_details.php?start_date=' + encodeURIComponent(startDate) + '&end_date=' + encodeURIComponent(endDate))
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        displayPartsDetails(data.parts);
      } else {
        document.getElementById('partsDetailsContent').innerHTML = 
          '<div class="alert alert-danger">Erreur: ' + (data.message || 'Impossible de charger les données') + '</div>';
      }
    })
    .catch(error => {
      document.getElementById('partsDetailsContent').innerHTML = 
        '<div class="alert alert-danger">Erreur de connexion: ' + error.message + '</div>';
    });
}

function displayPartsDetails(parts) {
  if (parts.length === 0) {
    document.getElementById('partsDetailsContent').innerHTML = 
      '<div class="alert alert-info"><i class="bi bi-info-circle"></i> Aucune pièce vendue dans les interventions pour cette période.</div>';
    return;
  }
  
  let html = '<div class="table-responsive"><table class="table table-striped table-hover">';
  html += '<thead class="table-primary"><tr>';
  html += '<th>Intervention</th>';
  html += '<th>Date</th>';
  html += '<th>Client</th>';
  html += '<th>Véhicule</th>';
  html += '<th>Pièce</th>';
  html += '<th class="text-end">Qté</th>';
  html += '<th class="text-end">Prix unitaire</th>';
  html += '<th class="text-end">Total</th>';
  html += '<th class="text-end">Bénéfice</th>';
  html += '</tr></thead><tbody>';
  
  let totalCA = 0;
  let totalBenefit = 0;
  
  parts.forEach(part => {
    totalCA += parseFloat(part.total);
    totalBenefit += parseFloat(part.benefit || 0);
    
    html += '<tr>';
    html += '<td><a href="<?= BASE_URL ?>interventions/edit.php?id=' + part.intervention_id + '" target="_blank">#' + part.intervention_id + '</a></td>';
    html += '<td>' + part.intervention_date + '</td>';
    html += '<td>' + part.client_name + '</td>';
    html += '<td>' + part.vehicle_info + '</td>';
    html += '<td>' + part.part_name + '</td>';
    html += '<td class="text-end">' + part.quantity + '</td>';
    html += '<td class="text-end">' + formatCurrency(part.unit_price) + '</td>';
    html += '<td class="text-end"><strong>' + formatCurrency(part.total) + '</strong></td>';
    html += '<td class="text-end text-success"><strong>' + formatCurrency(part.benefit || 0) + '</strong></td>';
    html += '</tr>';
  });
  
  html += '</tbody><tfoot class="table-light"><tr>';
  html += '<th colspan="7" class="text-end">TOTAL:</th>';
  html += '<th class="text-end text-primary">' + formatCurrency(totalCA) + '</th>';
  html += '<th class="text-end text-success">' + formatCurrency(totalBenefit) + '</th>';
  html += '</tr></tfoot></table></div>';
  
  document.getElementById('partsDetailsContent').innerHTML = html;
}

function formatCurrency(value) {
  return new Intl.NumberFormat('fr-DZ', { 
    style: 'decimal', 
    minimumFractionDigits: 2,
    maximumFractionDigits: 2 
  }).format(value) + ' DA';
}

// Fonction pour afficher les détails des ventes directes
function showDirectSalesDetails() {
  const modal = new bootstrap.Modal(document.getElementById('directSalesModal'));
  modal.show();
  
  const startDate = '<?= $start_date ?>';
  const endDate = '<?= $end_date ?>';
  
  fetch('<?= BASE_URL ?>ajax_direct_sales_details.php?start_date=' + encodeURIComponent(startDate) + '&end_date=' + encodeURIComponent(endDate))
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        displayDirectSalesDetails(data.sales);
      } else {
        document.getElementById('directSalesContent').innerHTML = 
          '<div class="alert alert-danger">Erreur: ' + (data.message || 'Impossible de charger les données') + '</div>';
      }
    })
    .catch(error => {
      document.getElementById('directSalesContent').innerHTML = 
        '<div class="alert alert-danger">Erreur de connexion: ' + error.message + '</div>';
    });
}

function displayDirectSalesDetails(sales) {
  if (sales.length === 0) {
    document.getElementById('directSalesContent').innerHTML = 
      '<div class="alert alert-info"><i class="bi bi-info-circle"></i> Aucune vente directe pour cette période.</div>';
    return;
  }
  
  let html = '<div class="table-responsive"><table class="table table-striped table-hover">';
  html += '<thead class="table-info"><tr>';
  html += '<th>#</th>';
  html += '<th>Date</th>';
  html += '<th>Pièce</th>';
  html += '<th>Client</th>';
  html += '<th class="text-end">Qté</th>';
  html += '<th class="text-end">Prix unitaire</th>';
  html += '<th class="text-end">Total</th>';
  html += '<th class="text-end">Bénéfice</th>';
  html += '</tr></thead><tbody>';
  
  let totalCA = 0;
  let totalBenefit = 0;
  
  sales.forEach(sale => {
    totalCA += parseFloat(sale.total_price);
    totalBenefit += parseFloat(sale.benefit || 0);
    
    html += '<tr>';
    html += '<td>' + sale.id + '</td>';
    html += '<td>' + sale.sold_date + '</td>';
    html += '<td>' + sale.part_name + '</td>';
    html += '<td>' + (sale.client_name || '-') + '</td>';
    html += '<td class="text-end">' + sale.quantity + '</td>';
    html += '<td class="text-end">' + formatCurrency(sale.unit_sale_price) + '</td>';
    html += '<td class="text-end"><strong>' + formatCurrency(sale.total_price) + '</strong></td>';
    html += '<td class="text-end text-success"><strong>' + formatCurrency(sale.benefit || 0) + '</strong></td>';
    html += '</tr>';
  });
  
  html += '</tbody><tfoot class="table-light"><tr>';
  html += '<th colspan="6" class="text-end">TOTAL:</th>';
  html += '<th class="text-end text-info">' + formatCurrency(totalCA) + '</th>';
  html += '<th class="text-end text-success">' + formatCurrency(totalBenefit) + '</th>';
  html += '</tr></tfoot></table></div>';
  
  document.getElementById('directSalesContent').innerHTML = html;
}

// Fonction pour afficher les détails des salaires
function showSalariesDetails() {
  const modal = new bootstrap.Modal(document.getElementById('salariesModal'));
  modal.show();
  
  const startDate = '<?= $start_date ?>';
  const endDate = '<?= $end_date ?>';
  
  fetch('<?= BASE_URL ?>ajax_salaries_details.php?start_date=' + encodeURIComponent(startDate) + '&end_date=' + encodeURIComponent(endDate))
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        displaySalariesDetails(data.salaries);
      } else {
        document.getElementById('salariesContent').innerHTML = 
          '<div class="alert alert-danger">Erreur: ' + (data.message || 'Impossible de charger les données') + '</div>';
      }
    })
    .catch(error => {
      document.getElementById('salariesContent').innerHTML = 
        '<div class="alert alert-danger">Erreur de connexion: ' + error.message + '</div>';
    });
}

function displaySalariesDetails(salaries) {
  if (salaries.length === 0) {
    document.getElementById('salariesContent').innerHTML = 
      '<div class="alert alert-info"><i class="bi bi-info-circle"></i> Aucun paiement de salaire pour cette période.</div>';
    return;
  }
  
  let html = '<div class="table-responsive"><table class="table table-striped table-hover">';
  html += '<thead class="table-danger"><tr>';
  html += '<th>#</th>';
  html += '<th>Date</th>';
  html += '<th>Employé</th>';
  html += '<th class="text-end">Montant</th>';
  html += '<th>Note</th>';
  html += '</tr></thead><tbody>';
  
  let total = 0;
  
  salaries.forEach(salary => {
    total += parseFloat(salary.amount);
    
    html += '<tr>';
    html += '<td>' + salary.id + '</td>';
    html += '<td>' + salary.payment_date + '</td>';
    html += '<td>' + salary.employee_name + '</td>';
    html += '<td class="text-end"><strong>' + formatCurrency(salary.amount) + '</strong></td>';
    html += '<td>' + (salary.note || '-') + '</td>';
    html += '</tr>';
  });
  
  html += '</tbody><tfoot class="table-light"><tr>';
  html += '<th colspan="3" class="text-end">TOTAL:</th>';
  html += '<th class="text-end text-danger">' + formatCurrency(total) + '</th>';
  html += '<th></th>';
  html += '</tr></tfoot></table></div>';
  
  document.getElementById('salariesContent').innerHTML = html;
}

// Fonction pour afficher les détails des dépenses
function showExpensesDetails() {
  const modal = new bootstrap.Modal(document.getElementById('expensesModal'));
  modal.show();
  
  const startDate = '<?= $start_date ?>';
  const endDate = '<?= $end_date ?>';
  
  fetch('<?= BASE_URL ?>ajax_expenses_details.php?start_date=' + encodeURIComponent(startDate) + '&end_date=' + encodeURIComponent(endDate))
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        displayExpensesDetails(data.expenses);
      } else {
        document.getElementById('expensesContent').innerHTML = 
          '<div class="alert alert-danger">Erreur: ' + (data.message || 'Impossible de charger les données') + '</div>';
      }
    })
    .catch(error => {
      document.getElementById('expensesContent').innerHTML = 
        '<div class="alert alert-danger">Erreur de connexion: ' + error.message + '</div>';
    });
}

function displayExpensesDetails(expenses) {
  if (expenses.length === 0) {
    document.getElementById('expensesContent').innerHTML = 
      '<div class="alert alert-info"><i class="bi bi-info-circle"></i> Aucune dépense pour cette période.</div>';
    return;
  }
  
  let html = '<div class="table-responsive"><table class="table table-striped table-hover">';
  html += '<thead class="table-warning"><tr>';
  html += '<th>#</th>';
  html += '<th>Date</th>';
  html += '<th>Catégorie</th>';
  html += '<th>Description</th>';
  html += '<th class="text-end">Montant</th>';
  html += '</tr></thead><tbody>';
  
  let total = 0;
  
  expenses.forEach(expense => {
    total += parseFloat(expense.amount);
    
    html += '<tr>';
    html += '<td>' + expense.id + '</td>';
    html += '<td>' + expense.expense_date + '</td>';
    html += '<td>' + (expense.category_name || '-') + '</td>';
    html += '<td>' + expense.description + '</td>';
    html += '<td class="text-end"><strong>' + formatCurrency(expense.amount) + '</strong></td>';
    html += '</tr>';
  });
  
  html += '</tbody><tfoot class="table-light"><tr>';
  html += '<th colspan="4" class="text-end">TOTAL:</th>';
  html += '<th class="text-end text-warning">' + formatCurrency(total) + '</th>';
  html += '</tr></tfoot></table></div>';
  
  document.getElementById('expensesContent').innerHTML = html;
}

// Fonction pour afficher le calcul détaillé du bénéfice net global
function showGlobalSummaryDetails() {
  const modal = new bootstrap.Modal(document.getElementById('globalSummaryModal'));
  modal.show();
  
  // Les données sont déjà calculées dans PHP, on les injecte directement
  const data = {
    interventions_total: <?= $interventions_total_range !== null ? $interventions_total_range : $interventions_total_all ?>,
    reprogrammations_total: <?= isset($reprog_total_range) && $reprog_total_range !== null ? $reprog_total_range : (isset($reprog_total_all) ? $reprog_total_all : 0) ?>,
    total_revenus: <?= $interventions_benefit_total + (isset($reprog_total_range) && $reprog_total_range !== null ? $reprog_total_range : (isset($reprog_total_all) ? $reprog_total_all : 0)) ?>,
    expenses_sum: <?= $expenses_sum ?>,
    salaries_sum: <?= $salaries_sum ?>,
    parts_cost_total: <?= $parts_cost_combined ?>,
    total_depenses: <?= $expenses_sum + $salaries_sum + $parts_cost_combined ?>,
    parts_benefit_total: <?= $parts_benefit_total ?>,
    services_benefit_total: <?= $services_benefit_total ?>,
    interventions_benefit_total: <?= $interventions_benefit_total ?>,
    benefice_global: <?= $interventions_benefit_total + (isset($reprog_total_range) && $reprog_total_range !== null ? $reprog_total_range : (isset($reprog_total_all) ? $reprog_total_all : 0)) - ($expenses_sum + $salaries_sum + $parts_cost_combined) ?>,
    marge_pct: <?php 
      $temp_total_revenus = $interventions_benefit_total + (isset($reprog_total_range) && $reprog_total_range !== null ? $reprog_total_range : (isset($reprog_total_all) ? $reprog_total_all : 0));
      $temp_total_depenses = $expenses_sum + $salaries_sum + $parts_cost_combined;
      $temp_benefice_global = $temp_total_revenus - $temp_total_depenses;
      echo $temp_total_revenus > 0 ? ($temp_benefice_global / $temp_total_revenus) * 100 : 0;
    ?>
  };
  
  displayGlobalSummary(data);
}

function displayGlobalSummary(data) {
  let html = '<div class="container-fluid">';
  
  // Section REVENUS
  html += '<div class="card mb-3 border-success">';
  html += '<div class="card-header bg-success text-white"><strong><i class="bi bi-arrow-up-circle"></i> REVENUS</strong></div>';
  html += '<div class="card-body">';
  html += '<table class="table table-sm mb-0">';
  html += '<tr><td>Interventions terminées</td><td class="text-end"><strong>' + formatCurrency(data.interventions_total) + '</strong></td></tr>';
  html += '<tr><td>Reprogrammations</td><td class="text-end"><strong>' + formatCurrency(data.reprogrammations_total) + '</strong></td></tr>';
  html += '<tr class="table-success"><th>TOTAL REVENUS</th><th class="text-end">' + formatCurrency(data.total_revenus) + '</th></tr>';
  html += '</table>';
  html += '</div></div>';
  
  // Section DÉPENSES
  html += '<div class="card mb-3 border-danger">';
  html += '<div class="card-header bg-danger text-white"><strong><i class="bi bi-arrow-down-circle"></i> DÉPENSES</strong></div>';
  html += '<div class="card-body">';
  html += '<table class="table table-sm mb-0">';
  html += '<tr><td>Dépenses générales (loyers, fournitures...)</td><td class="text-end"><strong>' + formatCurrency(data.expenses_sum) + '</strong></td></tr>';
  html += '<tr><td>Masse salariale (paiements employés)</td><td class="text-end"><strong>' + formatCurrency(data.salaries_sum) + '</strong></td></tr>';
  html += '<tr><td>Pièces vendues (prix de vente total)</td><td class="text-end"><strong>' + formatCurrency(data.parts_sold_total) + '</strong></td></tr>';
  html += '<tr class="table-danger"><th>TOTAL DÉPENSES</th><th class="text-end">' + formatCurrency(data.total_depenses) + '</th></tr>';
  html += '</table>';
  html += '</div></div>';
  
  // Section BÉNÉFICES SUR PIÈCES
  html += '<div class="card mb-3 border-warning">';
  html += '<div class="card-header bg-warning text-dark"><strong><i class="bi bi-plus-circle"></i> BÉNÉFICES SUR PIÈCES</strong></div>';
  html += '<div class="card-body">';
  html += '<table class="table table-sm mb-0">';
  html += '<tr><td>Marges réalisées sur toutes les pièces vendues</td><td class="text-end"><strong>' + formatCurrency(data.parts_benefit_total) + '</strong></td></tr>';
  html += '<tr><td class="small text-muted">Prix de vente - Prix d\'achat</td><td></td></tr>';
  html += '</table>';
  html += '</div></div>';
  
  // CALCUL FINAL
  html += '<div class="card border-dark">';
  html += '<div class="card-header bg-dark text-white"><strong><i class="bi bi-calculator"></i> CALCUL DU BÉNÉFICE NET</strong></div>';
  html += '<div class="card-body">';
  html += '<table class="table table-sm mb-3">';
  html += '<tr><td>Total revenus</td><td class="text-end text-success"><strong>+' + formatCurrency(data.total_revenus) + '</strong></td></tr>';
  html += '<tr><td>Total dépenses</td><td class="text-end text-danger"><strong>-' + formatCurrency(data.total_depenses) + '</strong></td></tr>';
  html += '<tr><td>Bénéfices pièces</td><td class="text-end text-success"><strong>+' + formatCurrency(data.parts_benefit_total) + '</strong></td></tr>';
  html += '<tr class="table-light"><th colspan="2" class="text-center"><hr class="my-2"></th></tr>';
  
  const beneficeClass = data.benefice_global >= 0 ? 'text-success' : 'text-danger';
  html += '<tr class="table-dark"><th>BÉNÉFICE NET</th><th class="text-end ' + beneficeClass + '">' + formatCurrency(data.benefice_global) + '</th></tr>';
  html += '</table>';
  
  // Formule
  html += '<div class="alert alert-info mb-3">';
  html += '<h6 class="alert-heading"><i class="bi bi-info-circle"></i> Formule</h6>';
  html += '<p class="mb-0"><code>Bénéfice Net = Revenus - Dépenses + Bénéfices pièces</code></p>';
  html += '</div>';
  
  // Marge nette
  const margeClass = data.marge_pct >= 20 ? 'success' : (data.marge_pct >= 0 ? 'warning' : 'danger');
  html += '<div class="alert alert-' + margeClass + ' mb-0">';
  html += '<div class="d-flex justify-content-between align-items-center">';
  html += '<span><strong>Marge nette:</strong></span>';
  html += '<span class="h4 mb-0">' + data.marge_pct.toFixed(1).replace('.', ',') + '%</span>';
  html += '</div>';
  html += '<small>Rentabilité par rapport aux revenus</small>';
  html += '</div>';
  
  html += '</div></div>';
  html += '</div>';
  
  document.getElementById('globalSummaryContent').innerHTML = html;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>