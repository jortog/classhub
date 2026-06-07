<?php
// ============================================================
// src/models/AnnouncementModel.php
// ClassHub - Announcement Model
// ============================================================

class AnnouncementModel {

    /**
     * Get announcements for a student (all enrolled subjects).
     */
    public static function getForStudent(int $studentId, ?int $subjectId = null, int $limit = 20): array {
        $sql = '
            SELECT a.*, s.subject_code, s.subject_name, s.color,
                   u.first_name AS poster_first, u.last_name AS poster_last, u.avatar AS poster_avatar
            FROM announcements a
            JOIN subjects s ON s.subject_id = a.subject_id
            JOIN subject_enrollments se ON se.subject_id = a.subject_id AND se.student_id = ?
            JOIN users u ON u.user_id = a.posted_by
            WHERE 1=1
        ';
        $params = [$studentId];
        if ($subjectId) {
            $sql .= ' AND a.subject_id = ?';
            $params[] = $subjectId;
        }
        $sql .= ' ORDER BY a.is_pinned DESC, a.created_at DESC LIMIT ?';
        $params[] = $limit;
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get announcements for an instructor's subjects.
     */
    public static function getForInstructor(int $instructorId, ?int $subjectId = null, int $limit = 20): array {
        $sql = '
            SELECT a.*, s.subject_code, s.subject_name, s.color,
                   u.first_name AS poster_first, u.last_name AS poster_last, u.avatar AS poster_avatar
            FROM announcements a
            JOIN subjects s ON s.subject_id = a.subject_id AND s.instructor_id = ?
            JOIN users u ON u.user_id = a.posted_by
            WHERE 1=1
        ';
        $params = [$instructorId];
        if ($subjectId) {
            $sql .= ' AND a.subject_id = ?';
            $params[] = $subjectId;
        }
        $sql .= ' ORDER BY a.is_pinned DESC, a.created_at DESC LIMIT ?';
        $params[] = $limit;
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get a single announcement.
     */
    public static function getById(int $id): array|false {
        $stmt = db()->prepare('
            SELECT a.*, s.subject_code, s.subject_name, s.instructor_id,
                   u.first_name AS poster_first, u.last_name AS poster_last
            FROM announcements a
            JOIN subjects s ON s.subject_id = a.subject_id
            JOIN users u ON u.user_id = a.posted_by
            WHERE a.announcement_id = ?
        ');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Create an announcement.
     */
    public static function create(array $data): int {
        $stmt = db()->prepare('
            INSERT INTO announcements (subject_id, title, content, posted_by, is_pinned)
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $data['subject_id'],
            $data['title'],
            $data['content'],
            $data['posted_by'],
            $data['is_pinned'] ?? 0,
        ]);
        return (int) db()->lastInsertId();
    }

    /**
     * Update an announcement.
     */
    public static function update(int $id, array $data): bool {
        $stmt = db()->prepare('
            UPDATE announcements SET title = ?, content = ?, is_pinned = ?
            WHERE announcement_id = ?
        ');
        return $stmt->execute([$data['title'], $data['content'], $data['is_pinned'] ?? 0, $id]);
    }

    /**
     * Delete an announcement.
     */
    public static function delete(int $id): bool {
        $stmt = db()->prepare('DELETE FROM announcements WHERE announcement_id = ?');
        return $stmt->execute([$id]);
    }

    /**
     * Get recent announcements for dashboard.
     */
    public static function getRecent(int $userId, string $role, int $limit = 3): array {
        if ($role === 'Student') {
            return self::getForStudent($userId, null, $limit);
        }
        return self::getForInstructor($userId, null, $limit);
    }
}
