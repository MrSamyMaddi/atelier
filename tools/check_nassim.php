<?php
require_once __DIR__ . '/../includes/db.php';

// Rechercher le client dans les reprogrammations
$stmt = $pdo->query("SELECT * FROM reprogrammations WHERE client_name LIKE '%Nassim%' OR client_name LIKE '%Statham%'");
$reprog = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "=== REPROGRAMMATIONS ===\n";
if (empty($reprog)) {
    echo "Aucune reprogrammation trouvée.\n";
} else {
    foreach ($reprog as $r) {
        echo "ID: " . $r['id'] . "\n";
        echo "Client: " . $r['client_name'] . "\n";
        echo "Téléphone: " . ($r['client_phone'] ?? 'N/A') . "\n";
        echo "Vehicle ID: " . ($r['vehicle_id'] ?? 'N/A') . "\n";
        echo "---\n";
    }
}

// Rechercher dans la table clients
$stmt2 = $pdo->query("SELECT * FROM clients WHERE name LIKE '%Nassim%' OR name LIKE '%Statham%'");
$clients = $stmt2->fetchAll(PDO::FETCH_ASSOC);

echo "\n=== CLIENTS ===\n";
if (empty($clients)) {
    echo "Aucun client trouvé dans la table clients.\n";
} else {
    foreach ($clients as $c) {
        echo "ID: " . $c['id'] . "\n";
        echo "Nom: " . $c['name'] . "\n";
        echo "Téléphone: " . ($c['phone'] ?? 'N/A') . "\n";
        echo "---\n";
    }
}
