<?php
// ============================================================
// src/helpers/functions.php
// ClassHub - Global Helper Functions
// ============================================================

/**
 * Sanitize output to prevent XSS.
 */
function e(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Redirect to a URL and exit.
 */
function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

/**
 * Check if user is authenticated.
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user role.
 */
function userRole(): string {
    return $_SESSION['role'] ?? '';
}

/**
 * Check if current user is an Instructor.
 */
function isInstructor(): bool {
    return userRole() === 'Instructor';
}

/**
 * Check if current user is a Student.
 */
function isAdmin(): bool {
    return ($_SESSION['user_is_admin'] ?? 0) == 1;
}

function isStudent(): bool {
    return userRole() === 'Student';
}

/**
 * Generate and verify CSRF tokens.
 */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Validate a CSRF token from POST data or JSON body; die on failure.
 */
function requireCsrf(): void {
    $token = $_POST['csrf_token']
          ?? (json_decode(file_get_contents('php://input'), true)['csrf_token'] ?? '');
    if (!verifyCsrf($token)) {
        http_response_code(403);
        jsonResponse(['success' => false, 'message' => 'Invalid security token. Please refresh.']);
    }
}

/**
 * Output a JSON response and exit.
 */
function jsonResponse(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Format a datetime string for display.
 */
function formatDate(string $datetime, string $format = 'M d, Y'): string {
    return date($format, strtotime($datetime));
}

function formatDateTime(string $datetime): string {
    return date('M d, Y g:i A', strtotime($datetime));
}

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    return match(true) {
        $diff < 60     => 'just now',
        $diff < 3600   => floor($diff / 60) . 'm ago',
        $diff < 86400  => floor($diff / 3600) . 'h ago',
        $diff < 604800 => floor($diff / 86400) . 'd ago',
        default        => formatDate($datetime),
    };
}

/**
 * Check if a deadline has passed.
 */
function isPastDeadline(string $deadline): bool {
    return strtotime($deadline) < time();
}

/**
 * Truncate text with ellipsis.
 */
function truncate(string $text, int $length = 100): string {
    return mb_strlen($text) > $length
        ? mb_substr($text, 0, $length) . '…'
        : $text;
}

/**
 * Generate initials avatar from name.
 */
function getInitials(string $firstName, string $lastName): string {
    return strtoupper(mb_substr($firstName, 0, 1) . mb_substr($lastName, 0, 1));
}

/**
 * Get a color class based on submission status.
 */
function statusBadgeClass(string $status): string {
    return match($status) {
        'Submitted' => 'badge-submitted',
        'Late'      => 'badge-late',
        'Graded'    => 'badge-graded',
        'Returned'  => 'badge-returned',
        default     => 'badge-default',
    };
}

/**
 * Safe file upload handler. Returns filename on success, false on failure.
 */
function handleFileUpload(array $file, string $prefix = 'file'): string|false {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return false;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
        return false;
    }
    $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destination = UPLOAD_DIR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return false;
    }
    return $filename;
}
