<?php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_login();

$stmt = $pdo->query('SELECT * FROM expenses_categories ORDER BY name');
$categories = $stmt->fetchAll();

require_once __DIR__ . '/../../../includes/header.php';
?>

<style>
.page-header {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  border-radius: 15px;
  padding: 25px;
  margin-bottom: 25px;
  box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
}

.table-container {
  background: white;
  border-radius: 15px;
  padding: 20px;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
}

.table thead {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
}

.table thead th {
  border: none;
  padding: 15px;
  font-weight: 600;
  text-transform: uppercase;
  font-size: 0.85rem;
  letter-spacing: 0.5px;
}

.table tbody tr {
  transition: all 0.3s ease;
}

.table tbody tr:hover {
  background-color: #f8f9fa;
  transform: translateX(5px);
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
}

.table tbody td {
  padding: 15px;
  vertical-align: middle;
}

.btn-action {
  border-radius: 8px;
  padding: 6px 15px;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-action:hover {
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
}

.badge-category {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  padding: 8px 15px;
  border-radius: 20px;
  font-weight: bold;
  font-size: 1rem;
}
</style>

<div class="page-header">
  <div class="d-flex justify-content-between align-items-center">
    <div>
      <h2 class="m-0"><i class="bi bi-tags"></i> Catégories de Dépenses</h2>
      <p class="m-0 mt-2" style="opacity: 0.9;">Gérez les catégories de vos dépenses</p>
    </div>
    <div>
      <a href="<?=h(BASE_URL . 'expenses/list.php')?>" class="btn btn-outline-light btn-action me-2">
        <i class="bi bi-arrow-left"></i> Retour
      </a>
      <a href="<?=h(BASE_URL . 'expenses/categories/create.php')?>" class="btn btn-light btn-action">
        <i class="bi bi-plus-circle"></i> Nouvelle Catégorie
      </a>
    </div>
  </div>
</div>

<div class="table-container">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="m-0"><i class="bi bi-list-ul"></i> Liste des Catégories</h5>
    <div class="text-muted">
      <i class="bi bi-filter-circle"></i> <?=count($categories)?> catégorie(s)
    </div>
  </div>
  
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>#</th>
          <th>Nom de la catégorie</th>
          <th>Date de création</th>
          <th class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($categories)): ?>
          <tr>
            <td colspan="4" class="text-center text-muted py-5">
              <i class="bi bi-inbox" style="font-size: 3rem; opacity: 0.3;"></i>
              <p class="mt-3">Aucune catégorie enregistrée.</p>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach($categories as $c): ?>
          <tr>
            <td><strong><?=intval($c['id'])?></strong></td>
            <td>
              <span class="badge-category">
                <i class="bi bi-tag"></i> <?=h($c['name'])?>
              </span>
            </td>
            <td>
              <small class="text-muted">
                <i class="bi bi-clock"></i> 
                <?=date('d/m/Y H:i', strtotime($c['created_at']))?>
              </small>
            </td>
            <td class="text-center">
              <button class="btn btn-sm btn-warning btn-action me-1" 
                      onclick="editCategory(<?=intval($c['id'])?>)"
                      title="Modifier">
                <i class="bi bi-pencil"></i>
              </button>
              <a class="btn btn-sm btn-danger btn-action" 
                 href="<?=h(BASE_URL . 'expenses/categories/delete.php?id=' . intval($c['id']))?>" 
                 onclick="return confirm('Supprimer cette catégorie ? Cela n\'effacera pas les dépenses déjà enregistrées.')"
                 title="Supprimer">
                <i class="bi bi-trash"></i>
              </a>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal de modification -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 15px; border: none; overflow: hidden;">
      <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
        <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Modifier la Catégorie</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="editForm">
        <div class="modal-body" style="padding: 25px;">
          <input type="hidden" id="edit_id" name="id">
          
          <div class="mb-3">
            <label class="form-label fw-bold">
              <i class="bi bi-tag"></i> Nom de la catégorie *
            </label>
            <input type="text" class="form-control form-control-lg" id="edit_name" name="name" required 
                   placeholder="Ex: Carburant, Loyer, Fournitures..." maxlength="100">
            <small class="text-muted">Ce nom sera utilisé pour classifier vos dépenses</small>
          </div>
          
          <div id="editMessage"></div>
        </div>
        <div class="modal-footer" style="border: none; padding: 20px 25px;">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="bi bi-x-circle"></i> Annuler
          </button>
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-circle"></i> Enregistrer
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Stocker les données des catégories pour modification rapide
const categoriesData = <?=json_encode($categories)?>;

function editCategory(id) {
  const category = categoriesData.find(c => c.id == id);
  if (!category) {
    alert('Catégorie introuvable');
    return;
  }
  
  // Remplir le formulaire
  document.getElementById('edit_id').value = category.id;
  document.getElementById('edit_name').value = category.name;
  
  // Réinitialiser le message
  document.getElementById('editMessage').innerHTML = '';
  
  // Ouvrir le modal
  const modal = new bootstrap.Modal(document.getElementById('editModal'));
  modal.show();
}

document.getElementById('editForm').addEventListener('submit', function(e) {
  e.preventDefault();
  
  const formData = new FormData(this);
  const submitBtn = this.querySelector('button[type="submit"]');
  const messageDiv = document.getElementById('editMessage');
  
  // Désactiver le bouton
  submitBtn.disabled = true;
  submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Enregistrement...';
  
  fetch('<?=BASE_URL?>expenses/categories/ajax_update.php', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      // Afficher le message de succès
      messageDiv.innerHTML = `
        <div class="alert alert-success">
          <i class="bi bi-check-circle"></i> ${data.message}
        </div>
      `;
      
      // Recharger la page après 1 seconde
      setTimeout(() => {
        location.reload();
      }, 1000);
    } else {
      // Afficher l'erreur
      messageDiv.innerHTML = `
        <div class="alert alert-danger">
          <i class="bi bi-exclamation-triangle"></i> ${data.message}
        </div>
      `;
      submitBtn.disabled = false;
      submitBtn.innerHTML = '<i class="bi bi-check-circle"></i> Enregistrer';
    }
  })
  .catch(error => {
    messageDiv.innerHTML = `
      <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle"></i> Erreur de connexion
      </div>
    `;
    submitBtn.disabled = false;
    submitBtn.innerHTML = '<i class="bi bi-check-circle"></i> Enregistrer';
  });
});
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>