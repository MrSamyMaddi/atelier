<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/date_filter.php';
require_login();

// Filtres
$type = $_GET['type'] ?? 'all'; // all, advance, disbursement
$q = trim($_GET['q'] ?? '');
[$start_date, $end_date] = getDateRangeFromRequest();

// Construction de la requête
$sql = "SELECT ct.*, 
        c.name AS client_name,
        i.description AS intervention_desc,
        u.username AS user_name
        FROM cash_transactions ct
        LEFT JOIN clients c ON ct.client_id = c.id
        LEFT JOIN interventions i ON ct.intervention_id = i.id
        LEFT JOIN users u ON ct.user_id = u.id
        WHERE 1=1";

$params = [];

if ($type !== 'all') {
    $sql .= " AND ct.type = ?";
    $params[] = $type;
}

if ($q !== '') {
    $sql .= " AND (ct.description LIKE ? OR ct.paid_to LIKE ? OR c.name LIKE ? OR ct.receipt_number LIKE ?)";
    $like = '%' . $q . '%';
    $params = array_merge($params, [$like, $like, $like, $like]);
}

if ($start_date !== '') {
    $sql .= " AND ct.transaction_date >= ?";
    $params[] = $start_date;
}

if ($end_date !== '') {
    $sql .= " AND ct.transaction_date <= ?";
    $params[] = $end_date;
}

$sql .= " ORDER BY ct.transaction_date DESC, ct.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Statistiques (uniquement les transactions en cours)
$stats = [
    'total_advances' => 0,
    'total_disbursements' => 0,
    'balance' => 0,
    'count' => count($transactions),
    'count_in_progress' => 0,
    'count_completed' => 0
];

foreach ($transactions as $t) {
    // Compter toutes les transactions
    if ($t['status'] === 'completed') {
        $stats['count_completed']++;
    } else {
        $stats['count_in_progress']++;
        // Comptabiliser seulement les transactions en cours
        if ($t['type'] === 'advance') {
            $stats['total_advances'] += (float)$t['amount'];
        } else {
            $stats['total_disbursements'] += (float)$t['amount'];
        }
    }
}
$stats['balance'] = $stats['total_advances'] - $stats['total_disbursements'];

require_once __DIR__ . '/../../includes/header.php';
?>

<style>
.transaction-card {
    border-left: 4px solid;
    margin-bottom: 0.75rem;
}
.transaction-card.advance {
    border-left-color: #28a745;
}
.transaction-card.disbursement {
    border-left-color: #dc3545;
}
.stat-card {
    border-radius: 8px;
    padding: 1rem;
    text-align: center;
}
.stat-card.positive {
    background: #d4edda;
    border: 1px solid #c3e6cb;
}
.stat-card.negative {
    background: #f8d7da;
    border: 1px solid #f5c6cb;
}
.stat-card.neutral {
    background: #d1ecf1;
    border: 1px solid #bee5eb;
}
</style>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2><i class="bi bi-cash-stack"></i> Caisse & Avances</h2>
    <a href="create.php" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Nouvelle transaction
    </a>
</div>

<!-- Statistiques -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card positive">
            <small class="text-muted">Avances reçues</small>
            <h4 class="mb-0 text-success">+<?=number_format($stats['total_advances'], 2)?> DA</h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card negative">
            <small class="text-muted">Débours sortis</small>
            <h4 class="mb-0 text-danger">-<?=number_format($stats['total_disbursements'], 2)?> DA</h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card <?=$stats['balance'] >= 0 ? 'positive' : 'negative'?>">
            <small class="text-muted">Solde</small>
            <h4 class="mb-0 <?=$stats['balance'] >= 0 ? 'text-success' : 'text-danger'?>">
                <?=$stats['balance'] >= 0 ? '+' : ''?><?=number_format($stats['balance'], 2)?> DA
            </h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card neutral">
            <small class="text-muted">Transactions</small>
            <h4 class="mb-0 text-info"><?=$stats['count']?></h4>
            <small class="text-muted d-block mt-1">
                <?=$stats['count_in_progress']?> en cours | <?=$stats['count_completed']?> terminées
            </small>
        </div>
    </div>
</div>

<!-- Filtres -->
<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Type</label>
                <select name="type" class="form-select">
                    <option value="all" <?=$type === 'all' ? 'selected' : ''?>>Tout</option>
                    <option value="advance" <?=$type === 'advance' ? 'selected' : ''?>>Avances clients</option>
                    <option value="disbursement" <?=$type === 'disbursement' ? 'selected' : ''?>>Débours atelier</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Date début</label>
                <input type="date" name="start_date" class="form-control" value="<?=htmlspecialchars($start_date)?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Date fin</label>
                <input type="date" name="end_date" class="form-control" value="<?=htmlspecialchars($end_date)?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Recherche</label>
                <input type="text" name="q" class="form-control" placeholder="Description, client..." value="<?=htmlspecialchars($q)?>">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> Filtrer
                </button>
                <a href="list.php" class="btn btn-secondary">
                    <i class="bi bi-x-circle"></i> Réinitialiser
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Liste des transactions -->
<?php if (empty($transactions)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> Aucune transaction trouvée.
        <a href="create.php">Ajouter une première transaction</a>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Statut</th>
                    <th>Type</th>
                    <th>Montant</th>
                    <th>Description</th>
                    <th>Client</th>
                    <th>Payé à</th>
                    <th>Méthode</th>
                    <th>N° Reçu</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $t): ?>
                    <?php 
                        $row_class = '';
                        if ($t['status'] === 'completed') {
                            $row_class = 'table-secondary text-muted';
                        } else {
                            $row_class = $t['type'] === 'advance' ? 'table-success' : 'table-danger';
                        }
                    ?>
                    <tr class="<?=$row_class?>">
                        <td><?=date('d/m/Y', strtotime($t['transaction_date']))?></td>
                        <td>
                            <?php if ($t['status'] === 'completed'): ?>
                                <span class="badge bg-secondary">
                                    <i class="bi bi-check-circle"></i> Terminée
                                </span>
                            <?php else: ?>
                                <span class="badge bg-primary">
                                    <i class="bi bi-hourglass-split"></i> En cours
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($t['type'] === 'advance'): ?>
                                <span class="badge bg-success">
                                    <i class="bi bi-arrow-down-circle"></i> Avance
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger">
                                    <i class="bi bi-arrow-up-circle"></i> Débours
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong class="<?=$t['type'] === 'advance' ? 'text-success' : 'text-danger'?>">
                                <?=$t['type'] === 'advance' ? '+' : '-'?><?=number_format($t['amount'], 2)?> DA
                            </strong>
                        </td>
                        <td><?=htmlspecialchars($t['description'] ?? '')?></td>
                        <td>
                            <?php if ($t['client_name']): ?>
                                <a href="<?=BASE_URL?>clients/edit.php?id=<?=$t['client_id']?>">
                                    <?=htmlspecialchars($t['client_name'])?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?=htmlspecialchars($t['paid_to'] ?? '-')?></td>
                        <td>
                            <?php
                            $methods = [
                                'cash' => 'Espèces',
                                'check' => 'Chèque',
                                'bank_transfer' => 'Virement',
                                'other' => 'Autre'
                            ];
                            echo $methods[$t['payment_method']] ?? $t['payment_method'];
                            ?>
                        </td>
                        <td><?=htmlspecialchars($t['receipt_number'] ?? '-')?></td>
                        <td>
                            <?php if ($t['status'] === 'in-progress'): ?>
                                <button class="btn btn-sm btn-success" onclick="completeTransaction(<?=$t['id']?>)" title="Marquer comme terminée">
                                    <i class="bi bi-check-circle"></i>
                                </button>
                            <?php else: ?>
                                <button class="btn btn-sm btn-secondary" onclick="reopenTransaction(<?=$t['id']?>)" title="Rouvrir">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </button>
                            <?php endif; ?>
                            <a href="edit.php?id=<?=$t['id']?>" class="btn btn-sm btn-warning" title="Modifier">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <button class="btn btn-sm btn-danger" onclick="deleteTransaction(<?=$t['id']?>)" title="Supprimer">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<script>
function completeTransaction(id) {
    updateTransactionStatus(id, 'completed');
}

function reopenTransaction(id) {
    updateTransactionStatus(id, 'in-progress');
}

function updateTransactionStatus(id, status) {
    fetch('update_status.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'id=' + id + '&status=' + status
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Erreur: ' + data.message);
        }
    })
    .catch(err => {
        console.error(err);
        alert('Erreur réseau');
    });
}

function deleteTransaction(id) {
    if (!confirm('Êtes-vous sûr de vouloir supprimer cette transaction ?')) {
        return;
    }
    
    fetch('delete.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'id=' + id
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Transaction supprimée');
            location.reload();
        } else {
            alert('Erreur: ' + data.message);
        }
    })
    .catch(err => {
        console.error(err);
        alert('Erreur réseau');
    });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
