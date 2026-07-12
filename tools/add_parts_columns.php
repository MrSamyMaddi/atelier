<?php
// tools/add_parts_columns.php
// Ajoute les colonnes manquantes pour la table `parts` : provenance, stockage, code_oem, stock, purchase_price, sale_price
require_once __DIR__ . '/../includes/db.php';

$table = 'parts';
$columns = [
    'provenance' => "VARCHAR(255) DEFAULT NULL",
    'stockage' => "VARCHAR(255) DEFAULT NULL",
    'code_oem' => "VARCHAR(100) DEFAULT NULL",
    'stock' => "INT DEFAULT 0",
    'purchase_price' => "DECIMAL(12,2) DEFAULT NULL",
    'sale_price' => "DECIMAL(12,2) DEFAULT NULL",
];

function colExists($pdo, $table, $col) {
    $st = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $st->execute([DB_NAME, $table, $col]);
    return $st->fetchColumn() > 0;
}

foreach ($columns as $col => $def) {
    echo "Checking column: $col... ";
    if (colExists($pdo, $table, $col)) {
        echo "exists\n";
        continue;
    }
    try {
        $sql = "ALTER TABLE `$table` ADD COLUMN `$col` $def";
        $pdo->exec($sql);
        echo "added\n";
    } catch (Exception $e) {
        echo "failed: " . $e->getMessage() . "\n";
    }
}

echo "Done.\n";
