<?php
// ============================================================
// src/models/AssignmentModel.php - ClassHub v2
// Assignments behave like a shared to-do list. Each member can
// mark an assignment done or not done — there is no grading and
// no file submission.
// ============================================================

class AssignmentModel {

    private static function selectFields(): string {
        return '
            a.*,
            cc.subject_code,
            cc.description AS course_name,
            cs.term_name
        ';
    }

    public static function getForClassroom(int $classroomId, int $semesterId = 0): array {
        $where = ['a.classroom_id=?', 'a.status != "Draft"'];
        $params = [$classroomId];
        if ($semesterId > 0) {
            $where[] = '(a.semester_id=? OR a.semester_id IS NULL)';
            $params[] = $semesterId;
        }

        $stmt = db()->prepare('
            SELECT ' . self::selectFields() . ', u.first_name, u.last_name,
                   (SELECT COUNT(*) FROM assignment_completions ac WHERE ac.assignment_id=a.assignment_id) AS done_count
            FROM assignments a
            JOIN users u ON u.user_id=a.created_by
            LEFT JOIN classroom_courses cc ON cc.course_id=a.course_id
            LEFT JOIN classroom_semesters cs ON cs.semester_id=a.semester_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY a.deadline ASC
        ');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getAllForClassroom(int $classroomId, int $semesterId = 0): array {
        $where = ['a.classroom_id=?'];
        $params = [$classroomId];
        if ($semesterId > 0) {
            $where[] = '(a.semester_id=? OR a.semester_id IS NULL)';
            $params[] = $semesterId;
        }

        $stmt = db()->prepare('
            SELECT ' . self::selectFields() . ',
                   (SELECT COUNT(*) FROM assignment_completions ac WHERE ac.assignment_id=a.assignment_id) AS done_count
            FROM assignments a
            LEFT JOIN classroom_courses cc ON cc.course_id=a.course_id
            LEFT JOIN classroom_semesters cs ON cs.semester_id=a.semester_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY a.created_at DESC
        ');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getById(int $id): array|false {
        $stmt = db()->prepare('
            SELECT ' . self::selectFields() . '
            FROM assignments a
            LEFT JOIN classroom_courses cc ON cc.course_id=a.course_id
            LEFT JOIN classroom_semesters cs ON cs.semester_id=a.semester_id
            WHERE a.assignment_id=?
        ');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public static function create(array $data): int {
        $stmt = db()->prepare('
            INSERT INTO assignments
              (classroom_id,semester_id,course_id,title,description,deadline,status,created_by)
            VALUES (?,?,?,?,?,?,?,?)
        ');
        $stmt->execute([
            $data['classroom_id'],
            $data['semester_id'] ?? null,
            $data['course_id'] ?? null,
            $data['title'],
            $data['description'] ?? null,
            $data['deadline'],
            $data['status'] ?? 'Published',
            $data['created_by'],
        ]);
        return (int)db()->lastInsertId();
    }

    public static function update(int $id, array $data): bool {
        $fields = []; $params = [];
        foreach (['semester_id','course_id','title','description','deadline','status'] as $f) {
            if (array_key_exists($f, $data)) {
                $fields[] = "$f=?";
                $params[] = $data[$f] === '' ? null : $data[$f];
            }
        }
        if (empty($fields)) return false;
        $params[] = $id;
        return db()->prepare('UPDATE assignments SET '.implode(',',$fields).' WHERE assignment_id=?')->execute($params);
    }

    public static function delete(int $id): bool {
        return db()->prepare('DELETE FROM assignments WHERE assignment_id=?')->execute([$id]);
    }

    // ── Completion (to-do) tracking ─────────────────────────────

    /** Has this member marked the assignment as done? */
    public static function isDone(int $assignmentId, int $userId): bool {
        $stmt = db()->prepare('SELECT 1 FROM assignment_completions WHERE assignment_id=? AND user_id=?');
        $stmt->execute([$assignmentId, $userId]);
        return (bool)$stmt->fetch();
    }

    /** Members who have marked the assignment done (with names/avatars). */
    public static function getCompletions(int $assignmentId): array {
        $stmt = db()->prepare('
            SELECT ac.user_id, ac.completed_at, u.first_name, u.last_name, u.avatar
            FROM assignment_completions ac
            JOIN users u ON u.user_id=ac.user_id
            WHERE ac.assignment_id=?
            ORDER BY ac.completed_at ASC
        ');
        $stmt->execute([$assignmentId]);
        return $stmt->fetchAll();
    }

    /** Set of user_ids who have completed the assignment. */
    public static function getCompletionUserIds(int $assignmentId): array {
        $stmt = db()->prepare('SELECT user_id FROM assignment_completions WHERE assignment_id=?');
        $stmt->execute([$assignmentId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public static function markDone(int $assignmentId, int $userId): bool {
        return db()->prepare('
            INSERT IGNORE INTO assignment_completions (assignment_id,user_id,completed_at)
            VALUES (?,?,NOW())
        ')->execute([$assignmentId, $userId]);
    }

    public static function markUndone(int $assignmentId, int $userId): bool {
        return db()->prepare('DELETE FROM assignment_completions WHERE assignment_id=? AND user_id=?')
                   ->execute([$assignmentId, $userId]);
    }

    /** Upcoming, still-to-do assignments for a member's dashboard. */
    public static function getUpcoming(int $userId, int $limit = 5): array {
        $stmt = db()->prepare('
            SELECT a.*, c.name AS classroom_name, c.color,
                   cc.subject_code, cc.description AS course_name, cs.term_name
            FROM assignments a
            JOIN classrooms c ON c.classroom_id=a.classroom_id
            JOIN classroom_members cm ON cm.classroom_id=a.classroom_id AND cm.user_id=?
            LEFT JOIN classroom_courses cc ON cc.course_id=a.course_id
            LEFT JOIN classroom_semesters cs ON cs.semester_id=a.semester_id
            LEFT JOIN assignment_completions ac ON ac.assignment_id=a.assignment_id AND ac.user_id=?
            WHERE a.status="Published" AND a.deadline > NOW() AND ac.user_id IS NULL
            ORDER BY a.deadline ASC
            LIMIT ?
        ');
        $stmt->execute([$userId, $userId, $limit]);
        return $stmt->fetchAll();
    }

    /** Every assignment across the member's classrooms, with a done flag. */
    public static function getUserTodo(int $userId): array {
        $stmt = db()->prepare('
            SELECT a.assignment_id, a.title, a.deadline, a.semester_id,
                   c.classroom_id, c.name AS classroom_name, c.color,
                   cc.subject_code, cc.description AS course_name, cs.term_name,
                   (ac.user_id IS NOT NULL) AS is_done
            FROM assignments a
            JOIN classrooms c ON c.classroom_id=a.classroom_id
            JOIN classroom_members cm ON cm.classroom_id=a.classroom_id AND cm.user_id=?
            LEFT JOIN classroom_courses cc ON cc.course_id=a.course_id
            LEFT JOIN classroom_semesters cs ON cs.semester_id=a.semester_id
            LEFT JOIN assignment_completions ac ON ac.assignment_id=a.assignment_id AND ac.user_id=?
            WHERE a.status="Published"
            ORDER BY a.deadline ASC
        ');
        $stmt->execute([$userId, $userId]);
        return $stmt->fetchAll();
    }
}
