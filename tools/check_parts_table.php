<?php
require_once __DIR__ . '/../includes/db.php';

echo "=== Structure de la table parts ===\n\n";
$stmt = $pdo->query('DESCRIBE parts');
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo str_pad($row['Field'], 25) . ' ' . str_pad($row['Type'], 35) . ' NULL:' . $row['Null'] . ' Default:' . $row['Default'] . "\n";
}
