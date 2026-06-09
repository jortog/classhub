<?php
// ============================================================
// src/models/GroupModel.php — ClassHub v2
// ============================================================

class GroupModel {

    public static function getByClassroom(int $classroomId): array {
        $stmt = db()->prepare('SELECT * FROM groups WHERE classroom_id=? ORDER BY group_name');
        $stmt->execute([$classroomId]);
        $groups = $stmt->fetchAll();
        foreach ($groups as &$g) {
            $g['members'] = self::getMembers($g['group_id']);
        }
        return $groups;
    }

    public static function getById(int $id): array|false {
        $stmt = db()->prepare('SELECT * FROM groups WHERE group_id=?');
        $stmt->execute([$id]);
        $g = $stmt->fetch();
        if ($g) $g['members'] = self::getMembers($id);
        return $g;
    }

    public static function getMembers(int $groupId): array {
        $stmt = db()->prepare('
            SELECT u.user_id, u.first_name, u.last_name, u.avatar
            FROM group_members gm
            JOIN users u ON u.user_id=gm.user_id
            WHERE gm.group_id=?
            ORDER BY u.last_name, u.first_name
        ');
        $stmt->execute([$groupId]);
        return $stmt->fetchAll();
    }

    public static function create(array $data): int {
        $stmt = db()->prepare('INSERT INTO groups (classroom_id,group_name,description,created_by) VALUES (?,?,?,?)');
        $stmt->execute([
            $data['classroom_id'],
            $data['group_name'],
            $data['description'] ?? null,
            $data['created_by'],
        ]);
        return (int)db()->lastInsertId();
    }

    public static function update(int $id, array $data): bool {
        $fields = []; $params = [];
        foreach (['group_name','description'] as $f) {
            if (isset($data[$f])) { $fields[] = "$f=?"; $params[] = $data[$f]; }
        }
        if (empty($fields)) return false;
        $params[] = $id;
        return db()->prepare('UPDATE groups SET '.implode(',',$fields).' WHERE group_id=?')->execute($params);
    }

    public static function delete(int $id): bool {
        return db()->prepare('DELETE FROM groups WHERE group_id=?')->execute([$id]);
    }

    public static function addMember(int $groupId, int $userId): bool {
        try {
            db()->prepare('INSERT IGNORE INTO group_members (group_id,user_id) VALUES (?,?)')->execute([$groupId,$userId]);
            return true;
        } catch (Exception) { return false; }
    }

    public static function removeMember(int $groupId, int $userId): bool {
        return db()->prepare('DELETE FROM group_members WHERE group_id=? AND user_id=?')->execute([$groupId,$userId]);
    }

    public static function getUserGroups(int $classroomId, int $userId): array {
        $stmt = db()->prepare('
            SELECT g.* FROM groups g
            JOIN group_members gm ON gm.group_id=g.group_id AND gm.user_id=?
            WHERE g.classroom_id=?
        ');
        $stmt->execute([$userId, $classroomId]);
        $groups = $stmt->fetchAll();
        foreach ($groups as &$g) $g['members'] = self::getMembers($g['group_id']);
        return $groups;
    }
}
