<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

// session_start();  <-- supprimé parce que config.php le fait déjà

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        $message = 'Remplis tous les champs';
    } else {
        $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            redirectTo('index.php');
        } else {
            $message = 'Identifiants incorrects';
        }
    }
}
require_once __DIR__ . '/../includes/header.php';
?>
<!-- reste du HTML -->
<div class="row justify-content-center">
  <div class="col-md-5">
    <h2>Connexion</h2>
    <?php if ($message): ?>
      <div class="alert alert-danger"><?=htmlspecialchars($message)?></div>
    <?php endif; ?>
    <form method="post">
      <div class="mb-3">
        <label class="form-label">Nom d'utilisateur</label>
        <input name="username" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Mot de passe</label>
        <input name="password" type="password" class="form-control" required>
      </div>
      <button class="btn btn-primary">Se connecter</button>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>