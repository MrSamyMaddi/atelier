<?php
// config.php - configuration principale
// Place ce dossier (atelier) dans C:\xampp\htdocs\atelier
// L'accès sera : http://localhost/atelier/public/...
session_start();

// Database settings - adapte si besoin
define('DB_HOST', 'localhost');
define('DB_NAME', 'atelier');
define('DB_USER', 'root');
define('DB_PASS', ''); // mot de passe mysql si configuré

// Calcule automatiquement BASE_URL jusqu'au dossier /public/
// Ex: si tu ouvres http://localhost/atelier/public/login.php -> BASE_URL = /atelier/public/
$script = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '/';
$pos = strpos($script, '/public/');
if ($pos !== false) {
    $base = substr($script, 0, $pos + strlen('/public/'));
    if ($base === '') $base = '/';
} else {
    // fallback : prend le dossier courant
    $base = rtrim(dirname($script), '/\\') . '/';
    if ($base === '') $base = '/';
}
define('BASE_URL', $base);

// DEBUG : décommentez si besoin de vérifier BASE_URL
// error_log('BASE_URL: ' . BASE_URL . ' SCRIPT_NAME: ' . $_SERVER['SCRIPT_NAME']);

// Options
ini_set('display_errors', 1);
error_reporting(E_ALL);