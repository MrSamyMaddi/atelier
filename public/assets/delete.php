<?php
// public/assets/delete.php - Suppression d'un actif
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: list.php');
    exit;
}

$stmt = $pdo->prepare("DELETE FROM assets WHERE id = ?");
$stmt->execute([$id]);

header('Location: list.php?deleted=1');
exit;
