<?php
function e(mixed $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function redirect(string $url): never {
    header('Location: ' . $url); exit;
}

function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}

function currentUserId(): int {
    return (int)($_SESSION['user_id'] ?? 0);
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function requireCsrf(): void {
    $body = getJsonBody();
    $token = $_POST['csrf_token'] ?? $body['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verifyCsrf($token)) {
        http_response_code(403);
        jsonResponse(['success' => false, 'message' => 'Invalid security token. Please refresh.']);
    }
}

function getJsonBody(): array {
    if (!isset($GLOBALS['_JSON_BODY'])) {
        $GLOBALS['_JSON_BODY'] = json_decode(file_get_contents('php://input'), true) ?? [];
    }
    return $GLOBALS['_JSON_BODY'];
}

function jsonResponse(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function formatDate(string $dt, string $fmt = 'M d, Y'): string {
    return date($fmt, strtotime($dt));
}

function formatDateTime(string $dt): string {
    return date('M d, Y g:i A', strtotime($dt));
}

function timeAgo(string $dt): string {
    $diff = time() - strtotime($dt);
    return match(true) {
        $diff < 60     => 'just now',
        $diff < 3600   => floor($diff/60).'m ago',
        $diff < 86400  => floor($diff/3600).'h ago',
        $diff < 604800 => floor($diff/86400).'d ago',
        default        => formatDate($dt),
    };
}

function isPastDeadline(string $deadline): bool {
    return strtotime($deadline) < time();
}

function truncate(string $text, int $len = 100): string {
    return mb_strlen($text) > $len ? mb_substr($text, 0, $len).'…' : $text;
}

function getInitials(string $first, string $last): string {
    return strtoupper(mb_substr($first,0,1).mb_substr($last,0,1));
}

function generateClassCode(int $len = 7): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < $len; $i++) {
        $code .= $chars[random_int(0, strlen($chars)-1)];
    }
    return $code;
}

function facultyInitials(?string $faculty, string $fallbackFirst = '', string $fallbackLast = ''): string {
    $faculty = trim((string)$faculty);
    if ($faculty !== '') {
        // Format is "LASTNAME, FIRSTNAME" -> take first letter of each part
        $parts = preg_split('/[,\s]+/', $faculty);
        $parts = array_values(array_filter($parts));
        if (count($parts) >= 2) {
            // "LASTNAME, FIRSTNAME" => first letter of FIRSTNAME + first letter of LASTNAME
            return strtoupper(mb_substr($parts[1],0,1) . mb_substr($parts[0],0,1));
        }
        if (count($parts) === 1) {
            return strtoupper(mb_substr($parts[0],0,2));
        }
    }
    return strtoupper(mb_substr($fallbackFirst,0,1) . mb_substr($fallbackLast,0,1));
}
