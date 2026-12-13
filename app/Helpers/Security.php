<?php
/**
 * DENTAL PRO - Security Helper
 * Handles CSRF, Input Sanitization, Password Hashing, Rate Limiting, and Audit Logging
 */

require_once __DIR__ . '/../../config/database.php';

class Security {

    /**
     * Sanitize string output for XSS prevention
     */
    public static function e(?string $string): string {
        return htmlspecialchars((string)$string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Generate or return active CSRF token
     */
    public static function csrfToken(): string {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Validate submitted CSRF token
     */
    public static function validateCsrf(?string $token): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($token) || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Render hidden CSRF form input
     */
    public static function csrfField(): string {
        $token = self::csrfToken();
        return '<input type="hidden" name="csrf_token" value="' . self::e($token) . '">';
    }

    /**
     * Secure Password Hashing
     */
    public static function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
    }

    /**
     * Verify Password against Hash
     */
    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }

    /**
     * Rate Limiting for Login Attempts (Max 5 attempts in 15 minutes)
     */
    public static function checkRateLimit(string $ip, string $username): bool {
        $db = getDB();
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM login_attempts 
            WHERE (ip_address = :ip OR username = :username) 
              AND success = 0 
              AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
        ");
        $stmt->execute([':ip' => $ip, ':username' => $username]);
        $attempts = (int)$stmt->fetchColumn();

        return $attempts < 5;
    }

    /**
     * Record login attempt
     */
    public static function recordLoginAttempt(string $ip, string $username, bool $success): void {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                INSERT INTO login_attempts (ip_address, username, attempted_at, success) 
                VALUES (:ip, :username, NOW(), :success)
            ");
            $stmt->execute([
                ':ip' => $ip,
                ':username' => $username,
                ':success' => $success ? 1 : 0
            ]);
        } catch (Exception $e) {
            // Fail gracefully
        }
    }

    /**
     * Reset login attempts on successful authentication
     */
    public static function resetLoginAttempts(string $ip, string $username): void {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                DELETE FROM login_attempts 
                WHERE ip_address = :ip OR username = :username
            ");
            $stmt->execute([':ip' => $ip, ':username' => $username]);
        } catch (Exception $e) {
            // Fail gracefully
        }
    }

    /**
     * Write an Audit Log entry for sensitive and core operations
     */
    public static function logAudit(?int $userId, string $action, string $module, ?int $recordId = null, $oldValues = null, $newValues = null): void {
        try {
            $db = getDB();
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $ua = mb_substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 255);

            $stmt = $db->prepare("
                INSERT INTO audit_logs (user_id, action, module, record_id, old_values, new_values, ip_address, user_agent, created_at)
                VALUES (:user_id, :action, :module, :record_id, :old_values, :new_values, :ip, :ua, NOW())
            ");

            $stmt->execute([
                ':user_id' => $userId,
                ':action' => $action,
                ':module' => $module,
                ':record_id' => $recordId,
                ':old_values' => $oldValues ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
                ':new_values' => $newValues ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
                ':ip' => $ip,
                ':ua' => $ua
            ]);
        } catch (Exception $e) {
            // Fail gracefully
        }
    }
}
