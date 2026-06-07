<?php
ini_set("display_errors", 1);
error_reporting(E_ALL);

// ============================================================
// config/app.php
// ClassHub - Application Bootstrap
// ============================================================

// Enforce HTTPS in production (comment out for localhost dev)
// if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
//     header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
//     exit;
// }

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', getenv('APP_DEBUG') ? '1' : '0');
ini_set('log_errors', '1');

// Session configuration
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', '1');
ini_set('session.gc_maxlifetime', SESSION_LIFETIME);

if (session_status() === PHP_SESSION_NONE) {
    session_name('CLASSHUB_SESSION');
    session_start();
}

// Simple class autoloader
spl_autoload_register(function (string $class): void {
    $paths = [
        __DIR__ . '/../src/controllers/' . $class . '.php',
        __DIR__ . '/../src/models/'      . $class . '.php',
        __DIR__ . '/../src/middleware/'  . $class . '.php',
        __DIR__ . '/../src/helpers/'     . $class . '.php',
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// Load helpers globally
require_once __DIR__ . '/../src/helpers/functions.php';
