<?php
// ============================================================
// src/models/AnnouncementModel.php — ClassHub v2
// ============================================================

class AnnouncementModel {

    public static function getForClassroom(int $classroomId): array {
        $stmt = db()->prepare('
            SELECT a.*, u.first_name, u.last_name, u.avatar
            FROM announcements a
            JOIN users u ON u.user_id=a.posted_by
            WHERE a.classroom_id=?
            ORDER BY a.is_pinned DESC, a.created_at DESC
        ');
        $stmt->execute([$classroomId]);
        return $stmt->fetchAll();
    }

    public static function getById(int $id): array|false {
        $stmt = db()->prepare('SELECT * FROM announcements WHERE announcement_id=?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public static function create(array $data): int {
        $stmt = db()->prepare('
            INSERT INTO announcements (classroom_id,title,content,is_pinned,posted_by) VALUES (?,?,?,?,?)
        ');
        $stmt->execute([
            $data['classroom_id'],
            $data['title'],
            $data['content'],
            $data['is_pinned'] ?? 0,
            $data['posted_by'],
        ]);
        return (int)db()->lastInsertId();
    }

    public static function update(int $id, array $data): bool {
        $fields = []; $params = [];
        foreach (['title','content','is_pinned'] as $f) {
            if (isset($data[$f])) { $fields[] = "$f=?"; $params[] = $data[$f]; }
        }
        if (empty($fields)) return false;
        $params[] = $id;
        return db()->prepare('UPDATE announcements SET '.implode(',',$fields).' WHERE announcement_id=?')->execute($params);
    }

    public static function delete(int $id): bool {
        return db()->prepare('DELETE FROM announcements WHERE announcement_id=?')->execute([$id]);
    }

    public static function getRecent(int $userId, int $limit = 5): array {
        $stmt = db()->prepare('
            SELECT a.*, c.name AS classroom_name, c.color
            FROM announcements a
            JOIN classrooms c ON c.classroom_id=a.classroom_id
            JOIN classroom_members cm ON cm.classroom_id=a.classroom_id AND cm.user_id=?
            ORDER BY a.created_at DESC
            LIMIT ?
        ');
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll();
    }
}
