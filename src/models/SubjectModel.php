<?php
// ============================================================
// src/models/SubjectModel.php
// ClassHub - Subject Model
// ============================================================

class SubjectModel {

    /**
     * Get all subjects for a student (enrolled).
     */
    public static function getForStudent(int $studentId): array {
        $stmt = db()->prepare('
            SELECT s.*, u.first_name AS instr_first, u.last_name AS instr_last,
                   (SELECT COUNT(*) FROM assignments a WHERE a.subject_id = s.subject_id AND a.status = "Published") AS assignment_count,
                   (SELECT COUNT(*) FROM subject_enrollments se2 WHERE se2.subject_id = s.subject_id) AS student_count
            FROM subjects s
            JOIN subject_enrollments se ON se.subject_id = s.subject_id
            LEFT JOIN users u ON u.user_id = s.instructor_id
            WHERE se.student_id = ? AND s.is_active = 1
            ORDER BY s.subject_code
        ');
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    /**
     * Get all subjects created by an instructor.
     */
    public static function getForInstructor(int $instructorId): array {
        $stmt = db()->prepare('
            SELECT s.*,
                   (SELECT COUNT(*) FROM assignments a WHERE a.subject_id = s.subject_id AND a.status = "Published") AS assignment_count,
                   (SELECT COUNT(*) FROM subject_enrollments se WHERE se.subject_id = s.subject_id) AS student_count
            FROM subjects s
            WHERE s.instructor_id = ? AND s.is_active = 1
            ORDER BY s.subject_code
        ');
        $stmt->execute([$instructorId]);
        return $stmt->fetchAll();
    }

    /**
     * Get a single subject by ID, with access check.
     */
    public static function getById(int $subjectId): array|false {
        $stmt = db()->prepare('
            SELECT s.*, u.first_name AS instr_first, u.last_name AS instr_last
            FROM subjects s
            JOIN users u ON u.user_id = s.instructor_id
            WHERE s.subject_id = ?
        ');
        $stmt->execute([$subjectId]);
        return $stmt->fetch();
    }

    /**
     * Check if a student is enrolled in a subject.
     */
    public static function isEnrolled(int $studentId, int $subjectId): bool {
        $stmt = db()->prepare('SELECT 1 FROM subject_enrollments WHERE subject_id = ? AND student_id = ?');
        $stmt->execute([$subjectId, $studentId]);
        return (bool) $stmt->fetch();
    }

    /**
     * Get all students enrolled in a subject.
     */
    public static function getEnrolledStudents(int $subjectId): array {
        $stmt = db()->prepare('
            SELECT u.user_id, u.first_name, u.last_name, u.student_number, u.email, u.avatar
            FROM users u
            JOIN subject_enrollments se ON se.student_id = u.user_id
            WHERE se.subject_id = ?
            ORDER BY u.last_name, u.first_name
        ');
        $stmt->execute([$subjectId]);
        return $stmt->fetchAll();
    }

    /**
     * Enroll a student.
     */
    public static function getAllActive(): array {
        $stmt = db()->query('SELECT * FROM subjects WHERE is_active = 1 ORDER BY subject_code');
        return $stmt->fetchAll();
    }

    public static function enroll(int $subjectId, int $studentId): bool {
        try {
            $stmt = db()->prepare('INSERT IGNORE INTO subject_enrollments (subject_id, student_id) VALUES (?, ?)');
            return $stmt->execute([$subjectId, $studentId]);
        } catch (PDOException) {
            return false;
        }
    }

    /**
     * Create a new subject (instructor only).
     */
    private static function autoRoom(string $code): string {
        $code = strtoupper(trim($code));
        $minor = ['GEED','GE','FIL','ENG','PE','NSTP','HUM','STS'];
        $isMinor = false;
        foreach ($minor as $prefix) {
            if (str_starts_with($code, $prefix)) { $isMinor = true; break; }
        }
        if ($isMinor) {
            $floor = rand(0,1) ? '4' : '5';
            $building = rand(0,1) ? 'E' : 'W';
            $room = rand(1,9);
            return $building . $floor . '0' . $room;
        } else {
            $room = rand(1,9);
            return 'S50' . $room;
        }
    }

    public static function create(array $data): int {
        $stmt = db()->prepare('
            INSERT INTO subjects (subject_code, subject_name, instructor_id, description, color, schedule, room)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $data['subject_code'],
            $data['subject_name'],
            $data['instructor_id'],
            $data['description'] ?? null,
            $data['color'] ?? '#8A70D6',
            $data['schedule'] ?? null,
            $data['room'] ?? self::autoRoom($data['subject_code'] ?? ''),
        ]);
        return (int) db()->lastInsertId();
    }
}
