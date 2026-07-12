<?php
// Test rapide pour vérifier le rendu
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Test</title></head><body>";
echo "<h1>Test de rendu</h1>";
echo "<p>BASE_URL = " . BASE_URL . "</p>";

// Tester si la recherche client fonctionne
$search = 'Nassim';
try {
    $stmt = $pdo->prepare("
        SELECT 
            c.id,
            c.name,
            c.phone
        FROM clients c
        WHERE c.name LIKE :search
        LIMIT 5
    ");
    $stmt->execute([':search' => "%$search%"]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>Résultats SQL directs pour 'Nassim':</h2>";
    echo "<pre>" . print_r($results, true) . "</pre>";
} catch (Exception $e) {
    echo "<p style='color:red'>Erreur: " . $e->getMessage() . "</p>";
}

// Tester l'input HTML
?>
<h2>Test input HTML:</h2>
<input type="text" id="client-search" class="form-control" placeholder="Test" value="TestValue">
<div id="client-search-results">Div résultats</div>

<script>
console.log('Script chargé');
const input = document.getElementById('client-search');
console.log('Input trouvé?', input);
if (input) {
    console.log('Valeur input:', input.value);
    input.addEventListener('input', function() {
        console.log('Event déclenché! Valeur:', this.value);
    });
}
</script>
</body></html>
