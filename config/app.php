<?php
/**
 * DENTAL PRO - Application Configuration
 */

if (!defined('DENTAL_PRO_INIT')) {
    define('DENTAL_PRO_INIT', true);
}

// Timezone
date_default_timezone_set('Asia/Gaza');

// App Info
define('APP_NAME', 'DENTAL PRO');
define('APP_VERSION', '1.0.0');
define('APP_DESCRIPTION', 'نظام إدارة عيادة الأسنان المتكامل');

// Default Currency (Palestinian Shekel)
define('DEFAULT_CURRENCY_SYMBOL', '₪');
define('DEFAULT_CURRENCY_CODE', 'ILS');

// Session config
define('SESSION_LIFETIME', 86400); // 24 hours

// Helper to determine base URL dynamically for localhost / LAN / subfolders
if (!function_exists('base_url')) {
    function base_url(string $path = ''): string {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? "https://" : "http://";
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        
        // Find project script name directory
        $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        $scriptDir = str_replace('\\', '/', $scriptDir);
        $base = rtrim($protocol . $host . $scriptDir, '/');
        
        $path = ltrim($path, '/');
        return $path ? "$base/$path" : $base;
    }
}

// Helper to resolve route URL
if (!function_exists('route_url')) {
    function route_url(string $route = '', array $params = []): string {
        $baseUrl = base_url();
        $query = array_merge(['route' => $route], $params);
        return $baseUrl . '/index.php?' . http_build_query($query);
    }
}

// Asset URL helper (works from both root index.php and public/index.php)
if (!function_exists('asset_url')) {
    function asset_url(string $asset = ''): string {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $prefix = (str_ends_with(rtrim($scriptDir, '/'), '/public')) ? 'assets/' : 'public/assets/';
        return base_url($prefix . ltrim($asset, '/'));
    }
}
