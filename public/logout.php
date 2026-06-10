<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
session_destroy();
setcookie(session_name(), '', time()-3600, '/');
header('Location: ' . APP_URL . '/login.php');
exit;
