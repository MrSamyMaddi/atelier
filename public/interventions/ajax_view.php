<?php
// interventions/ajax_view.php - AJAX endpoint for viewing intervention details
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/modal_helpers.php';
require_login();

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    if (is_ajax()) json_response(false, 'ID invalide');
    exit('ID invalide');
}

// Fetch intervention with all related data
$stmt = $pdo->prepare('
    SELECT i.*, 
           v.id AS vehicle_real_id, v.plate AS vehicle_plate_real, v.make AS vehicle_make_real, 
           v.model AS vehicle_model_real, v.vin AS vehicle_vin_real,
           COALESCE(cl.name, i.vehicle_client_name) AS client_name_display,
           c.name AS category_name,
           u.username AS user_name
    FROM interventions i
    LEFT JOIN vehicles v ON i.vehicle_id = v.id
    LEFT JOIN clients cl ON v.client_id = cl.id
    LEFT JOIN intervention_categories c ON i.category_id = c.id
    LEFT JOIN users u ON i.user_id = u.id
    WHERE i.id = ?
    LIMIT 1
');
$stmt->execute([$id]);
$i = $stmt->fetch();

if (!$i) {
    if (is_ajax()) json_response(false, 'Intervention introuvable');
    exit('Intervention introuvable');
}

// Get parts
$partsStmt = $pdo->prepare('SELECT * FROM intervention_parts WHERE intervention_id = ? ORDER BY id');
$partsStmt->execute([$id]);
$parts = $partsStmt->fetchAll();

// Get services
$servicesStmt = $pdo->prepare('SELECT * FROM intervention_services WHERE intervention_id = ? ORDER BY id');
$servicesStmt->execute([$id]);
$services = $servicesStmt->fetchAll();

// Get assignments
$assignStmt = $pdo->prepare('
    SELECT ia.*, e.name AS employee_name
    FROM intervention_assignments ia
    JOIN employees e ON ia.employee_id = e.id
    WHERE ia.intervention_id = ?
    ORDER BY ia.id
');
$assignStmt->execute([$id]);
$assignments = $assignStmt->fetchAll();

$formatDA = function($n) {
    return number_format((float)$n, 2, ',', ' ') . ' DA';
};

// Use centralized status labels
$statusLabels = get_status_labels();

// Vehicle label
$vehicleLabel = $i['vehicle_plate_real'] 
    ? $i['vehicle_plate_real'] 
    : trim(($i['vehicle_make_real'] ?? '') . ' ' . ($i['vehicle_model_real'] ?? ''));
?>
<link rel="stylesheet" href="<?=BASE_URL?>css/status-badges.css">
<div class="row">
    <div class="col-md-6">
        <h6 class="text-muted mb-2">Informations générales</h6>
        <table class="table table-sm">
            <tr><th width="40%">ID</th><td>#<?=intval($i['id'])?></td></tr>
            <tr><th>Véhicule</th><td><?=h($vehicleLabel ?: 'N/A')?></td></tr>
            <tr><th>Client</th><td><?=h($i['client_name_display'] ?: 'Non mentionné')?></td></tr>
            <tr><th>Catégorie</th><td><?=h($i['category_name'] ?: 'Non catégorisé')?></td></tr>
            <tr><th>Statut</th><td><?=render_status_badge($i['status'])?></td></tr>
            <tr><th>Technicien</th><td><?=h($i['user_name'] ?: '-')?></td></tr>
        </table>
        
        <h6 class="text-muted mb-2 mt-3">Dates</h6>
        <table class="table table-sm">
            <tr><th width="40%">Début</th><td><?=h($i['start_date'] ?: '-')?></td></tr>
            <tr><th>Fin</th><td><?=h($i['end_date'] ?: '-')?></td></tr>
            <tr><th>Créé le</th><td><?=h($i['created_at'] ?: '-')?></td></tr>
        </table>
    </div>
    
    <div class="col-md-6">
        <h6 class="text-muted mb-2">Finances</h6>
        <table class="table table-sm">
            <tr><th width="40%">Total</th><td class="text-end fw-bold text-success"><?=h($formatDA($i['total']))?></td></tr>
        </table>
        
        <?php if (!empty($assignments)): ?>
        <h6 class="text-muted mb-2 mt-3">Employés assignés</h6>
        <table class="table table-sm">
            <?php foreach($assignments as $as): 
                $pct = (float)$as['percent'];
                $owed = ((float)$i['total']) * ($pct / 100.0);
            ?>
            <tr>
                <td><?=h($as['employee_name'])?></td>
                <td class="text-end"><?=h(number_format($pct, 2, ',', ' '))?> %</td>
                <td class="text-end"><?=h($formatDA($owed))?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($i['description'])): ?>
<div class="mt-3">
    <h6 class="text-muted mb-2">Description</h6>
    <div class="alert alert-info mb-0">
        <?=nl2br(h($i['description']))?>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($parts)): ?>
<div class="mt-3">
    <h6 class="text-muted mb-2">🔧 Pièces utilisées</h6>
    <div class="table-responsive">
        <table class="table table-sm table-bordered">
            <thead class="table-light">
                <tr><th>Nom</th><th class="text-end">Prix unitaire</th><th class="text-end">Quantité</th><th class="text-end">Total</th><th>Note</th></tr>
            </thead>
            <tbody>
                <?php foreach($parts as $p): ?>
                <tr>
                    <td><?=h($p['name'])?></td>
                    <td class="text-end"><?=h($formatDA($p['unit_price']))?></td>
                    <td class="text-end"><?=intval($p['quantity'])?></td>
                    <td class="text-end"><?=h($formatDA($p['total']))?></td>
                    <td><?=h($p['note'] ?: '-')?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($services)): ?>
<div class="mt-3">
    <h6 class="text-muted mb-2">⚙️ Services fournis</h6>
    <div class="table-responsive">
        <table class="table table-sm table-bordered">
            <thead class="table-light">
                <tr><th>Nom</th><th class="text-end">Prix unitaire</th><th class="text-end">Quantité</th><th class="text-end">Total</th><th>Note</th></tr>
            </thead>
            <tbody>
                <?php foreach($services as $s): ?>
                <tr>
                    <td><?=h($s['name'])?></td>
                    <td class="text-end"><?=h($formatDA($s['unit_price']))?></td>
                    <td class="text-end"><?=intval($s['quantity'])?></td>
                    <td class="text-end"><?=h($formatDA($s['total']))?></td>
                    <td><?=h($s['note'] ?: '-')?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="d-flex justify-content-end gap-2 mt-4">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
    <a href="<?=h(BASE_URL . 'interventions/invoice_pdf.php?id=' . intval($i['id']))?>" class="btn btn-info" target="_blank">📄 Facture PDF</a>
    <a href="<?=h(BASE_URL . 'interventions/edit.php?id=' . intval($i['id']))?>" class="btn btn-primary">✏️ Modifier</a>
</div>
