<?php
/**
 * DENTAL PRO - Session Helper
 * Manages secure sessions, authentication state, flash notifications, and permission checks
 */

require_once __DIR__ . '/../../config/database.php';

class Session {

    /**
     * Start secure session with modern security headers & cookie parameters
     */
    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            $cookieParams = [
                'lifetime' => 86400,
                'path' => '/',
                'domain' => '',
                'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                'httponly' => true,
                'samesite' => 'Lax'
            ];
            session_set_cookie_params($cookieParams);
            ini_set('session.use_strict_mode', '1');
            session_start();
        }
    }

    /**
     * Authenticate and bind user into session with regenerated ID
     */
    public static function login(array $user): void {
        self::start();
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role_id'] = $user['role_id'];
        $_SESSION['role_slug'] = $user['role_slug'];
        $_SESSION['role_name'] = $user['role_name'];
        $_SESSION['logged_in_at'] = time();

        // Load permissions for this user role
        self::loadPermissions($user['role_id']);
    }

    /**
     * Load permissions from DB into session cache
     */
    public static function loadPermissions(int $roleId): void {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT p.slug 
                FROM permissions p
                INNER JOIN role_permissions rp ON rp.permission_id = p.id
                WHERE rp.role_id = :role_id
            ");
            $stmt->execute([':role_id' => $roleId]);
            $_SESSION['permissions'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) {
            $_SESSION['permissions'] = [];
        }
    }

    /**
     * Check if user is logged in
     */
    public static function check(): bool {
        self::start();
        return !empty($_SESSION['user_id']);
    }

    /**
     * Get logged-in user info
     */
    public static function user(): ?array {
        self::start();
        if (!self::check()) {
            return null;
        }
        return [
            'id' => $_SESSION['user_id'],
            'full_name' => $_SESSION['user_name'] ?? '',
            'username' => $_SESSION['username'] ?? '',
            'role_id' => $_SESSION['role_id'] ?? 0,
            'role_slug' => $_SESSION['role_slug'] ?? '',
            'role_name' => $_SESSION['role_name'] ?? '',
        ];
    }

    /**
     * Get user ID
     */
    public static function id(): ?int {
        return self::check() ? (int)$_SESSION['user_id'] : null;
    }

    /**
     * Check if current user has a specific permission
     */
    public static function can(string $permissionSlug): bool {
        self::start();
        if (!self::check()) {
            return false;
        }
        // Super Admin has all permissions
        if (($_SESSION['role_slug'] ?? '') === 'super_admin') {
            return true;
        }
        $perms = $_SESSION['permissions'] ?? [];
        return in_array($permissionSlug, $perms, true);
    }

    /**
     * Check user role
     */
    public static function isRole(string $roleSlug): bool {
        self::start();
        return ($_SESSION['role_slug'] ?? '') === $roleSlug;
    }

    /**
     * Terminate session (Logout)
     */
    public static function logout(): void {
        self::start();
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        session_destroy();
    }

    /**
     * Set a flash message
     */
    public static function setFlash(string $type, string $message): void {
        self::start();
        $_SESSION['flash'][$type][] = $message;
    }

    /**
     * Retrieve and clear flash messages
     */
    public static function getFlash(): array {
        self::start();
        $flash = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $flash;
    }
}
