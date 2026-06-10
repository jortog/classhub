<?php
// ============================================================
// config/database.php — ClassHub v2
// ============================================================

define('DB_HOST',    getenv('DB_HOST') ?: 'localhost');
define('DB_NAME',    getenv('DB_NAME') ?: 'classhub');
define('DB_USER',    getenv('DB_USER') ?: 'root');
define('DB_PASS',    getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME',    'ClassHub');
define('APP_URL',     getenv('APP_URL') ?: 'http://localhost/classhub');
define('APP_VERSION', '2.0.0');

define('BASE_PATH',   dirname(__DIR__));
define('PUBLIC_PATH', BASE_PATH . '/public');

define('UPLOAD_DIR',         PUBLIC_PATH . '/assets/uploads/');
define('UPLOAD_ASSIGNMENTS', UPLOAD_DIR . 'assignments/');
define('UPLOAD_AVATARS',     UPLOAD_DIR . 'avatars/');
define('UPLOAD_MAX_SIZE',    10 * 1024 * 1024);
define('ALLOWED_EXTENSIONS', ['pdf','doc','docx','zip','rar','png','jpg','jpeg','jfif','webp','txt','pptx','xlsx']);
define('AVATAR_EXTENSIONS',  ['jpg','jpeg','jfif','png','webp']);

define('SESSION_LIFETIME', 3600);

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            error_log('ClassHub DB: ' . $e->getMessage());
            throw new RuntimeException('Database connection failed.');
        }
    }
    return $pdo;
}
