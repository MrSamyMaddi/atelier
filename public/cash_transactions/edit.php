<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$id = intval($_GET['id'] ?? 0);
$errors = [];
$success = false;

if ($id <= 0) {
    header('Location: list.php');
    exit;
}

// Charger la transaction
$stmt = $pdo->prepare("SELECT * FROM cash_transactions WHERE id = ?");
$stmt->execute([$id]);
$transaction = $stmt->fetch();

if (!$transaction) {
    header('Location: list.php?error=notfound');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    $transaction_date = $_POST['transaction_date'] ?? '';
    $amount = floatval($_POST['amount'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $client_id = !empty($_POST['client_id']) ? intval($_POST['client_id']) : null;
    $intervention_id = !empty($_POST['intervention_id']) ? intval($_POST['intervention_id']) : null;
    $paid_to = trim($_POST['paid_to'] ?? '');
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $receipt_number = trim($_POST['receipt_number'] ?? '');
    
    // Validation
    if (!in_array($type, ['advance', 'disbursement'])) {
        $errors[] = 'Type de transaction invalide';
    }
    if ($transaction_date === '') {
        $errors[] = 'Date requise';
    }
    if ($amount <= 0) {
        $errors[] = 'Montant doit être supérieur à 0';
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE cash_transactions SET
                type = ?, transaction_date = ?, amount = ?, description = ?,
                client_id = ?, intervention_id = ?, paid_to = ?,
                payment_method = ?, receipt_number = ?
                WHERE id = ?");
            
            $stmt->execute([
                $type,
                $transaction_date,
                $amount,
                $description,
                $client_id,
                $intervention_id,
                $paid_to,
                $payment_method,
                $receipt_number,
                $id
            ]);
            
            header('Location: list.php?success=updated');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Erreur lors de la mise à jour: ' . $e->getMessage();
        }
    }
} else {
    // Pré-remplir avec les données existantes
    $_POST = [
        'type' => $transaction['type'],
        'transaction_date' => $transaction['transaction_date'],
        'amount' => $transaction['amount'],
        'description' => $transaction['description'],
        'client_id' => $transaction['client_id'],
        'intervention_id' => $transaction['intervention_id'],
        'paid_to' => $transaction['paid_to'],
        'payment_method' => $transaction['payment_method'],
        'receipt_number' => $transaction['receipt_number']
    ];
}

// Charger les clients pour le select
$clients = $pdo->query("SELECT id, name FROM clients ORDER BY name")->fetchAll();

// Charger les interventions récentes
$interventions = $pdo->query("SELECT i.id, i.description, v.plate 
    FROM interventions i 
    LEFT JOIN vehicles v ON i.vehicle_id = v.id 
    ORDER BY i.created_at DESC LIMIT 50")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2><i class="bi bi-pencil-square"></i> Modifier la Transaction #<?=$id?></h2>
    <a href="list.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Retour à la liste
    </a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <strong>Erreurs:</strong>
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?=htmlspecialchars($error)?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="post" id="transactionForm">
            <div class="row">
                <!-- Type de transaction -->
                <div class="col-md-6 mb-3">
                    <label class="form-label">Type de transaction <span class="text-danger">*</span></label>
                    <div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="type" id="typeAdvance" 
                                   value="advance" <?=($_POST['type'] ?? 'advance') === 'advance' ? 'checked' : ''?>>
                            <label class="form-check-label text-success fw-bold" for="typeAdvance">
                                <i class="bi bi-arrow-down-circle"></i> Avance client
                            </label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="type" id="typeDisbursement" 
                                   value="disbursement" <?=($_POST['type'] ?? '') === 'disbursement' ? 'checked' : ''?>>
                            <label class="form-check-label text-danger fw-bold" for="typeDisbursement">
                                <i class="bi bi-arrow-up-circle"></i> Débours atelier
                            </label>
                        </div>
                    </div>
                    <small class="text-muted">
                        <strong>Avance:</strong> argent reçu du client | 
                        <strong>Débours:</strong> argent sorti de l'atelier
                    </small>
                </div>

                <!-- Date -->
                <div class="col-md-6 mb-3">
                    <label for="transaction_date" class="form-label">Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="transaction_date" name="transaction_date" 
                           value="<?=htmlspecialchars($_POST['transaction_date'] ?? '')?>" required>
                </div>

                <!-- Montant -->
                <div class="col-md-6 mb-3">
                    <label for="amount" class="form-label">Montant (DA) <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="amount" name="amount" step="0.01" min="0.01" 
                           value="<?=htmlspecialchars($_POST['amount'] ?? '')?>" required>
                </div>

                <!-- Méthode de paiement -->
                <div class="col-md-6 mb-3">
                    <label for="payment_method" class="form-label">Méthode de paiement</label>
                    <select class="form-select" id="payment_method" name="payment_method">
                        <option value="cash" <?=($_POST['payment_method'] ?? 'cash') === 'cash' ? 'selected' : ''?>>Espèces</option>
                        <option value="check" <?=($_POST['payment_method'] ?? '') === 'check' ? 'selected' : ''?>>Chèque</option>
                        <option value="bank_transfer" <?=($_POST['payment_method'] ?? '') === 'bank_transfer' ? 'selected' : ''?>>Virement bancaire</option>
                        <option value="other" <?=($_POST['payment_method'] ?? '') === 'other' ? 'selected' : ''?>>Autre</option>
                    </select>
                </div>

                <!-- Description -->
                <div class="col-12 mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="3"><?=htmlspecialchars($_POST['description'] ?? '')?></textarea>
                    <small class="text-muted">Ex: Avance pour achat pièces moteur, Achat huile chez Fournisseur X</small>
                </div>

                <!-- Client -->
                <div class="col-md-6 mb-3">
                    <label for="client_id" class="form-label">Client (optionnel)</label>
                    <select class="form-select" id="client_id" name="client_id">
                        <option value="">-- Aucun --</option>
                        <?php foreach ($clients as $client): ?>
                            <option value="<?=$client['id']?>" <?=($_POST['client_id'] ?? '') == $client['id'] ? 'selected' : ''?>>
                                <?=htmlspecialchars($client['name'])?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Intervention -->
                <div class="col-md-6 mb-3">
                    <label for="intervention_id" class="form-label">Intervention (optionnel)</label>
                    <select class="form-select" id="intervention_id" name="intervention_id">
                        <option value="">-- Aucune --</option>
                        <?php foreach ($interventions as $interv): ?>
                            <option value="<?=$interv['id']?>" <?=($_POST['intervention_id'] ?? '') == $interv['id'] ? 'selected' : ''?>>
                                #<?=$interv['id']?> - <?=htmlspecialchars(substr($interv['description'] ?? '', 0, 50))?> 
                                <?=$interv['plate'] ? '(' . htmlspecialchars($interv['plate']) . ')' : ''?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Payé à (pour débours) -->
                <div class="col-md-6 mb-3" id="paidToGroup">
                    <label for="paid_to" class="form-label">Payé à (fournisseur, etc.)</label>
                    <input type="text" class="form-control" id="paid_to" name="paid_to" 
                           value="<?=htmlspecialchars($_POST['paid_to'] ?? '')?>">
                    <small class="text-muted">Nom du fournisseur ou bénéficiaire</small>
                </div>

                <!-- Numéro de reçu -->
                <div class="col-md-6 mb-3">
                    <label for="receipt_number" class="form-label">N° Reçu/Facture</label>
                    <input type="text" class="form-control" id="receipt_number" name="receipt_number" 
                           value="<?=htmlspecialchars($_POST['receipt_number'] ?? '')?>">
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="list.php" class="btn btn-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i> Mettre à jour
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Afficher/masquer le champ "Payé à" selon le type
document.querySelectorAll('input[name="type"]').forEach(radio => {
    radio.addEventListener('change', updatePaidToVisibility);
});

function updatePaidToVisibility() {
    const type = document.querySelector('input[name="type"]:checked').value;
    const paidToGroup = document.getElementById('paidToGroup');
    
    if (type === 'disbursement') {
        paidToGroup.style.display = 'block';
    } else {
        paidToGroup.style.display = 'none';
    }
}

// Initialiser au chargement
updatePaidToVisibility();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
