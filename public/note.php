<?php
// public/note.php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

// Create table if not exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS notes (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(191) NOT NULL,
        content TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX(created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {
    // Ignore creation errors
}

$success = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if ($title === '' || $content === '') {
        $error = 'Veuillez remplir le titre et la note.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO notes (title, content) VALUES (?, ?)');
            $stmt->execute([$title, $content]);
            $success = 'Note ajoutée avec succès.';
        } catch (Exception $e) {
            $error = 'Erreur lors de l\'enregistrement de la note.';
        }
    }
}

// Fetch recent notes
$notes = [];
try {
    $stmt = $pdo->query('SELECT id, title, content, created_at FROM notes ORDER BY created_at DESC, id DESC LIMIT 100');
    $notes = $stmt->fetchAll();
} catch (Exception $e) {
    $notes = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="bi bi-journal-text"></i> Notes</h1>
    <a href="<?=h(BASE_URL . 'index.php')?>" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-arrow-left"></i> Retour tableau de bord
    </a>
  </div>

  <?php if ($success): ?>
    <div class="alert alert-success"><i class="bi bi-check-circle"></i> <?=h($success)?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> <?=h($error)?></div>
  <?php endif; ?>

  <div class="card mb-4">
    <div class="card-header bg-primary text-white">
      <i class="bi bi-plus-circle"></i> Ajouter une note
    </div>
    <div class="card-body">
      <form method="post">
        <div class="mb-3">
          <label for="title" class="form-label">Titre</label>
          <input type="text" id="title" name="title" class="form-control" maxlength="191" required>
        </div>
        <div class="mb-3">
          <label for="content" class="form-label">Note</label>
          <textarea id="content" name="content" class="form-control" rows="5" required></textarea>
        </div>
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-save"></i> Enregistrer
        </button>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header bg-light">
      <i class="bi bi-list-ul"></i> Notes récentes
    </div>
    <div class="card-body">
      <?php if (empty($notes)): ?>
        <div class="text-muted"><i class="bi bi-info-circle"></i> Aucune note.</div>
      <?php else: ?>
        <div class="list-group">
          <?php foreach ($notes as $n): ?>
            <div class="list-group-item">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <h6 class="mb-1"><i class="bi bi-sticky"></i> <?=h($n['title'])?></h6>
                  <div class="text-muted small mb-2"><?=h($n['created_at'])?></div>
                  <div><?=nl2br(h($n['content']))?></div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
