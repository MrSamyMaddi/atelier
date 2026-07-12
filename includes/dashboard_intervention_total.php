<?php
// Affiche un widget "Total reçu - interventions"
// Inclure ce fichier dans la page dashboard (ex: public/index.php)

// Assure que $pdo est disponible (si tu inclus le fichier après includes/db.php)
if (!isset($pdo)) {
    require_once __DIR__ . '/../includes/db.php';
}

// Requête : total global, aujourd'hui, ce mois (utilise start_date comme date d'intervention)
try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total),0) AS total_received_all FROM interventions");
    $stmt->execute();
    $total_received_all = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM interventions WHERE DATE(start_date) = CURDATE()");
    $stmt->execute();
    $total_received_today = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM interventions WHERE YEAR(start_date) = YEAR(CURDATE()) AND MONTH(start_date) = MONTH(CURDATE())");
    $stmt->execute();
    $total_received_month = (float)$stmt->fetchColumn();
} catch (Exception $e) {
    // En cas d'erreur, valeurs à 0
    $total_received_all = $total_received_today = $total_received_month = 0.0;
}

// Format FR
function _fmt_currency($n) {
    return number_format((float)$n, 2, ',', ' ');
}
?>

<div class="card mb-3">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <h6 class="card-subtitle mb-1 text-muted">Total reçu (Interventions)</h6>
        <h3 class="card-title mb-0"><?= htmlspecialchars(_fmt_currency($total_received_all)) ?> DA</h3>
      </div>
      <div class="text-end">
        <small class="text-muted">Aujourd'hui</small><br>
        <strong><?= htmlspecialchars(_fmt_currency($total_received_today)) ?> DA</strong>
        <br>
        <small class="text-muted">Ce mois</small><br>
        <strong><?= htmlspecialchars(_fmt_currency($total_received_month)) ?> DA</strong>
      </div>
    </div>
  </div>
</div>