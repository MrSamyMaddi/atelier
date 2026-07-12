<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) redirectTo('parts/list.php');

// attempt delete
$d = $pdo->prepare('DELETE FROM parts WHERE id = ?');
$d->execute([$id]);
redirectTo('parts/list.php');
