<?php
class SubmissionModel {

    public static function submit(int $assignmentId, int $userId, string $filePath): bool {
        $existing = self::getForUser($assignmentId, $userId);
        if ($existing) {
            return db()->prepare('
                UPDATE submissions
                SET file_path=?, submission_date=NOW(), status="Submitted"
                WHERE assignment_id=? AND user_id=?
            ')->execute([$filePath, $assignmentId, $userId]);
        }
        return db()->prepare('
            INSERT INTO submissions (assignment_id, user_id, file_path, submission_date, status)
            VALUES (?,?,?,NOW(),"Submitted")
        ')->execute([$assignmentId, $userId, $filePath]);
    }

    public static function getForUser(int $assignmentId, int $userId): array|false {
        $stmt = db()->prepare('
            SELECT * FROM submissions
            WHERE assignment_id=? AND user_id=?
            LIMIT 1
        ');
        $stmt->execute([$assignmentId, $userId]);
        return $stmt->fetch();
    }

    public static function getForAssignment(int $assignmentId): array {
        $stmt = db()->prepare('
            SELECT s.*, u.first_name, u.last_name
            FROM submissions s
            JOIN users u ON u.user_id=s.user_id
            WHERE s.assignment_id=?
            ORDER BY s.submission_date DESC
        ');
        $stmt->execute([$assignmentId]);
        return $stmt->fetchAll();
    }
}