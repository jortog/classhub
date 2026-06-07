<?php
// ============================================================
// api/notifications.php – Notification bell endpoint
// ============================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/models/UserModel.php';

AuthMiddleware::requireAuth();

$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? 'fetch';

if ($action === 'mark_read') {
    $body = json_decode(file_get_contents('php://input'), true) ?: [];
    requireCsrf();
    UserModel::markNotificationsRead($userId);
    jsonResponse(['success' => true]);
}

// Default: fetch notifications
$notifications = UserModel::getNotifications($userId, 15);
$unread        = UserModel::unreadNotificationCount($userId);

jsonResponse([
    'notifications' => $notifications,
    'unread'        => $unread,
]);
