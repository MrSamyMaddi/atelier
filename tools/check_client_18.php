<?php
require_once __DIR__ . '/../includes/db.php';

// Vérifier le client avec ID 18
echo "=== CLIENT ID 18 ===\n";
$stmt = $pdo->query("SELECT * FROM clients WHERE id = 18");
$client = $stmt->fetch(PDO::FETCH_ASSOC);

if ($client) {
    print_r($client);
} else {
    echo "Client avec ID 18 n'existe pas dans la table clients!\n";
}

echo "\n=== TOUS LES CLIENTS ===\n";
$stmt2 = $pdo->query("SELECT id, name, phone FROM clients ORDER BY id DESC LIMIT 10");
$clients = $stmt2->fetchAll(PDO::FETCH_ASSOC);
foreach ($clients as $c) {
    echo "ID: " . $c['id'] . " - Nom: " . $c['name'] . " - Tel: " . ($c['phone'] ?? 'N/A') . "\n";
}
