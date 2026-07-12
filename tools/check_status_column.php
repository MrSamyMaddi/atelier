<?php
require_once __DIR__ . '/../includes/db.php';

echo "=== Vérification de la colonne status ===\n\n";

// Check if status column exists
$stmt = $pdo->query('DESCRIBE interventions');
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statusExists = false;
foreach ($columns as $col) {
    if ($col['Field'] === 'status') {
        $statusExists = true;
        echo "✓ Colonne 'status' trouvée:\n";
        print_r($col);
    }
}

if (!$statusExists) {
    echo "✗ La colonne 'status' n'existe pas!\n";
    echo "\nAjout de la colonne status...\n";
    $pdo->exec("ALTER TABLE interventions ADD COLUMN status VARCHAR(20) DEFAULT 'pending' AFTER id");
    echo "✓ Colonne ajoutée avec succès!\n";
}

// Check current values
echo "\n=== Valeurs actuelles du statut ===\n";
$stmt = $pdo->query("SELECT id, status FROM interventions LIMIT 10");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $row) {
    echo "ID {$row['id']}: status = '{$row['status']}'\n";
}

echo "\nDone!\n";
