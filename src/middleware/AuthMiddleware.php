<?php
// ============================================================
// src/middleware/AuthMiddleware.php
// ClassHub - Authentication & Role Guard
// ============================================================

class AuthMiddleware {

    /**
     * Ensure user is authenticated; redirect to login if not.
     */
    public static function requireAuth(): void {
        if (!isLoggedIn()) {
            // Store the intended URL for post-login redirect
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
            redirect(APP_URL . '/login.php');
        }
        // Regenerate session ID periodically to prevent fixation
        if (empty($_SESSION['last_regeneration']) ||
            (time() - $_SESSION['last_regeneration']) > 300) {
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        }
    }

    /**
     * Ensure user has Instructor role.
     */
    public static function requireInstructor(): void {
        self::requireAuth();
        if (!isInstructor()) {
            redirect(APP_URL . '/dashboard.php');
        }
    }

    /**
     * Ensure user has Student role.
     */
    public static function requireStudent(): void {
        self::requireAuth();
        if (!isStudent()) {
            redirect(APP_URL . '/dashboard.php');
        }
    }

    /**
     * Prevent authenticated users from seeing login/register pages.
     */
    public static function guestOnly(): void {
        if (isLoggedIn()) {
            redirect(APP_URL . '/dashboard.php');
        }
    }
}
