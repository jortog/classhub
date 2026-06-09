<?php
// ============================================================
// src/models/AssignmentModel.php — ClassHub v2
// ============================================================

class AssignmentModel {

    public static function getForClassroom(int $classroomId): array {
        $stmt = db()->prepare('
            SELECT a.*, u.first_name, u.last_name
            FROM assignments a
            JOIN users u ON u.user_id=a.created_by
            WHERE a.classroom_id=? AND a.status != "Draft"
            ORDER BY a.deadline ASC
        ');
        $stmt->execute([$classroomId]);
        return $stmt->fetchAll();
    }

    public static function getAllForClassroom(int $classroomId): array {
        $stmt = db()->prepare('SELECT * FROM assignments WHERE classroom_id=? ORDER BY created_at DESC');
        $stmt->execute([$classroomId]);
        return $stmt->fetchAll();
    }

    public static function getById(int $id): array|false {
        $stmt = db()->prepare('SELECT * FROM assignments WHERE assignment_id=?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public static function create(array $data): int {
        $stmt = db()->prepare('
            INSERT INTO assignments (classroom_id,title,description,deadline,max_points,attachment,status,created_by)
            VALUES (?,?,?,?,?,?,?,?)
        ');
        $stmt->execute([
            $data['classroom_id'],
            $data['title'],
            $data['description'] ?? null,
            $data['deadline'],
            $data['max_points'] ?? 100,
            $data['attachment'] ?? null,
            $data['status'] ?? 'Published',
            $data['created_by'],
        ]);
        return (int)db()->lastInsertId();
    }

    public static function update(int $id, array $data): bool {
        $fields = []; $params = [];
        foreach (['title','description','deadline','max_points','attachment','status'] as $f) {
            if (isset($data[$f])) { $fields[] = "$f=?"; $params[] = $data[$f]; }
        }
        if (empty($fields)) return false;
        $params[] = $id;
        return db()->prepare('UPDATE assignments SET '.implode(',',$fields).' WHERE assignment_id=?')->execute($params);
    }

    public static function delete(int $id): bool {
        return db()->prepare('DELETE FROM assignments WHERE assignment_id=?')->execute([$id]);
    }

    public static function getSubmission(int $assignmentId, int $userId): array|false {
        $stmt = db()->prepare('SELECT * FROM submissions WHERE assignment_id=? AND user_id=?');
        $stmt->execute([$assignmentId, $userId]);
        return $stmt->fetch();
    }

    public static function getSubmissions(int $assignmentId): array {
        $stmt = db()->prepare('
            SELECT s.*, u.first_name, u.last_name, u.avatar
            FROM submissions s
            JOIN users u ON u.user_id=s.user_id
            WHERE s.assignment_id=?
            ORDER BY s.submission_date ASC
        ');
        $stmt->execute([$assignmentId]);
        return $stmt->fetchAll();
    }

    public static function upsertSubmission(int $assignmentId, int $userId, array $data): bool {
        $existing = self::getSubmission($assignmentId, $userId);
        $isLate   = isPastDeadline(self::getById($assignmentId)['deadline'] ?? '');
        $status   = $isLate ? 'Late' : 'Submitted';

        if ($existing) {
            return db()->prepare('
                UPDATE submissions SET file_path=?,original_name=?,status=?,submission_date=NOW()
                WHERE assignment_id=? AND user_id=?
            ')->execute([$data['file_path'], $data['original_name'], $status, $assignmentId, $userId]);
        }
        return db()->prepare('
            INSERT INTO submissions (assignment_id,user_id,file_path,original_name,status,submission_date)
            VALUES (?,?,?,?,?,NOW())
        ')->execute([$assignmentId, $userId, $data['file_path'], $data['original_name'], $status]);
    }

    public static function gradeSubmission(int $assignmentId, int $userId, float $grade, string $feedback = ''): bool {
        return db()->prepare('
            UPDATE submissions SET grade=?,feedback=?,status="Graded" WHERE assignment_id=? AND user_id=?
        ')->execute([$grade, $feedback, $assignmentId, $userId]);
    }

    public static function getUpcoming(int $userId, int $limit = 5): array {
        $stmt = db()->prepare('
            SELECT a.*, c.name AS classroom_name, c.color,
                   COALESCE(sub.status,"Pending") AS submission_status
            FROM assignments a
            JOIN classrooms c ON c.classroom_id=a.classroom_id
            JOIN classroom_members cm ON cm.classroom_id=a.classroom_id AND cm.user_id=?
            LEFT JOIN submissions sub ON sub.assignment_id=a.assignment_id AND sub.user_id=?
            WHERE a.status="Published" AND a.deadline > NOW()
              AND (sub.status IS NULL OR sub.status="Pending")
            ORDER BY a.deadline ASC
            LIMIT ?
        ');
        $stmt->execute([$userId, $userId, $limit]);
        return $stmt->fetchAll();
    }

    public static function getUserSubmissions(int $userId): array {
        $stmt = db()->prepare('
            SELECT s.*, a.title, a.deadline, a.max_points, c.classroom_id, c.name AS classroom_name, c.color
            FROM submissions s
            JOIN assignments a ON a.assignment_id=s.assignment_id
            JOIN classrooms c ON c.classroom_id=a.classroom_id
            WHERE s.user_id=?
            ORDER BY c.classroom_id, a.deadline
        ');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
}
