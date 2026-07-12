<?php
// includes/date_filter.php
require_once __DIR__ . '/config.php';

// Retourne le start/end depuis GET (valeurs YYYY-MM-DD) en nettoyant l'entrée
function getDateRangeFromRequest(): array {
    $sd = trim($_GET['start_date'] ?? '');
    $ed = trim($_GET['end_date'] ?? '');
    // Basic validation: only keep YYYY-MM-DD pattern
    if ($sd !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sd)) $sd = '';
    if ($ed !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ed)) $ed = '';
    return [$sd, $ed];
}

// Détecte une colonne date utilisable dans une table
function findDateColumn(PDO $pdo, string $table): ?string {
    $candidates = ['date','created_at','start_date','created','date_added'];
    foreach ($candidates as $col) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $stmt->execute([DB_NAME, $table, $col]);
        if ($stmt->fetchColumn() > 0) return $col;
    }
    return null;
}

// Rend le formulaire de filtre de dates (simple)
function renderDateFilterForm(string $start = '', string $end = ''): void {
    ?>
    <form class="row g-2 align-items-center mb-3" method="get" action="">
      <div class="col-auto">
        <label class="form-label small mb-0" for="start_date">Début</label>
        <input type="date" id="start_date" name="start_date" class="form-control" value="<?=htmlspecialchars($start)?>">
      </div>
      <div class="col-auto">
        <label class="form-label small mb-0" for="end_date">Fin</label>
        <input type="date" id="end_date" name="end_date" class="form-control" value="<?=htmlspecialchars($end)?>">
      </div>
      <div class="col-auto">
        <label class="form-label small mb-0">&nbsp;</label>
        <div>
          <button type="submit" class="btn btn-primary">Appliquer</button>
          <a href="" class="btn btn-outline-secondary">Réinitialiser</a>
          <a href="?start_date=<?=date('Y-m-01')?>&end_date=<?=date('Y-m-t')?>" class="btn btn-sm btn-link">Ce mois</a>
        </div>
      </div>
    </form>
    <?php
}

?>
