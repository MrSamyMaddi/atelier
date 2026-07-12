<?php
require_once __DIR__.'/../../includes/auth.php';
require_once __DIR__.'/../../includes/header.php';
require_once __DIR__.'/../../includes/db.php';

// Récupérer toutes les factures
try {
    $stmt = $pdo->query("SELECT * FROM invoices ORDER BY created_at DESC");
    $invoices = $stmt->fetchAll();
} catch (PDOException $e) {
    $invoices = [];
    $error = "Erreur lors de la récupération des factures: " . $e->getMessage();
}
?>
<div class="container mt-4">
  <h2>Liste des factures</h2>
  
  <?php if(isset($error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>

  <div class="mb-3">
    <a href="index.php" class="btn btn-primary">Créer une nouvelle facture</a>
  </div>

  <?php if(empty($invoices)): ?>
    <p>Aucune facture trouvée.</p>
  <?php else: ?>
    <table class="table table-striped table-hover">
      <thead>
        <tr>
          <th>Numéro</th>
          <th>Client</th>
          <th>Date</th>
          <th>Total (DA)</th>
          <th>Design</th>
          <th>Créée le</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach($invoices as $inv): ?>
        <tr>
          <td><?php echo htmlspecialchars($inv['invoice_number']); ?></td>
          <td><?php echo htmlspecialchars($inv['client_name']); ?></td>
          <td><?php echo htmlspecialchars($inv['invoice_date']); ?></td>
          <td><?php echo number_format($inv['total'], 2); ?></td>
          <td><?php echo htmlspecialchars($inv['design_template'] ?? 'défaut'); ?></td>
          <td><?php echo date('d/m/Y H:i', strtotime($inv['created_at'])); ?></td>
          <td>
            <a href="view.php?id=<?php echo $inv['id']; ?>" class="btn btn-sm btn-info">Voir</a>
            <a href="edit.php?id=<?php echo $inv['id']; ?>" class="btn btn-sm btn-warning">Modifier</a>
            <a href="delete.php?id=<?php echo $inv['id']; ?>" onclick="return confirm('Êtes-vous sûr?')" class="btn btn-sm btn-danger">Supprimer</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__.'/../../includes/footer.php'; ?>
