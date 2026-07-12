<?php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_login();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id > 0) {
    // Supprime la catégorie puis met à NULL les expenses liées (pour garder l'historique)
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('UPDATE expenses SET category_id = NULL WHERE category_id = ?');
    $stmt->execute([$id]);
    $stmt2 = $pdo->prepare('DELETE FROM expenses_categories WHERE id = ?');
    $stmt2->execute([$id]);
    $pdo->commit();
}
redirectTo('expenses/categories/list.php');