<?php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_login();

$stmt = $pdo->query('SELECT * FROM intervention_categories ORDER BY name');
$categories = $stmt->fetchAll();

require_once __DIR__ . '/../../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="m-0">Catégories d'intervention</h2>
  <div><a href="<?=h(BASE_URL . 'interventions/categories/create.php')?>" class="btn btn-sm btn-primary">Ajouter catégorie</a></div>
</div>

<table class="table table-striped">
  <thead><tr><th>#</th><th>Nom</th><th>Créé le</th><th></th></tr></thead>
  <tbody>
    <?php if (empty($categories)): ?>
      <tr><td colspan="4" class="text-center text-muted">Aucune catégorie.</td></tr>
    <?php else: foreach($categories as $c): ?>
      <tr>
        <td><?=intval($c['id'])?></td>
        <td><?=h($c['name'])?></td>
        <td><?=h($c['created_at'])?></td>
        <td>
          <a class="btn btn-sm btn-danger" href="<?=h(BASE_URL . 'interventions/categories/delete.php?id=' . intval($c['id']))?>" onclick="return confirm('Supprimer cette catégorie ? Les interventions conserveront la valeur NULL.')">Suppr</a>
        </td>
      </tr>
    <?php endforeach; endif; ?>
  </tbody>
</table>
<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>