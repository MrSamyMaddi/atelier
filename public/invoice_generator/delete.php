<?php
require_once __DIR__.'/../../includes/auth.php';
require_once __DIR__.'/../../includes/db.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

try {
    $stmt = $pdo->prepare("DELETE FROM invoices WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: list.php?msg=deleted');
} catch (PDOException $e) {
    header('Location: list.php?error='.urlencode($e->getMessage()));
}
