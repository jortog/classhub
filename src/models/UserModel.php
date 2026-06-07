<?php
// ============================================================
// src/models/UserModel.php
// ClassHub - User Model
// ============================================================

class UserModel {

    /**
     * Find a user by email (for login).
     */
    public static function findByEmail(string $email): array|false {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    /**
     * Find a user by ID.
     */
    public static function findById(int $id): array|false {
        $stmt = db()->prepare('SELECT * FROM users WHERE user_id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Register a new user.
     */
    public static function create(array $data): int {
        $stmt = db()->prepare('
            INSERT INTO users (student_number, first_name, last_name, email, password, role, year_level)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $data['student_number'],
            $data['first_name'],
            $data['last_name'],
            $data['email'],
            password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
            $data['role'] ?? 'Student',
            $data['year_level'] ?? null,
        ]);
        return (int) db()->lastInsertId();
    }

    /**
     * Update user profile.
     */
    public static function update(int $id, array $data): bool {
        $fields = [];
        $params = [];
        foreach (['first_name','last_name','email','year_level','avatar','bio','phone','program'] as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }
        if (empty($fields)) return false;
        $params[] = $id;
        $stmt = db()->prepare('UPDATE users SET ' . implode(', ', $fields) . ' WHERE user_id = ?');
        return $stmt->execute($params);
    }

    /**
     * Update password.
     */
    public static function updatePassword(int $id, string $newPassword): bool {
        $stmt = db()->prepare('UPDATE users SET password = ? WHERE user_id = ?');
        return $stmt->execute([
            password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]),
            $id
        ]);
    }

    /**
     * Check if an email already exists (for registration).
     */
    public static function emailExists(string $email, int $excludeId = 0): bool {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE email = ? AND user_id != ? LIMIT 1');
        $stmt->execute([$email, $excludeId]);
        return (bool) $stmt->fetch();
    }

    /**
     * Check if student_number already exists.
     */
    public static function studentNumberExists(string $number, int $excludeId = 0): bool {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE student_number = ? AND user_id != ? LIMIT 1');
        $stmt->execute([$number, $excludeId]);
        return (bool) $stmt->fetch();
    }

    /**
     * Get unread notification count.
     */
    public static function unreadNotificationCount(int $userId): int {
        $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Get recent notifications for a user.
     */
    public static function getNotifications(int $userId, int $limit = 10): array {
        $stmt = db()->prepare('
            SELECT * FROM notifications
            WHERE user_id = ?
            ORDER BY created_at DESC
            LIMIT ?
        ');
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * Mark all notifications as read.
     */
    public static function markNotificationsRead(int $userId): void {
        $stmt = db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
        $stmt->execute([$userId]);
    }

    /**
     * Push a notification to a list of users.
     */
    public static function pushNotification(array $userIds, string $type, string $title, string $message, string $link = ''): void {
        $stmt = db()->prepare('
            INSERT INTO notifications (user_id, type, title, message, link)
            VALUES (?, ?, ?, ?, ?)
        ');
        foreach ($userIds as $uid) {
            $stmt->execute([$uid, $type, $title, $message, $link]);
        }
    }

    /**
     * Authenticate: verify email/password, return user or false.
     */
    public static function authenticate(string $email, string $password): array|false {
        $user = self::findByEmail($email);
        if (!$user) return false;
        return password_verify($password, $user['password']) ? $user : false;
    }

    /**
     * Write user data into session.
     */
    public static function loginSession(array $user): void {
        $_SESSION['user_is_admin'] = $user['is_admin'] ?? 0;
        $_SESSION['user_avatar'] = $user['avatar'] ?? '';
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['user_id'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['full_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['first_name']= $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['email']     = $user['email'];
        $_SESSION['year_level']= $user['year_level'] ?? '';
        $_SESSION['avatar']    = $user['avatar'] ?? null;
        $_SESSION['user_avatar'] = $user['avatar'] ?? null;
        $_SESSION['user_is_admin'] = $user['is_admin'] ?? 0;
        $_SESSION['last_regeneration'] = time();
    }
}
