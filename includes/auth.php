<?php
// auth.php - fonctions d'authentification
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        redirectTo('login.php');
    }
}

function current_user() {
    global $pdo;
    if (empty($_SESSION['user_id'])) return null;
    $stmt = $pdo->prepare('SELECT id, username, full_name, role FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Vérifie rôle admin
function require_admin() {
    $user = current_user();
    if (!$user || $user['role'] !== 'admin') {
        http_response_code(403);
        echo "Accès refusé.";
        exit;
    }
}