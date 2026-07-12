<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: verification_kilometrage_list.php');
    exit;
}

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
if ($id <= 0) {
    header('Location: verification_kilometrage_list.php?deleted=0');
    exit;
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('DELETE FROM verifications_kilometrage WHERE id = :id');
    $stmt->execute([':id' => $id]);
    // remove any intervention linked to this verification
    try {
        $pdo->prepare('DELETE FROM interventions WHERE verification_id = ?')->execute([$id]);
    } catch (Exception $e) {
        // ignore
    }
    $pdo->commit();
    header('Location: verification_kilometrage_list.php?deleted=1');
    exit;
} catch (PDOException $e) {
    try { $pdo->rollBack(); } catch (Exception $ee) {}
    header('Location: verification_kilometrage_list.php?deleted=0');
    exit;
}
