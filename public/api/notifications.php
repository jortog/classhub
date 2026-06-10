<?php
// api/notifications.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/models/UserModel.php';
AuthMiddleware::requireAuth();

$userId = currentUserId();
$body   = json_decode(file_get_contents('php://input'), true) ?: [];

if (($body['action'] ?? '') === 'mark_read') {
    requireCsrf();
    UserModel::markNotificationsRead($userId);
    jsonResponse(['success'=>true]);
}

$notifs = UserModel::getNotifications($userId, 15);
foreach ($notifs as &$n) {
    $n['created_at'] = timeAgo($n['created_at']);
}
jsonResponse([
    'success'       => true,
    'unread'        => UserModel::unreadNotifications($userId),
    'notifications' => $notifs,
]);
