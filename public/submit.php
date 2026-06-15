<?php
require_once __DIR__ . '/../config/app.php';
AuthMiddleware::requireAuth();

$userId = currentUserId();

$assignmentId = (int)($_POST['assignment_id'] ?? 0);
$classroomId  = (int)($_POST['classroom_id'] ?? 0);

if (!$assignmentId || !$classroomId) {
    redirect(APP_URL . '/dashboard.php');
}

if (!ClassroomModel::isMember($classroomId, $userId)) {
    redirect(APP_URL . '/dashboard.php');
}

$backUrl = APP_URL . '/classroom.php?id=' . $classroomId . '&tab=assignments&view=' . $assignmentId;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    redirect($backUrl);
}

if (empty($_FILES['submission']) || $_FILES['submission']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['flash'] = 'No file selected or upload failed.';
    redirect($backUrl);
}

$file = $_FILES['submission'];

if ($file['size'] > 20 * 1024 * 1024) {
    $_SESSION['flash'] = 'File too large (max 20MB).';
    redirect($backUrl);
}

$allowed = ['zip','pdf','doc','docx','png','jpg','jpeg','ppt','pptx','txt','rar'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, $allowed)) {
    $_SESSION['flash'] = 'File type not allowed. Allowed: ' . implode(', ', $allowed);
    redirect($backUrl);
}

$uploadDir = PUBLIC_PATH . '/uploads/submissions';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

$safeName = 'sub_' . $assignmentId . '_' . $userId . '_' . time() . '.' . $ext;
$destPath = $uploadDir . '/' . $safeName;

if (!move_uploaded_file($file['tmp_name'], $destPath)) {
    $_SESSION['flash'] = 'Could not save the file. Try again.';
    redirect($backUrl);
}

$relPath = 'uploads/submissions/' . $safeName;
SubmissionModel::submit($assignmentId, $userId, $relPath);

$_SESSION['flash'] = 'File submitted successfully!';
redirect($backUrl);
