<?php
// Page dédiée au crédit (indépendante)
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_login();

$message = '';
$error = '';

try {
  $pdo->exec("CREATE TABLE IF NOT EXISTS credits (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_name VARCHAR(191) NOT NULL,
    contact VARCHAR(191) NULL,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    credit_date DATE NOT NULL,
    note TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX(credit_date),
    INDEX(client_name)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {
  $error = "Impossible d'initialiser la table crédits.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';

  if ($action === 'add') {
    $client_name = trim($_POST['client_name'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $amount_raw = $_POST['amount'] ?? '';
    $credit_date = trim($_POST['credit_date'] ?? '');
    $note = trim($_POST['note'] ?? '');

    $amount = parse_amount($amount_raw);
    if ($client_name === '') {
      $error = "Le nom du client est obligatoire.";
    } elseif ($amount === false) {
      $error = "Le montant est invalide.";
    } else {
      if ($credit_date === '') {
        $credit_date = date('Y-m-d');
      }
      try {
        $stmt = $pdo->prepare("INSERT INTO credits (client_name, contact, amount, credit_date, note) VALUES (?,?,?,?,?)");
        $stmt->execute([$client_name, $contact !== '' ? $contact : null, $amount, $credit_date, $note !== '' ? $note : null]);
        $message = "Crédit ajouté avec succès.";
      } catch (Exception $e) {
        $error = "Erreur lors de l'ajout du crédit.";
      }
    }
  }

  if ($action === 'delete') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id > 0) {
      try {
        $stmt = $pdo->prepare("DELETE FROM credits WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Crédit supprimé.";
      } catch (Exception $e) {
        $error = "Erreur lors de la suppression du crédit.";
      }
    }
  }
}

$credits = [];
$total_credits = 0.0;
try {
  $stmt = $pdo->query("SELECT id, client_name, contact, amount, credit_date, note FROM credits ORDER BY credit_date DESC, id DESC");
  $credits = $stmt->fetchAll();
  $total_credits = (float)$pdo->query("SELECT IFNULL(SUM(amount),0) FROM credits")->fetchColumn();
} catch (Exception $e) {
  $error = $error ?: "Erreur de chargement des crédits.";
}

$formatDA = function($n) {
  return number_format((float)$n, 2, ',', ' ') . ' DA';
};

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container mt-4" style="max-width: 1000px;">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-credit-card"></i> Crédits</h1>
    <div class="text-end">
      <div class="small text-muted">Montant total</div>
      <div class="h4 mb-0 text-primary"><?=h($formatDA($total_credits))?></div>
    </div>
  </div>

  <?php if ($message): ?>
    <div class="alert alert-success"><?=h($message)?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert alert-danger"><?=h($error)?></div>
  <?php endif; ?>

  <div class="card mb-4">
    <div class="card-header bg-light">
      <strong>Ajouter un crédit</strong>
    </div>
    <div class="card-body">
      <form method="post" class="row g-3">
        <input type="hidden" name="action" value="add">
        <div class="col-md-4">
          <label class="form-label">Client</label>
          <input type="text" name="client_name" class="form-control" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">Contact</label>
          <input type="text" name="contact" class="form-control">
        </div>
        <div class="col-md-2">
          <label class="form-label">Montant</label>
          <input type="text" name="amount" class="form-control" placeholder="0.00" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">Date</label>
          <input type="date" name="credit_date" class="form-control" value="<?=h(date('Y-m-d'))?>">
        </div>
        <div class="col-12">
          <label class="form-label">Note</label>
          <textarea name="note" class="form-control" rows="2"></textarea>
        </div>
        <div class="col-12">
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Ajouter
          </button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header bg-secondary text-white">
      <strong>Liste des crédits</strong>
    </div>
    <div class="card-body p-0">
      <?php if (empty($credits)): ?>
        <div class="p-3 text-muted">Aucun crédit enregistré.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-striped mb-0">
            <thead class="table-light">
              <tr>
                <th>#</th>
                <th>Date</th>
                <th>Client</th>
                <th>Contact</th>
                <th class="text-end">Montant</th>
                <th>Note</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($credits as $c): ?>
                <tr>
                  <td><?=intval($c['id'])?></td>
                  <td><?=h($c['credit_date'])?></td>
                  <td><?=h($c['client_name'])?></td>
                  <td><?=h($c['contact'])?></td>
                  <td class="text-end text-primary"><strong><?=h($formatDA($c['amount']))?></strong></td>
                  <td><?=h($c['note'])?></td>
                  <td class="text-end">
                    <form method="post" class="d-inline" onsubmit="return confirm('Supprimer ce crédit ?');">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?=intval($c['id'])?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
