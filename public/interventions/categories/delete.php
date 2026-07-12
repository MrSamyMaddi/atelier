<?php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_login();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id > 0) {
    $pdo->beginTransaction();
    // Met à NULL les category_id liés (garder l'historique)
    $stmt = $pdo->prepare('UPDATE interventions SET category_id = NULL WHERE category_id = ?');
    $stmt->execute([$id]);
    $stmt2 = $pdo->prepare('DELETE FROM intervention_categories WHERE id = ?');
    $stmt2->execute([$id]);
    $pdo->commit();
}
redirectTo('interventions/categories/list.php');