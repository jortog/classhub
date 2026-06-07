<?php
// ============================================================
// config/database.php
// ClassHub - Database Configuration
// ============================================================

define('DB_HOST',     getenv('DB_HOST')     ?: 'localhost');
define('DB_NAME',     getenv('DB_NAME')     ?: 'classhub');
define('DB_USER',     getenv('DB_USER')     ?: 'root');
define('DB_PASS',     getenv('DB_PASS')     ?: '');
define('DB_CHARSET',  'utf8mb4');

define('APP_NAME',    'ClassHub');
define('APP_URL',     getenv('APP_URL') ?: 'http://localhost/classhub');
define('APP_VERSION', '1.0.0');

define('UPLOAD_DIR',  __DIR__ . '/../assets/uploads/');
define('UPLOAD_ASSIGNMENTS', __DIR__ . '/../assets/uploads/assignments/');
define('UPLOAD_AVATARS',     __DIR__ . '/../assets/uploads/avatars/');
define('UPLOAD_MAX_SIZE', 10 * 1024 * 1024); // 10 MB
define('ALLOWED_EXTENSIONS', ['pdf','doc','docx','zip','rar','png','jpg','jpeg','txt']);

define('SESSION_LIFETIME', 3600); // 1 hour

/**
 * Returns a singleton PDO connection.
 *
 * @return PDO
 * @throws RuntimeException on connection failure
 */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log error safely without exposing credentials
            error_log('ClassHub DB Error: ' . $e->getMessage());
            throw new RuntimeException('Database connection failed. Please try again later.');
        }
    }
    return $pdo;
}
