<?php
// ============================================================
// src/middleware/AuthMiddleware.php — ClassHub v2
// ============================================================

class AuthMiddleware {

    public static function requireAuth(): void {
        if (!isLoggedIn()) {
            $_SESSION['redirect_after_login'] = APP_URL . $_SERVER['REQUEST_URI'];
            redirect(APP_URL . '/login.php');
        }
        // Session regeneration every 5 min
        if (!empty($_SESSION['last_regen']) && time() - $_SESSION['last_regen'] > 300) {
            session_regenerate_id(true);
            $_SESSION['last_regen'] = time();
        }
    }

    public static function guestOnly(): void {
        if (isLoggedIn()) redirect(APP_URL . '/dashboard.php');
    }
}
