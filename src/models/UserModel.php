<?php
// ============================================================
// src/models/UserModel.php — ClassHub v2
// ============================================================

class UserModel {

    public static function findByEmail(string $email): array|false {
        $stmt = db()->prepare('SELECT * FROM users WHERE email=? AND is_active=1 LIMIT 1');
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public static function findById(int $id): array|false {
        $stmt = db()->prepare('SELECT * FROM users WHERE user_id=? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public static function create(array $data): int {
        $stmt = db()->prepare('INSERT INTO users (first_name,last_name,email,password) VALUES (?,?,?,?)');
        $stmt->execute([
            $data['first_name'],
            $data['last_name'],
            $data['email'],
            password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
        ]);
        return (int)db()->lastInsertId();
    }

    public static function update(int $id, array $data): bool {
        $fields = []; $params = [];
        foreach (['first_name','last_name','email','avatar','bio','phone'] as $f) {
            if (isset($data[$f])) { $fields[] = "$f=?"; $params[] = $data[$f]; }
        }
        if (empty($fields)) return false;
        $params[] = $id;
        return db()->prepare('UPDATE users SET '.implode(',',$fields).' WHERE user_id=?')->execute($params);
    }

    public static function updatePassword(int $id, string $pw): bool {
        return db()->prepare('UPDATE users SET password=? WHERE user_id=?')
                   ->execute([password_hash($pw, PASSWORD_BCRYPT, ['cost'=>12]), $id]);
    }

    public static function emailExists(string $email, int $excludeId = 0): bool {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE email=? AND user_id!=? LIMIT 1');
        $stmt->execute([$email, $excludeId]);
        return (bool)$stmt->fetch();
    }

    public static function authenticate(string $email, string $password): array|false {
        $user = self::findByEmail($email);
        if (!$user) return false;
        return password_verify($password, $user['password']) ? $user : false;
    }

    public static function loginSession(array $user): void {
        session_regenerate_id(true);
        $_SESSION['user_id']    = $user['user_id'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name']  = $user['last_name'];
        $_SESSION['full_name']  = $user['first_name'].' '.$user['last_name'];
        $_SESSION['email']      = $user['email'];
        $_SESSION['user_avatar']= $user['avatar'] ?? null;
        $_SESSION['last_regen'] = time();
    }

    public static function unreadNotifications(int $userId): int {
        $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    public static function getNotifications(int $userId, int $limit = 15): array {
        $stmt = db()->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT ?');
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll();
    }

    public static function markNotificationsRead(int $userId): void {
        db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$userId]);
    }

    public static function pushNotification(array $userIds, string $type, string $title, string $msg, string $link = ''): void {
        $stmt = db()->prepare('INSERT INTO notifications (user_id,type,title,message,link) VALUES (?,?,?,?,?)');
        foreach ($userIds as $uid) $stmt->execute([$uid, $type, $title, $msg, $link]);
    }
}
