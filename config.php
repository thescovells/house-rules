<?php
/**
 * House Rules - AI-First Brand Guidelines System
 * Configuration & Isolation Setup
 *
 * Target Environment: scovell.xyz/house-rules/
 */

// 1. Session Isolation
// Cross-app isolation: unique session name and strict cookie path
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_name('house_rules_session');

    $cookiePath = '/house-rules/';
    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

    session_set_cookie_params([
        'lifetime' => 86400 * 30, // 30 days
        'path' => $cookiePath,
        'domain' => '',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// 2. Base Paths & URL Constants
define('APP_NAME', 'House Rules');
define('APP_VERSION', '2.0.0');
define('APP_DIR', __DIR__);
define('BASE_PATH', '/house-rules');
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('CACHE_DIR', __DIR__ . '/cache');

// 3. Database Credentials (Auto-load shared scovell.xyz config or local override)
$sharedDbConfig = dirname(__DIR__) . '/api/db-config.php';
if (is_file($sharedDbConfig)) {
    require_once $sharedDbConfig;
}
$localDbConfig = __DIR__ . '/config.local.php';
if (is_file($localDbConfig)) {
    require_once $localDbConfig;
}

if (!defined('DB_HOST')) define('DB_HOST', getenv('HOUSE_RULES_DB_HOST') ?: getenv('BRANDY_DB_HOST') ?: 'localhost');
if (!defined('DB_USER')) define('DB_USER', getenv('HOUSE_RULES_DB_USER') ?: getenv('BRANDY_DB_USER') ?: '');
if (!defined('DB_PASS')) define('DB_PASS', getenv('HOUSE_RULES_DB_PASS') ?: getenv('BRANDY_DB_PASS') ?: '');
if (!defined('DB_NAME')) define('DB_NAME', getenv('HOUSE_RULES_DB_NAME') ?: getenv('BRANDY_DB_NAME') ?: 'scovell');
// Preserve existing MySQL table prefix so live tables remain intact
define('DB_PREFIX', 'brandy_');

// 4. Default AI Model
define('DEFAULT_GEMINI_MODEL', 'gemini-3.7-flash');

// Ensure necessary directories exist
if (!is_dir(UPLOAD_DIR)) {
    @mkdir(UPLOAD_DIR, 0755, true);
}
if (!is_dir(CACHE_DIR)) {
    @mkdir(CACHE_DIR, 0755, true);
}
