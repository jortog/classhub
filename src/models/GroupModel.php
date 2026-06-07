<?php
// ============================================================
// src/models/GroupModel.php
// ClassHub - Group Management Model
// ============================================================

class GroupModel {

    /**
     * Get all groups for a subject.
     */
    public static function getBySubject(int $subjectId): array {
        $stmt = db()->prepare('
            SELECT g.*,
                   u.first_name AS creator_first, u.last_name AS creator_last,
                   (SELECT COUNT(*) FROM group_members gm WHERE gm.group_id = g.group_id) AS member_count
            FROM groups g
            JOIN users u ON u.user_id = g.created_by
            WHERE g.subject_id = ?
            ORDER BY g.group_name
        ');
        $stmt->execute([$subjectId]);
        return $stmt->fetchAll();
    }

    /**
     * Get groups a student belongs to, with members.
     */
    public static function getForStudent(int $studentId, ?int $subjectId = null): array {
        $sql = '
            SELECT g.*, s.subject_code, s.subject_name, s.color
            FROM groups g
            JOIN group_members gm ON gm.group_id = g.group_id AND gm.student_id = ?
            JOIN subjects s ON s.subject_id = g.subject_id
        ';
        $params = [$studentId];
        if ($subjectId) { $sql .= ' AND g.subject_id = ?'; $params[] = $subjectId; }
        $sql .= ' ORDER BY s.subject_code, g.group_name';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $groups = $stmt->fetchAll();
        foreach ($groups as &$g) {
            $g['members'] = self::_fetchMembers($g['group_id']);
        }
        return $groups;
    }

    /**
     * Get a single group with its members.
     */
    public static function getById(int $groupId): array|false {
        $stmt = db()->prepare('
            SELECT g.*, s.subject_code, s.subject_name, s.instructor_id
            FROM groups g
            JOIN subjects s ON s.subject_id = g.subject_id
            WHERE g.group_id = ?
        ');
        $stmt->execute([$groupId]);
        $group = $stmt->fetch();
        if (!$group) return false;

        $stmt2 = db()->prepare('
            SELECT u.user_id, u.first_name, u.last_name, u.student_number, u.avatar, gm.joined_at
            FROM group_members gm
            JOIN users u ON u.user_id = gm.student_id
            WHERE gm.group_id = ?
            ORDER BY u.last_name, u.first_name
        ');
        $stmt2->execute([$groupId]);
        $group['members'] = $stmt2->fetchAll();
        return $group;
    }

    /**
     * Create a new group.
     */
    public static function create(array $data): int {
        $stmt = db()->prepare('
            INSERT INTO groups (subject_id, group_name, description, created_by)
            VALUES (?, ?, ?, ?)
        ');
        $stmt->execute([
            $data['subject_id'],
            $data['group_name'],
            $data['description'] ?? null,
            $data['created_by'],
        ]);
        return (int) db()->lastInsertId();
    }

    /**
     * Update a group.
     */
    public static function update(int $id, array $data): bool {
        $stmt = db()->prepare('UPDATE groups SET group_name = ?, description = ? WHERE group_id = ?');
        return $stmt->execute([$data['group_name'], $data['description'] ?? null, $id]);
    }

    /**
     * Delete a group.
     */
    public static function delete(int $id): bool {
        $stmt = db()->prepare('DELETE FROM groups WHERE group_id = ?');
        return $stmt->execute([$id]);
    }

    /**
     * Add a student to a group.
     */
    public static function addMember(int $groupId, int $studentId): bool {
        try {
            $stmt = db()->prepare('INSERT IGNORE INTO group_members (group_id, student_id) VALUES (?, ?)');
            return $stmt->execute([$groupId, $studentId]);
        } catch (PDOException) {
            return false;
        }
    }

    /**
     * Remove a student from a group.
     */
    public static function removeMember(int $groupId, int $studentId): bool {
        $stmt = db()->prepare('DELETE FROM group_members WHERE group_id = ? AND student_id = ?');
        return $stmt->execute([$groupId, $studentId]);
    }

    /**
     * Check if a student is in a group.
     */
    public static function isMember(int $groupId, int $studentId): bool {
        $stmt = db()->prepare('SELECT 1 FROM group_members WHERE group_id = ? AND student_id = ?');
        $stmt->execute([$groupId, $studentId]);
        return (bool) $stmt->fetch();
    }

    /**
     * Get all groups for all subjects belonging to an instructor.
     */
    public static function getForInstructor(int $instructorId, ?int $subjectId = null): array {
        $sql = '
            SELECT g.*, s.subject_code, s.subject_name, s.color
            FROM groups g
            JOIN subjects s ON s.subject_id = g.subject_id AND s.instructor_id = ?
        ';
        $params = [$instructorId];
        if ($subjectId) { $sql .= ' AND g.subject_id = ?'; $params[] = $subjectId; }
        $sql .= ' ORDER BY s.subject_code, g.group_name';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $groups = $stmt->fetchAll();
        foreach ($groups as &$g) {
            $g['members'] = self::_fetchMembers($g['group_id']);
        }
        return $groups;
    }

    private static function _fetchMembers(int $groupId): array {
        $stmt = db()->prepare('
            SELECT u.user_id, u.first_name, u.last_name, u.student_number
            FROM group_members gm
            JOIN users u ON u.user_id = gm.student_id
            WHERE gm.group_id = ?
            ORDER BY u.last_name, u.first_name
        ');
        $stmt->execute([$groupId]);
        return $stmt->fetchAll();
    }
}
