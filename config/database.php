<?php
/**
 * DENTAL PRO - Dental Clinic Management System
 * Unified Database Connection File (Singleton Pattern)
 * 
 * Strict Single Connection: All Models, Services, and Controllers must use this connection.
 */

if (!defined('DENTAL_PRO_INIT')) {
    define('DENTAL_PRO_INIT', true);
}

class Database {
    private static ?PDO $instance = null;

    private const DB_HOST = '127.0.0.1';
    private const DB_PORT = '3306';
    private const DB_NAME = 'dental_pro';
    private const DB_USER = 'root';
    private const DB_PASS = '';
    private const DB_CHARSET = 'utf8mb4';

    /**
     * Private constructor to prevent direct instantiation
     */
    private function __construct() {}

    /**
     * Get the single shared PDO instance
     */
    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $dsn = sprintf(
                "mysql:host=%s;port=%s;dbname=%s;charset=%s",
                self::DB_HOST,
                self::DB_PORT,
                self::DB_NAME,
                self::DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ];

            try {
                self::$instance = new PDO($dsn, self::DB_USER, self::DB_PASS, $options);
            } catch (PDOException $e) {
                // Log the real error securely outside public view
                $logDir = dirname(__DIR__) . '/storage/logs';
                if (!is_dir($logDir)) {
                    @mkdir($logDir, 0755, true);
                }
                $logMessage = "[" . date('Y-m-d H:i:s') . "] Database Connection Error: " . $e->getMessage() . PHP_EOL;
                @file_put_contents($logDir . '/db_errors.log', $logMessage, FILE_APPEND);

                // Show safe user-friendly message without leaking database credentials or host
                http_response_code(500);
                require_once dirname(__DIR__) . '/resources/views/errors/db_error.php';
                exit;
            }
        }

        return self::$instance;
    }

    /**
     * Prevent cloning of the instance
     */
    private function __clone() {}

    /**
     * Prevent unserializing of the instance
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

// Global helper function for obtaining the connection conveniently
if (!function_exists('getDB')) {
    function getDB(): PDO {
        return Database::getConnection();
    }
}
