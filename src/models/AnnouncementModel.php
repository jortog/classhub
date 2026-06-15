<?php
class AnnouncementModel {
    public static function getForClassroom(int $classroomId, int $semesterId = 0): array {
        $where = ['a.classroom_id=?'];
        $params = [$classroomId];
        if ($semesterId > 0) {
            $where[] = '(a.semester_id=? OR a.semester_id IS NULL)';
            $params[] = $semesterId;
        }
        $sql = 'SELECT a.*, u.first_name, u.last_name, cs.term_name,
                   (SELECT cc.faculty FROM classroom_courses cc JOIN classroom_semesters cs2 ON cs2.semester_id=cc.semester_id WHERE cs2.classroom_id=a.classroom_id LIMIT 1) AS faculty
            FROM announcements a
            JOIN users u ON u.user_id=a.posted_by
            LEFT JOIN classroom_semesters cs ON cs.semester_id=a.semester_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY a.created_at DESC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    public static function getById(int $id): array|false {
        $stmt = db()->prepare('
            SELECT a.*, cs.term_name
            FROM announcements a
            LEFT JOIN classroom_semesters cs ON cs.semester_id=a.semester_id
            WHERE a.announcement_id=?
        ');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    public static function create(array $data): int {
        $stmt = db()->prepare('
            INSERT INTO announcements (classroom_id,semester_id,title,content,posted_by)
            VALUES (?,?,?,?,?)
        ');
        $stmt->execute([
            $data['classroom_id'],
            $data['semester_id'] ?? null,
            $data['title'],
            $data['content'],
            $data['posted_by'],
        ]);
        return (int)db()->lastInsertId();
    }
    public static function update(int $id, array $data): bool {
        $fields = []; $params = [];
        foreach (['semester_id','title','content'] as $f) {
            if (array_key_exists($f, $data)) {
                $fields[] = "$f=?";
                $params[] = $data[$f] === '' ? null : $data[$f];
            }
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
            SELECT a.*, c.name AS classroom_name, c.color, cs.term_name,
                   (SELECT cc.faculty FROM classroom_courses cc JOIN classroom_semesters cs2 ON cs2.semester_id=cc.semester_id WHERE cs2.classroom_id=a.classroom_id LIMIT 1) AS faculty
            FROM announcements a
            JOIN classrooms c ON c.classroom_id=a.classroom_id
            JOIN classroom_members cm ON cm.classroom_id=a.classroom_id AND cm.user_id=?
            LEFT JOIN classroom_semesters cs ON cs.semester_id=a.semester_id
            ORDER BY a.created_at DESC
            LIMIT ?
        ');
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll();
    }
}

