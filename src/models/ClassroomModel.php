<?php
// ============================================================
// src/models/ClassroomModel.php — ClassHub v2
// ============================================================

class ClassroomModel {

    /** All classrooms the user belongs to */
    public static function getForUser(int $userId): array {
        $stmt = db()->prepare('
            SELECT c.*, cm.role AS my_role,
                   (SELECT COUNT(*) FROM classroom_members WHERE classroom_id=c.classroom_id) AS member_count,
                   (SELECT COUNT(*) FROM assignments WHERE classroom_id=c.classroom_id AND status="Published") AS assignment_count
            FROM classrooms c
            JOIN classroom_members cm ON cm.classroom_id=c.classroom_id AND cm.user_id=?
            WHERE c.is_active=1
            ORDER BY c.name
        ');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Get one classroom (with user's role) */
    public static function getById(int $classroomId, int $userId = 0): array|false {
        $stmt = db()->prepare('
            SELECT c.*,
                   COALESCE(cm.role, NULL) AS my_role,
                   (SELECT COUNT(*) FROM classroom_members WHERE classroom_id=c.classroom_id) AS member_count
            FROM classrooms c
            LEFT JOIN classroom_members cm ON cm.classroom_id=c.classroom_id AND cm.user_id=?
            WHERE c.classroom_id=?
        ');
        $stmt->execute([$userId, $classroomId]);
        return $stmt->fetch();
    }

    /** Get classroom by join code */
    public static function getByCode(string $code): array|false {
        $stmt = db()->prepare('SELECT * FROM classrooms WHERE code=? AND is_active=1 LIMIT 1');
        $stmt->execute([strtoupper(trim($code))]);
        return $stmt->fetch();
    }

    /** Check if user is a member */
    public static function isMember(int $classroomId, int $userId): bool {
        $stmt = db()->prepare('SELECT 1 FROM classroom_members WHERE classroom_id=? AND user_id=?');
        $stmt->execute([$classroomId, $userId]);
        return (bool)$stmt->fetch();
    }

    /** Get user's role in classroom */
    public static function getUserRole(int $classroomId, int $userId): string {
        $stmt = db()->prepare('SELECT role FROM classroom_members WHERE classroom_id=? AND user_id=?');
        $stmt->execute([$classroomId, $userId]);
        $row = $stmt->fetch();
        return $row ? $row['role'] : '';
    }

    /** Create a classroom, auto-add creator as Admin */
    public static function create(array $data): int {
        // Generate unique code
        do {
            $code = generateClassCode();
            $check = db()->prepare('SELECT 1 FROM classrooms WHERE code=?');
            $check->execute([$code]);
        } while ($check->fetch());

        $stmt = db()->prepare('
            INSERT INTO classrooms (name,code,description,subject_code,schedule,room,color,created_by)
            VALUES (?,?,?,?,?,?,?,?)
        ');
        $stmt->execute([
            $data['name'],
            $code,
            $data['description'] ?? null,
            $data['subject_code'] ?? null,
            $data['schedule'] ?? null,
            $data['room'] ?? null,
            $data['color'] ?? '#2563EB',
            $data['created_by'],
        ]);
        $id = (int)db()->lastInsertId();

        // Add creator as Admin
        db()->prepare('INSERT INTO classroom_members (classroom_id,user_id,role) VALUES (?,?,?)')->execute([$id, $data['created_by'], 'Admin']);
        return $id;
    }

    /** Update classroom */
    public static function update(int $id, array $data): bool {
        $fields = []; $params = [];
        foreach (['name','description','subject_code','schedule','room','color','is_active'] as $f) {
            if (isset($data[$f])) { $fields[] = "$f=?"; $params[] = $data[$f]; }
        }
        if (empty($fields)) return false;
        $params[] = $id;
        return db()->prepare('UPDATE classrooms SET '.implode(',',$fields).' WHERE classroom_id=?')->execute($params);
    }

    /** Delete (soft) */
    public static function delete(int $id): bool {
        return db()->prepare('UPDATE classrooms SET is_active=0 WHERE classroom_id=?')->execute([$id]);
    }

    /** Join a classroom with code */
    public static function join(int $classroomId, int $userId): bool {
        try {
            db()->prepare('INSERT IGNORE INTO classroom_members (classroom_id,user_id,role) VALUES (?,?,"Member")')
                ->execute([$classroomId, $userId]);
            return true;
        } catch (Exception) { return false; }
    }

    /** Leave a classroom */
    public static function leave(int $classroomId, int $userId): bool {
        return db()->prepare('DELETE FROM classroom_members WHERE classroom_id=? AND user_id=?')
                   ->execute([$classroomId, $userId]);
    }

    /** Get all members of a classroom */
    public static function getMembers(int $classroomId): array {
        $stmt = db()->prepare('
            SELECT u.user_id, u.first_name, u.last_name, u.email, u.avatar, cm.role, cm.joined_at
            FROM classroom_members cm
            JOIN users u ON u.user_id=cm.user_id
            WHERE cm.classroom_id=?
            ORDER BY cm.role DESC, u.last_name, u.first_name
        ');
        $stmt->execute([$classroomId]);
        return $stmt->fetchAll();
    }

    /** Promote/demote member */
    public static function setRole(int $classroomId, int $userId, string $role): bool {
        return db()->prepare('UPDATE classroom_members SET role=? WHERE classroom_id=? AND user_id=?')
                   ->execute([$role, $classroomId, $userId]);
    }

    /** Regenerate join code */
    public static function regenerateCode(int $classroomId): string {
        do {
            $code = generateClassCode();
            $check = db()->prepare('SELECT 1 FROM classrooms WHERE code=?');
            $check->execute([$code]);
        } while ($check->fetch());
        db()->prepare('UPDATE classrooms SET code=? WHERE classroom_id=?')->execute([$code, $classroomId]);
        return $code;
    }

    /** Kick a member */
    public static function removeMember(int $classroomId, int $userId): bool {
        return db()->prepare('DELETE FROM classroom_members WHERE classroom_id=? AND user_id=?')
                   ->execute([$classroomId, $userId]);
    }
}
