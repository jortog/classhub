<?php
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');

ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
require_once __DIR__ . '/database.php';

spl_autoload_register(function (string $class): void {
    $map = [
        'UserModel'        => __DIR__ . '/../src/models/UserModel.php',
        'ClassroomModel'   => __DIR__ . '/../src/models/ClassroomModel.php',
        'AssignmentModel'  => __DIR__ . '/../src/models/AssignmentModel.php',
        'AnnouncementModel'=> __DIR__ . '/../src/models/AnnouncementModel.php',
        'GroupModel'       => __DIR__ . '/../src/models/GroupModel.php',
        'SubmissionModel'  => __DIR__ . '/../src/models/SubmissionModel.php',
        'AuthMiddleware'   => __DIR__ . '/../src/middleware/AuthMiddleware.php',
    ];
    if (isset($map[$class])) require_once $map[$class];
});

require_once __DIR__ . '/../src/helpers/functions.php';


