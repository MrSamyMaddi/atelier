<?php
// parts/ajax_view.php - AJAX endpoint for viewing part details
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/modal_helpers.php';
require_login();

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    if (is_ajax()) json_response(false, 'ID invalide');
    exit('ID invalide');
}

$stmt = $pdo->prepare('SELECT * FROM parts WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$part = $stmt->fetch();

if (!$part) {
    if (is_ajax()) json_response(false, 'Pièce introuvable');
    exit('Pièce introuvable');
}

$formatDA = function($n) {
    return number_format((float)$n, 2, ',', ' ') . ' DA';
};
?>

<div class="row">
    <div class="col-md-6">
        <h6 class="text-muted mb-3">Informations générales</h6>
        <table class="table table-sm table-bordered">
            <tr><th width="40%" class="bg-light">ID</th><td>#<?=intval($part['id'])?></td></tr>
            <tr><th class="bg-light">Nom</th><td class="fw-bold"><?=h($part['name'])?></td></tr>
            <tr><th class="bg-light">SKU</th><td><?=h($part['sku'] ?: '-')?></td></tr>
            <tr><th class="bg-light">Code OEM</th><td><?=h($part['code_oem'] ?: '-')?></td></tr>
            <tr><th class="bg-light">Provenance</th><td><?=h($part['provenance'] ?: '-')?></td></tr>
            <tr><th class="bg-light">Stockage</th><td><?=h($part['stockage'] ?: '-')?></td></tr>
        </table>
    </div>
    
    <div class="col-md-6">
        <h6 class="text-muted mb-3">Prix & Stock</h6>
        <table class="table table-sm table-bordered">
            <tr>
                <th width="40%" class="bg-light">Prix achat</th>
                <td class="text-end">
                    <?php if ($part['purchase_price']): ?>
                        <span class="text-primary fw-bold"><?=$formatDA($part['purchase_price'])?></span>
                    <?php else: ?>
                        <span class="text-muted">Non défini</span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th class="bg-light">Prix vente</th>
                <td class="text-end">
                    <?php 
                    $displayPrice = $part['sale_price'] ?: $part['price'];
                    if ($displayPrice): ?>
                        <span class="text-success fw-bold"><?=$formatDA($displayPrice)?></span>
                    <?php else: ?>
                        <span class="text-muted">Non défini</span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th class="bg-light">Stock</th>
                <td class="text-end">
                    <?php 
                    $totalStock = intval($part['stock'] ?? 0) + intval($part['quantity'] ?? 0);
                    if ($totalStock > 0): ?>
                        <span class="badge bg-success"><?=$totalStock?> unités</span>
                    <?php elseif ($totalStock == 0): ?>
                        <span class="badge bg-warning text-dark">0 unité</span>
                    <?php else: ?>
                        <span class="badge bg-danger"><?=$totalStock?> unités</span>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
        
        <?php if ($part['purchase_price'] && $part['sale_price']): 
            $margin = (float)$part['sale_price'] - (float)$part['purchase_price'];
            $marginPercent = ((float)$part['purchase_price'] > 0) ? ($margin / (float)$part['purchase_price']) * 100 : 0;
        ?>
        <div class="alert <?= $margin > 0 ? 'alert-success' : 'alert-danger' ?> mb-0">
            <small>
                <strong>Marge:</strong> <?=$formatDA($margin)?> 
                (<?=number_format($marginPercent, 2, ',', ' ')?>%)
            </small>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="row mt-3">
    <div class="col-12">
        <h6 class="text-muted mb-2">Informations système</h6>
        <table class="table table-sm table-bordered">
            <tr>
                <th width="20%" class="bg-light">Créé le</th>
                <td><?=h($part['created_at'] ?: '-')?></td>
            </tr>
        </table>
    </div>
</div>

<?php if (!empty($part['compatible_vehicles'])): 
    $compat = json_decode($part['compatible_vehicles'], true) ?: [];
?>
<div class="row mt-3">
    <div class="col-12">
        <h6 class="text-muted mb-2">Compatibilité véhicules</h6>
        <ul class="list-group">
            <?php foreach ($compat as $c): ?>
                <li class="list-group-item small"><?=h($c)?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
<?php endif; ?>

<div class="d-flex justify-content-end gap-2 mt-3">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
    <button type="button" class="btn btn-primary" onclick="ModalUtils.closeModal(); openEditModal(<?=intval($part['id'])?>);">
        <i class="bi bi-pencil"></i> Modifier
    </button>
</div>
