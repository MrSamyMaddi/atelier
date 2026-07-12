<?php
require_once __DIR__ . '/../includes/db.php';

// Voir la structure de la table reprogrammations
echo "=== STRUCTURE TABLE REPROGRAMMATIONS ===\n";
$stmt = $pdo->query("DESCRIBE reprogrammations");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($columns as $col) {
    echo $col['Field'] . " (" . $col['Type'] . ")\n";
}

echo "\n=== QUELQUES LIGNES DE REPROGRAMMATIONS ===\n";
$stmt = $pdo->query("SELECT * FROM reprogrammations LIMIT 5");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    print_r($r);
    echo "---\n";
}
