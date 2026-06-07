<?php
// ============================================================
// api/upcoming.php – Upcoming assignments for right-panel widget
// ============================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/models/UserModel.php';
require_once __DIR__ . '/../src/models/AssignmentModel.php';

AuthMiddleware::requireAuth();

$userId = $_SESSION['user_id'];
$role   = userRole();

$upcoming = AssignmentModel::getUpcoming($userId, $role, 5);

// Format for frontend
$formatted = array_map(function($a) {
    $deadline = new DateTime($a['deadline']);
    $now      = new DateTime();
    $diff     = $now->diff($deadline);
    $daysLeft = (int)$diff->format('%r%a'); // negative = past

    if ($daysLeft < 0) {
        $label = 'Overdue';
        $cls   = 'late';
    } elseif ($daysLeft === 0) {
        $label = 'Due today';
        $cls   = 'late';
    } elseif ($daysLeft === 1) {
        $label = 'Due tomorrow';
        $cls   = 'pending';
    } else {
        $label = 'Due in ' . $daysLeft . 'd';
        $cls   = 'pending';
    }

    return [
        'id'            => $a['assignment_id'],
        'title'         => $a['title'],
        'subject_code'  => $a['subject_code'],
        'subject_name'  => $a['subject_name'],
        'deadline'      => $a['deadline'],
        'deadline_fmt'  => (new DateTime($a['deadline']))->format('M j, g:ia'),
        'days_label'    => $label,
        'days_class'    => $cls,
        'max_points'    => $a['max_points'],
        'is_submitted'  => (bool)($a['is_submitted'] ?? false),
    ];
}, $upcoming);

jsonResponse(['upcoming' => $formatted, 'count' => count($formatted)]);
