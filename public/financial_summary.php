<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/date_filter.php';
require_login();

[$start_date, $end_date] = getDateRangeFromRequest();
$hasRange = ($start_date !== '' || $end_date !== '');

if ($hasRange) {
    $sd = $start_date !== '' ? $start_date : '1970-01-01';
    $ed = $end_date !== '' ? $end_date : date('Y-m-d');
}

// ============ RECETTES ============

// 1. Total revenus (bénéfice des interventions + reprogrammations)
// Le bénéfice des interventions = bénéfice pièces + services (100% bénéfice)

// Reprogrammations
$reprogrammations_total = 0.0;
try {
    $sql = "SELECT SUM(amount_paid) as total FROM reprogrammations WHERE 1=1";
    $params = [];
    if ($hasRange) {
        $sql .= " AND DATE(created_at) BETWEEN ? AND ?";
        $params = [$sd, $ed];
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reprogrammations_total = (float)($stmt->fetch()['total'] ?? 0);
} catch (PDOException $e) {
    $reprogrammations_total = 0.0;
}

// Note: interventions_benefit sera calculé plus tard après avoir déterminé les pièces et services

// 2. Chiffre d'affaires total des interventions (pour référence)
$sql = "SELECT SUM(total) as total FROM interventions WHERE status = 'completed'";
$params = [];
if ($hasRange) {
    $sql .= " AND DATE(start_date) BETWEEN ? AND ?";
    $params = [$sd, $ed];
}
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$interventions_ca = (float)($stmt->fetch()['total'] ?? 0);

// 3. Avances clients (uniquement en cours)
$sql = "SELECT SUM(amount) as total FROM cash_transactions WHERE type = 'advance' AND status = 'in-progress'";
$params = [];
if ($hasRange) {
    $sql .= " AND transaction_date BETWEEN ? AND ?";
    $params = [$sd, $ed];
}
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$advances = (float)($stmt->fetch()['total'] ?? 0);

// Note: total_recettes sera calculé plus tard après avoir déterminé interventions_benefit

// ============ DÉPENSES ============

// 1. Dépenses générales (expenses)
$sql = "SELECT SUM(amount) as total FROM expenses WHERE 1=1";
$params = [];
if ($hasRange) {
    $sql .= " AND expense_date BETWEEN ? AND ?";
    $params = [$sd, $ed];
}
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$expenses_sum = (float)($stmt->fetch()['total'] ?? 0);

// 2. Salaires (employee_salaries)
$salaries_sum = 0;
try {
    $check_table = $pdo->query("SHOW TABLES LIKE 'employee_salaries'");
    if ($check_table->rowCount() > 0) {
        $sql = "SELECT SUM(amount) as total FROM employee_salaries WHERE 1=1";
        $params = [];
        if ($hasRange) {
            $sql .= " AND DATE(payment_date) BETWEEN ? AND ?";
            $params = [$sd, $ed];
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $salaries_sum = (float)($stmt->fetch()['total'] ?? 0);
    }
} catch (PDOException $e) {
    $salaries_sum = 0;
}

// 3. Coût d'achat des pièces vendues (UNIQUEMENT pièces de l'atelier - part_id NOT NULL)
$parts_cost_combined = 0;
try {
    // Coût des pièces vendues dans interventions terminées (uniquement stock atelier)
    $sql = "SELECT SUM(p.purchase_price * ip.quantity) as total 
            FROM intervention_parts ip 
            JOIN interventions i ON ip.intervention_id = i.id 
            JOIN parts p ON ip.part_id = p.id
            WHERE i.status = 'completed' AND ip.part_id IS NOT NULL";
    $params = [];
    if ($hasRange) {
        $sql .= " AND DATE(i.start_date) BETWEEN ? AND ?";
        $params = [$sd, $ed];
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $parts_cost_interventions = (float)($stmt->fetch()['total'] ?? 0);
    
    // Coût des pièces vendues directement (si la table existe)
    $parts_cost_direct = 0;
    try {
        $check = $pdo->query("SHOW TABLES LIKE 'parts_sold'");
        if ($check->rowCount() > 0) {
            $sql = "SELECT SUM(COALESCE(unit_purchase_price, 0) * quantity) as total FROM parts_sold WHERE 1=1";
            $params = [];
            if ($hasRange) {
                $sql .= " AND DATE(sale_date) BETWEEN ? AND ?";
                $params = [$sd, $ed];
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $parts_cost_direct = (float)($stmt->fetch()['total'] ?? 0);
        }
    } catch (PDOException $e) {
        $parts_cost_direct = 0;
    }
    
    $parts_cost_combined = $parts_cost_interventions + $parts_cost_direct;
} catch (PDOException $e) {
    $parts_cost_combined = 0;
}

// ======= Calcul du bénéfice des interventions =======
// Bénéfice = bénéfice sur pièces + total des services (100% bénéfice)
$parts_benefit_interventions = 0;
$services_total = 0;

try {
    // Bénéfice sur les pièces vendues dans interventions terminées
    $sql = "SELECT SUM(benefit) as total FROM intervention_parts ip
            JOIN interventions i ON ip.intervention_id = i.id
            WHERE i.status = 'completed'";
    $params = [];
    if ($hasRange) {
        $sql .= " AND DATE(i.start_date) BETWEEN ? AND ?";
        $params = [$sd, $ed];
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $parts_benefit_interventions = (float)($stmt->fetch()['total'] ?? 0);
    
    // Total des services (considérés comme 100% bénéfice)
    $sql = "SELECT SUM(s.total) as total FROM intervention_services s
            JOIN interventions i ON s.intervention_id = i.id
            WHERE i.status = 'completed'";
    $params = [];
    if ($hasRange) {
        $sql .= " AND DATE(i.start_date) BETWEEN ? AND ?";
        $params = [$sd, $ed];
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $services_total = (float)($stmt->fetch()['total'] ?? 0);
    
    // Total des vérifications kilométriques (considérées comme 100% bénéfice)
    $sql = "SELECT SUM(total) as total FROM interventions
            WHERE status = 'completed' AND verification_id IS NOT NULL";
    $params = [];
    if ($hasRange) {
        $sql .= " AND DATE(start_date) BETWEEN ? AND ?";
        $params = [$sd, $ed];
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $verifications_total = (float)($stmt->fetch()['total'] ?? 0);
} catch (PDOException $e) {
    $parts_benefit_interventions = 0;
    $services_total = 0;
    $verifications_total = 0;
}

$interventions_benefit = $parts_benefit_interventions + $services_total + $verifications_total;

// 4. Débours atelier (uniquement en cours)
$disbursements = 0;
try {
    $sql = "SELECT SUM(amount) as total FROM cash_transactions WHERE type = 'disbursement' AND status = 'in-progress'";
    $params = [];
    if ($hasRange) {
        $sql .= " AND transaction_date BETWEEN ? AND ?";
        $params = [$sd, $ed];
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $disbursements = (float)($stmt->fetch()['total'] ?? 0);
} catch (PDOException $e) {
    $disbursements = 0;
}

// Total dépenses = expenses + salaires + coût d'achat pièces atelier (SANS les débours)
$total_depenses = $expenses_sum + $salaries_sum + $parts_cost_combined;

// Total revenus = bénéfice des interventions + reprogrammations
$total_revenus = $interventions_benefit + $reprogrammations_total;

// Total recettes = total revenus + avances
$total_recettes = $total_revenus + $advances;

// Bénéfice net (revenus - dépenses)
$benefice_net = $total_revenus - $total_depenses;

// Résultat net (recettes - dépenses INCLUANT débours)
$resultat_net = $total_recettes - ($total_depenses + $disbursements);

// ============ DÉTAILS PAR CATÉGORIE ============

// Interventions par statut
$sql = "SELECT status, SUM(amount_paid) as total FROM interventions WHERE 1=1";
$params = [];
if ($hasRange) {
    $sql .= " AND DATE(created_at) BETWEEN ? AND ?";
    $params = [$sd, $ed];
}
$sql .= " GROUP BY status";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$interventions_by_status = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Dépenses par catégorie
$expenses_by_category = [];
try {
    $sql = "SELECT ec.name, SUM(e.amount) as total 
            FROM expenses e 
            LEFT JOIN expense_categories ec ON e.category_id = ec.id 
            WHERE 1=1";
    $params = [];
    if ($hasRange) {
        $sql .= " AND e.expense_date BETWEEN ? AND ?";
        $params = [$sd, $ed];
    }
    $sql .= " GROUP BY ec.id ORDER BY total DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $expenses_by_category = $stmt->fetchAll();
} catch (PDOException $e) {
    // Table n'existe pas, ignorer
    $expenses_by_category = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.financial-card {
    border-radius: 10px;
    padding: 1.5rem;
    text-align: center;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 1rem;
}
.financial-card.revenue {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: white;
}
.financial-card.expense {
    background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
    color: white;
}
.financial-card.profit {
    background: linear-gradient(135deg, #007bff 0%, #6610f2 100%);
    color: white;
}
.financial-card.loss {
    background: linear-gradient(135deg, #6c757d 0%, #343a40 100%);
    color: white;
}
.financial-card h2 {
    font-size: 2.5rem;
    font-weight: bold;
    margin: 0.5rem 0;
}
.financial-card .label {
    font-size: 1rem;
    opacity: 0.9;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.detail-card {
    border-left: 4px solid;
    padding: 1rem;
    margin-bottom: 0.5rem;
    background: #f8f9fa;
}
.detail-card.green {
    border-left-color: #28a745;
}
.detail-card.red {
    border-left-color: #dc3545;
}
.detail-card.blue {
    border-left-color: #007bff;
}
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-graph-up-arrow"></i> Synthèse Financière</h2>
</div>

<!-- Filtre par date -->
<div class="card mb-4">
    <div class="card-body">
        <form method="get" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Date début</label>
                <input type="date" name="start_date" class="form-control" value="<?=htmlspecialchars($start_date)?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Date fin</label>
                <input type="date" name="end_date" class="form-control" value="<?=htmlspecialchars($end_date)?>">
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="bi bi-search"></i> Filtrer
                </button>
                <a href="financial_summary.php" class="btn btn-secondary">
                    <i class="bi bi-x-circle"></i> Tout
                </a>
            </div>
        </form>
        <?php if ($hasRange): ?>
            <div class="mt-2">
                <small class="text-muted">
                    Période : <?=$sd === '1970-01-01' ? 'Depuis le début' : date('d/m/Y', strtotime($sd))?> 
                    → <?=$ed === date('Y-m-d') ? "Aujourd'hui" : date('d/m/Y', strtotime($ed))?>
                </small>
            </div>
        <?php else: ?>
            <div class="mt-2">
                <small class="text-muted">Affichage de toutes les données</small>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Cartes principales -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="financial-card revenue">
            <div class="label">
                <i class="bi bi-arrow-down-circle"></i> Total Recettes
            </div>
            <h2><?=number_format($total_recettes, 2)?> DA</h2>
        </div>
    </div>
    <div class="col-md-4">
        <div class="financial-card expense">
            <div class="label">
                <i class="bi bi-arrow-up-circle"></i> Total Dépenses
            </div>
            <h2><?=number_format($total_depenses + $disbursements, 2)?> DA</h2>
        </div>
    </div>
    <div class="col-md-4">
        <div class="financial-card <?=$resultat_net >= 0 ? 'profit' : 'loss'?>">
            <div class="label">
                <i class="bi bi-calculator"></i> Résultat Net
            </div>
            <h2><?=$resultat_net >= 0 ? '+' : ''?><?=number_format($resultat_net, 2)?> DA</h2>
            <small><?=$resultat_net >= 0 ? 'Bénéfice' : 'Perte'?></small>
        </div>
    </div>
</div>

<div class="row">
    <!-- Détail des RECETTES -->
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-cash-coin"></i> Détail des Recettes</h5>
            </div>
            <div class="card-body">
                <div class="detail-card green">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <strong><i class="bi bi-cash-coin"></i> Total revenus</strong>
                            <br><small class="text-muted">Interventions terminées + Reprogrammations</small>
                        </div>
                        <div class="text-end">
                            <h5 class="mb-0 text-success"><?=number_format($total_revenus, 2)?> DA</h5>
                        </div>
                    </div>
                </div>



                <div class="detail-card green">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <strong><i class="bi bi-piggy-bank"></i> Avances clients</strong>
                            <br><small class="text-muted">Avances versées par les clients</small>
                        </div>
                        <div class="text-end">
                            <h5 class="mb-0 text-success"><?=number_format($advances, 2)?> DA</h5>
                        </div>
                    </div>
                </div>

                <hr>
                <div class="d-flex justify-content-between">
                    <strong>TOTAL RECETTES</strong>
                    <strong class="text-success fs-5"><?=number_format($total_recettes, 2)?> DA</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Détail des DÉPENSES -->
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="bi bi-wallet2"></i> Détail des Dépenses</h5>
            </div>
            <div class="card-body">
                <div class="detail-card red">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <strong><i class="bi bi-calculator"></i> Total dépenses</strong>
                            <br><small class="text-muted">Dépenses + Salaires + Pièces</small>
                        </div>
                        <div class="text-end">
                            <h5 class="mb-0 text-danger"><?=number_format($total_depenses, 2)?> DA</h5>
                        </div>
                    </div>
                </div>

                <div class="detail-card red">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <strong><i class="bi bi-arrow-up-circle"></i> Débours atelier</strong>
                            <br><small class="text-muted">Argent sorti pour achats urgents</small>
                        </div>
                        <div class="text-end">
                            <h5 class="mb-0 text-danger"><?=number_format($disbursements, 2)?> DA</h5>
                        </div>
                    </div>
                </div>

                <hr>
                <div class="d-flex justify-content-between">
                    <strong>TOTAL DÉPENSES</strong>
                    <strong class="text-danger fs-5"><?=number_format($total_depenses + $disbursements, 2)?> DA</strong>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Détails supplémentaires -->
<div class="row">
    <!-- Dépenses par catégorie -->
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Dépenses par catégorie</h5>
            </div>
            <div class="card-body">
                <?php if (empty($expenses_by_category)): ?>
                    <p class="text-muted">Aucune dépense enregistrée</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Catégorie</th>
                                    <th class="text-end">Montant</th>
                                    <th class="text-end">% du total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($expenses_by_category as $cat): ?>
                                    <?php 
                                    $percentage = $expenses_sum > 0 ? ($cat['total'] / $expenses_sum * 100) : 0;
                                    ?>
                                    <tr>
                                        <td><?=htmlspecialchars($cat['name'] ?? 'Sans catégorie')?></td>
                                        <td class="text-end"><?=number_format($cat['total'], 2)?> DA</td>
                                        <td class="text-end">
                                            <span class="badge bg-secondary"><?=number_format($percentage, 1)?>%</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Résumé final -->
<div class="card border-<?=$resultat_net >= 0 ? 'success' : 'danger'?>">
    <div class="card-body text-center">
        <h3>Résultat final de la période</h3>
        <h1 class="display-3 text-<?=$resultat_net >= 0 ? 'success' : 'danger'?>">
            <?=$resultat_net >= 0 ? '+' : ''?><?=number_format($resultat_net, 2)?> DA
        </h1>
        <p class="text-muted">
            <?php if ($resultat_net >= 0): ?>
                <i class="bi bi-emoji-smile"></i> Vous avez réalisé un bénéfice
            <?php else: ?>
                <i class="bi bi-emoji-frown"></i> Vous avez enregistré une perte
            <?php endif; ?>
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
