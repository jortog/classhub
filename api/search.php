<?php
// ============================================================
// api/search.php – Global search across subjects, assignments, announcements
// ============================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/models/UserModel.php';

AuthMiddleware::requireAuth();

$userId = $_SESSION['user_id'];
$role   = userRole();
$q      = trim($_GET['q'] ?? '');

if (strlen($q) < 2) {
    jsonResponse(['results' => [], 'total' => 0]);
}

$pdo    = Database::getInstance();
$search = '%' . $q . '%';
$results = [];

// ── Search subjects ────────────────────────────────────────
if ($role === 'Instructor') {
    $stmt = $pdo->prepare("
        SELECT 'subject' AS type, subject_id AS id, subject_code AS code, subject_name AS title, '' AS detail
        FROM subjects
        WHERE instructor_id = :uid AND (subject_code LIKE :q OR subject_name LIKE :q)
        LIMIT 5
    ");
} else {
    $stmt = $pdo->prepare("
        SELECT 'subject' AS type, s.subject_id AS id, s.subject_code AS code, s.subject_name AS title, '' AS detail
        FROM subjects s
        JOIN subject_enrollments se ON se.subject_id = s.subject_id AND se.user_id = :uid
        WHERE s.subject_code LIKE :q OR s.subject_name LIKE :q
        LIMIT 5
    ");
}
$stmt->execute([':uid' => $userId, ':q' => $search]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $results[] = ['type' => 'subject', 'id' => $row['id'], 'title' => $row['title'], 'subtitle' => $row['code'], 'url' => 'subjects.php?id=' . $row['id']];
}

// ── Search assignments ─────────────────────────────────────
if ($role === 'Instructor') {
    $stmt = $pdo->prepare("
        SELECT a.assignment_id, a.title, s.subject_code
        FROM assignments a
        JOIN subjects s ON s.subject_id = a.subject_id
        WHERE s.instructor_id = :uid AND a.title LIKE :q
        LIMIT 5
    ");
} else {
    $stmt = $pdo->prepare("
        SELECT a.assignment_id, a.title, s.subject_code
        FROM assignments a
        JOIN subjects s ON s.subject_id = a.subject_id
        JOIN subject_enrollments se ON se.subject_id = s.subject_id AND se.user_id = :uid
        WHERE a.title LIKE :q AND a.status != 'Draft'
        LIMIT 5
    ");
}
$stmt->execute([':uid' => $userId, ':q' => $search]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $results[] = ['type' => 'assignment', 'id' => $row['assignment_id'], 'title' => $row['title'], 'subtitle' => $row['subject_code'], 'url' => 'assignments.php?id=' . $row['assignment_id']];
}

// ── Search announcements ───────────────────────────────────
if ($role === 'Instructor') {
    $stmt = $pdo->prepare("
        SELECT a.announcement_id, a.title, s.subject_code
        FROM announcements a
        JOIN subjects s ON s.subject_id = a.subject_id
        WHERE a.posted_by = :uid AND (a.title LIKE :q OR a.content LIKE :q)
        LIMIT 5
    ");
} else {
    $stmt = $pdo->prepare("
        SELECT a.announcement_id, a.title, s.subject_code
        FROM announcements a
        JOIN subjects s ON s.subject_id = a.subject_id
        JOIN subject_enrollments se ON se.subject_id = s.subject_id AND se.user_id = :uid
        WHERE a.title LIKE :q OR a.content LIKE :q
        LIMIT 5
    ");
}
$stmt->execute([':uid' => $userId, ':q' => $search]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $results[] = ['type' => 'announcement', 'id' => $row['announcement_id'], 'title' => $row['title'], 'subtitle' => $row['subject_code'], 'url' => 'announcements.php'];
}

// ── Search groups (instructor only) ───────────────────────
if ($role === 'Instructor') {
    $stmt = $pdo->prepare("
        SELECT g.group_id, g.group_name, s.subject_code
        FROM groups g
        JOIN subjects s ON s.subject_id = g.subject_id
        WHERE s.instructor_id = :uid AND g.group_name LIKE :q
        LIMIT 4
    ");
    $stmt->execute([':uid' => $userId, ':q' => $search]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $results[] = ['type' => 'group', 'id' => $row['group_id'], 'title' => $row['group_name'], 'subtitle' => $row['subject_code'], 'url' => 'groups.php'];
    }
}

// Icons per type
$icons = ['subject' => 'bi-book', 'assignment' => 'bi-journal-text', 'announcement' => 'bi-megaphone', 'group' => 'bi-people'];
foreach ($results as &$r) {
    $r['icon'] = $icons[$r['type']] ?? 'bi-search';
}
unset($r);

jsonResponse(['results' => $results, 'total' => count($results), 'query' => $q]);
