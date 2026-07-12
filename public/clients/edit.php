<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id']) ? intval($_POST['id']) : 0);
if ($id <= 0) {
    // id invalide
    echo "Client introuvable.";
    exit;
}

$errors = [];

// Récupère le client existant
$stmt = $pdo->prepare('SELECT * FROM clients WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$client = $stmt->fetch();
if (!$client) {
    echo "Client introuvable.";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
  $created_at_input = trim($_POST['created_at'] ?? '');
  $created_at = null;
  if ($created_at_input !== '') {
    $t = strtotime($created_at_input);
    if ($t !== false) $created_at = date('Y-m-d H:i:s', $t);
  }

    if ($name === '') $errors[] = 'Nom requis';
    // simple validation email
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email invalide';

    if (empty($errors)) {
        if ($created_at !== null) {
          $stmt = $pdo->prepare('UPDATE clients SET name = ?, phone = ?, email = ?, address = ?, created_at = ? WHERE id = ?');
          $stmt->execute([$name, $phone, $email, $address, $created_at, $id]);
        } else {
          $stmt = $pdo->prepare('UPDATE clients SET name = ?, phone = ?, email = ?, address = ? WHERE id = ?');
          $stmt->execute([$name, $phone, $email, $address, $id]);
        }
        
        // Synchroniser le nom du client dans les interventions liées via les véhicules
        try {
            $syncStmt = $pdo->prepare('
                UPDATE interventions i
                JOIN vehicles v ON i.vehicle_id = v.id
                SET i.vehicle_client_name = ?
                WHERE v.client_id = ?
            ');
            $syncStmt->execute([$name, $id]);
        } catch (Exception $e) {
            // Ignorer les erreurs de synchronisation pour ne pas bloquer la mise à jour du client
        }
        
        redirectTo('clients/list.php');
    }
} else {
    // Pré-remplissage des valeurs (GET)
    $name = $client['name'];
    $phone = $client['phone'];
    $email = $client['email'];
    $address = $client['address'];
    $created_at = $client['created_at'] ?? '';
}

require_once __DIR__ . '/../../includes/header.php';
?>
<h2>Éditer client</h2>
<?php if($errors): ?>
  <div class="alert alert-danger">
    <?php foreach($errors as $e) echo "<div>" . htmlspecialchars($e) . "</div>"; ?>
  </div>
<?php endif; ?>
<form method="post">
  <input type="hidden" name="id" value="<?=intval($id)?>">
  <div class="mb-3">
    <label class="form-label">Nom</label>
    <input name="name" class="form-control" required value="<?=htmlspecialchars($name)?>">
  </div>
  <div class="mb-3">
    <label class="form-label">Téléphone</label>
    <input name="phone" class="form-control" value="<?=htmlspecialchars($phone)?>">
  </div>
  <div class="mb-3">
    <label class="form-label">Email</label>
    <input name="email" class="form-control" type="email" value="<?=htmlspecialchars($email)?>">
  </div>
  <div class="mb-3">
    <label class="form-label">Adresse</label>
    <textarea name="address" class="form-control"><?=htmlspecialchars($address)?></textarea>
  </div>
  <div class="mb-3">
    <label class="form-label">Date (création)</label>
    <input name="created_at" type="datetime-local" class="form-control" value="<?= $created_at ? date('Y-m-d\\TH:i', strtotime($created_at)) : '' ?>">
    <div class="form-text">Modifier la date de création si besoin.</div>
  </div>
  <button class="btn btn-success">Sauvegarder</button>
  <a class="btn btn-secondary" href="<?=htmlspecialchars(BASE_URL . 'clients/list.php')?>">Annuler</a>
</form>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>