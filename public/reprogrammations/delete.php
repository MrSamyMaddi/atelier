<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    redirectTo('reprogrammations/list.php');
}

// Supprimer la reprogrammation
try {
    $stmt = $pdo->prepare('DELETE FROM reprogrammations WHERE id = ?');
    $stmt->execute([$id]);
    redirectTo('reprogrammations/list.php?deleted=1');
} catch (PDOException $e) {
    redirectTo('reprogrammations/list.php?error=' . urlencode($e->getMessage()));
}
