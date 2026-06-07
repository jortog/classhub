<?php
// ============================================================
// src/models/AssignmentModel.php
// ClassHub - Assignment & Submission Model
// ============================================================

class AssignmentModel {

    // ── ASSIGNMENTS ──────────────────────────────────────────

    /**
     * Get assignments visible to a student (enrolled subjects).
     */
    public static function getForStudent(int $studentId, ?int $subjectId = null): array {
        $sql = '
            SELECT a.*, s.subject_code, s.subject_name, s.color,
                   sub.status AS submission_status, sub.grade,
                   u.first_name AS instr_first, u.last_name AS instr_last
            FROM assignments a
            JOIN subjects s ON s.subject_id = a.subject_id
            JOIN subject_enrollments se ON se.subject_id = a.subject_id AND se.student_id = ?
            JOIN users u ON u.user_id = a.created_by
            LEFT JOIN submissions sub ON sub.assignment_id = a.assignment_id AND sub.student_id = ?
            WHERE a.status = "Published"
        ';
        $params = [$studentId, $studentId];
        if ($subjectId) {
            $sql .= ' AND a.subject_id = ?';
            $params[] = $subjectId;
        }
        $sql .= ' ORDER BY a.deadline ASC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get assignments created by an instructor.
     */
    public static function getForInstructor(int $instructorId, ?int $subjectId = null): array {
        $sql = '
            SELECT a.*, s.subject_code, s.subject_name, s.color,
                   (SELECT COUNT(*) FROM submissions sub WHERE sub.assignment_id = a.assignment_id) AS submission_count,
                   (SELECT COUNT(*) FROM subject_enrollments se WHERE se.subject_id = a.subject_id) AS student_count
            FROM assignments a
            JOIN subjects s ON s.subject_id = a.subject_id
            WHERE s.instructor_id = ?
        ';
        $params = [$instructorId];
        if ($subjectId) {
            $sql .= ' AND a.subject_id = ?';
            $params[] = $subjectId;
        }
        $sql .= ' ORDER BY a.created_at DESC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get a single assignment by ID.
     */
    public static function getById(int $assignmentId): array|false {
        $stmt = db()->prepare('
            SELECT a.*, s.subject_code, s.subject_name, s.color, s.instructor_id,
                   u.first_name AS instr_first, u.last_name AS instr_last
            FROM assignments a
            JOIN subjects s ON s.subject_id = a.subject_id
            JOIN users u ON u.user_id = a.created_by
            WHERE a.assignment_id = ?
        ');
        $stmt->execute([$assignmentId]);
        return $stmt->fetch();
    }

    /**
     * Create a new assignment.
     */
    public static function create(array $data): int {
        $stmt = db()->prepare('
            INSERT INTO assignments (subject_id, title, description, deadline, attachment, max_points, status, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $data['subject_id'],
            $data['title'],
            $data['description'] ?? null,
            $data['deadline'],
            $data['attachment'] ?? null,
            $data['max_points'] ?? 100,
            $data['status'] ?? 'Published',
            $data['created_by'],
        ]);
        return (int) db()->lastInsertId();
    }

    /**
     * Update an assignment.
     */
    public static function update(int $id, array $data): bool {
        $stmt = db()->prepare('
            UPDATE assignments
            SET title = ?, description = ?, deadline = ?, max_points = ?, status = ?
            WHERE assignment_id = ?
        ');
        return $stmt->execute([
            $data['title'],
            $data['description'] ?? null,
            $data['deadline'],
            $data['max_points'] ?? 100,
            $data['status'] ?? 'Published',
            $id,
        ]);
    }

    /**
     * Delete an assignment.
     */
    public static function delete(int $id): bool {
        $stmt = db()->prepare('DELETE FROM assignments WHERE assignment_id = ?');
        return $stmt->execute([$id]);
    }

    /**
     * Get upcoming assignments for dashboard widget.
     */
    public static function getUpcoming(int $userId, string $role, int $limit = 5): array {
        if ($role === 'Student') {
            $stmt = db()->prepare('
                SELECT a.*, s.subject_code, s.subject_name, s.color,
                       sub.status AS submission_status
                FROM assignments a
                JOIN subjects s ON s.subject_id = a.subject_id
                JOIN subject_enrollments se ON se.subject_id = a.subject_id AND se.student_id = ?
                LEFT JOIN submissions sub ON sub.assignment_id = a.assignment_id AND sub.student_id = ?
                WHERE a.status = "Published" AND a.deadline >= NOW()
                ORDER BY a.deadline ASC LIMIT ?
            ');
            $stmt->execute([$userId, $userId, $limit]);
        } else {
            $stmt = db()->prepare('
                SELECT a.*, s.subject_code, s.subject_name, s.color,
                       (SELECT COUNT(*) FROM submissions sub WHERE sub.assignment_id = a.assignment_id) AS submission_count
                FROM assignments a
                JOIN subjects s ON s.subject_id = a.subject_id
                WHERE s.instructor_id = ? AND a.status = "Published"
                ORDER BY a.deadline ASC LIMIT ?
            ');
            $stmt->execute([$userId, $limit]);
        }
        return $stmt->fetchAll();
    }

    // ── SUBMISSIONS ───────────────────────────────────────────

    /**
     * Get a student's submission for an assignment.
     */
    public static function getSubmission(int $assignmentId, int $studentId): array|false {
        $stmt = db()->prepare('SELECT * FROM submissions WHERE assignment_id = ? AND student_id = ?');
        $stmt->execute([$assignmentId, $studentId]);
        return $stmt->fetch();
    }

    /**
     * Get all submissions for an assignment (instructor view).
     */
    public static function getSubmissions(int $assignmentId): array {
        $stmt = db()->prepare('
            SELECT sub.*, u.first_name, u.last_name, u.student_number, u.avatar
            FROM submissions sub
            JOIN users u ON u.user_id = sub.student_id
            WHERE sub.assignment_id = ?
            ORDER BY sub.submission_date ASC
        ');
        $stmt->execute([$assignmentId]);
        return $stmt->fetchAll();
    }

    /**
     * Create or update a student's submission.
     */
    public static function upsertSubmission(array $data): bool {
        $isLate = isPastDeadline($data['deadline'] ?? date('Y-m-d H:i:s', time() + 86400));
        $status = $isLate ? 'Late' : 'Submitted';

        $existing = self::getSubmission($data['assignment_id'], $data['student_id']);
        if ($existing) {
            $stmt = db()->prepare('
                UPDATE submissions
                SET file_path = ?, original_name = ?, status = ?, submission_date = NOW()
                WHERE assignment_id = ? AND student_id = ?
            ');
            return $stmt->execute([
                $data['file_path'] ?? $existing['file_path'],
                $data['original_name'] ?? $existing['original_name'],
                $status,
                $data['assignment_id'],
                $data['student_id'],
            ]);
        }

        $stmt = db()->prepare('
            INSERT INTO submissions (assignment_id, student_id, file_path, original_name, status)
            VALUES (?, ?, ?, ?, ?)
        ');
        return $stmt->execute([
            $data['assignment_id'],
            $data['student_id'],
            $data['file_path'] ?? null,
            $data['original_name'] ?? null,
            $status,
        ]);
    }

    /**
     * Grade a submission.
     */
    public static function gradeSubmission(int $submissionId, float $grade, string $feedback = ''): bool {
        $stmt = db()->prepare('
            UPDATE submissions SET grade = ?, feedback = ?, status = "Graded" WHERE submission_id = ?
        ');
        return $stmt->execute([$grade, $feedback, $submissionId]);
    }

    /**
     * Get all submissions for a student.
     */
    public static function getStudentSubmissions(int $studentId): array {
        $stmt = db()->prepare('
            SELECT sub.*, a.assignment_id, a.title, a.deadline, a.max_points,
                   s.subject_id, s.subject_code, s.subject_name, s.color
            FROM submissions sub
            JOIN assignments a ON a.assignment_id = sub.assignment_id
            JOIN subjects s ON s.subject_id = a.subject_id
            WHERE sub.student_id = ?
            ORDER BY s.subject_id ASC, a.deadline ASC
        ');
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }
}
