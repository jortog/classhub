<?php
// api/search.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/models/UserModel.php';
AuthMiddleware::requireAuth();

$q      = trim($_GET['q'] ?? '');
$userId = currentUserId();
$results = [];

if (strlen($q) >= 2) {
    $like = '%' . $q . '%';

    // Classrooms
    $stmt = db()->prepare('
        SELECT c.classroom_id, c.name, c.subject_code FROM classrooms c
        JOIN classroom_members cm ON cm.classroom_id=c.classroom_id AND cm.user_id=?
        WHERE c.name LIKE ? OR c.subject_code LIKE ?
        LIMIT 4
    ');
    $stmt->execute([$userId, $like, $like]);
    foreach ($stmt->fetchAll() as $r) {
        $results[] = ['type'=>'classroom','title'=>$r['name'],'subtitle'=>$r['subject_code'] ?? 'Classroom','url'=>'classroom.php?id='.$r['classroom_id']];
    }

    // Assignments
    $stmt = db()->prepare('
        SELECT a.assignment_id, a.title, a.classroom_id, c.name AS classroom_name FROM assignments a
        JOIN classrooms c ON c.classroom_id=a.classroom_id
        JOIN classroom_members cm ON cm.classroom_id=a.classroom_id AND cm.user_id=?
        WHERE a.title LIKE ? AND a.status != "Draft"
        LIMIT 4
    ');
    $stmt->execute([$userId, $like]);
    foreach ($stmt->fetchAll() as $r) {
        $results[] = ['type'=>'assignment','title'=>$r['title'],'subtitle'=>$r['classroom_name'],'url'=>'classroom.php?id='.$r['classroom_id'].'&tab=assignments&view='.$r['assignment_id']];
    }

    // Announcements
    $stmt = db()->prepare('
        SELECT a.announcement_id, a.title, a.classroom_id, c.name AS classroom_name FROM announcements a
        JOIN classrooms c ON c.classroom_id=a.classroom_id
        JOIN classroom_members cm ON cm.classroom_id=a.classroom_id AND cm.user_id=?
        WHERE a.title LIKE ?
        LIMIT 3
    ');
    $stmt->execute([$userId, $like]);
    foreach ($stmt->fetchAll() as $r) {
        $results[] = ['type'=>'announcement','title'=>$r['title'],'subtitle'=>$r['classroom_name'],'url'=>'classroom.php?id='.$r['classroom_id'].'&tab=announcements'];
    }
}

jsonResponse(['success'=>true,'results'=>$results]);
