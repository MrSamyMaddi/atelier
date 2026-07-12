<?php
// tools/add_compatible_vehicles_column.php
require_once __DIR__ . '/../includes/db.php';
try {
    $pdo->exec("ALTER TABLE parts ADD COLUMN compatible_vehicles LONGTEXT NULL AFTER quantity");
    echo "✓ Column 'compatible_vehicles' added to 'parts' table.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
