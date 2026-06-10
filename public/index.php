<?php
// index.php - root redirect
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
if (isLoggedIn()) redirect(APP_URL . '/dashboard.php');
else redirect(APP_URL . '/login.php');
