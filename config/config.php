<?php
/**
 * Esprutingkle Beach Cafe - Core Configuration (GitHub-Safe)
 * Villavert - Jimenez, Hamtic, Antique
 *
 * Local secrets go in config/config.local.php (gitignored).
 * Production hosts (Railway, Render, cPanel) can set environment variables.
 */

if (file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

if (!defined('APP_NAME')) {
    define('APP_NAME', 'Esprutingkle Beach Cafe');
    define('APP_LOCATION', 'Villavert - Jimenez, Hamtic, Antique');
    define('APP_PHONE', '09209384106');
    define('APP_EMAIL', 'esprutingkle@yahoo.com.ph');
    define('APP_FACEBOOK', 'https://www.facebook.com/profile.php?id=100092567320759');
    define('APP_HOURS', 'Daily: 7:00 AM – 10:00 PM');

    // Support single MYSQL_URL connection string (e.g., Railway ${{MySQL.MYSQL_URL}})
    $mysqlUrl = getenv('MYSQL_URL') ?: (getenv('DATABASE_URL') ?: '');
    $parsedUrl = $mysqlUrl ? parse_url($mysqlUrl) : [];

    // MySQL / MariaDB Database Settings (supports Railway/Render env vars or XAMPP defaults)
    if (!defined('DB_HOST')) define('DB_HOST', getenv('ESP_DB_HOST') ?: (getenv('MYSQLHOST') ?: ($parsedUrl['host'] ?? '127.0.0.1')));
    if (!defined('DB_PORT')) define('DB_PORT', getenv('ESP_DB_PORT') ?: (getenv('MYSQLPORT') ?: (isset($parsedUrl['port']) ? (string)$parsedUrl['port'] : '3306')));
    if (!defined('DB_NAME')) define('DB_NAME', getenv('ESP_DB_NAME') ?: (getenv('MYSQLDATABASE') ?: (isset($parsedUrl['path']) ? ltrim($parsedUrl['path'], '/') : 'esprutingkle_cafe')));
    if (!defined('DB_USER')) define('DB_USER', getenv('ESP_DB_USER') ?: (getenv('MYSQLUSER') ?: ($parsedUrl['user'] ?? 'root')));
    if (!defined('DB_PASS')) define('DB_PASS', getenv('ESP_DB_PASS') !== false ? getenv('ESP_DB_PASS') : (getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : ($parsedUrl['pass'] ?? '')));
    if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

    // Gmail SMTP Settings (override in config/config.local.php or via host Environment Variables)
    if (!defined('SMTP_ENABLED')) define('SMTP_ENABLED', filter_var(getenv('ESP_SMTP_ENABLED') ?: 'false', FILTER_VALIDATE_BOOLEAN));
    if (!defined('SMTP_HOST')) define('SMTP_HOST', getenv('ESP_SMTP_HOST') ?: 'smtp.gmail.com');
    if (!defined('SMTP_PORT')) define('SMTP_PORT', (int)(getenv('ESP_SMTP_PORT') ?: 587));
    if (!defined('SMTP_USERNAME')) define('SMTP_USERNAME', getenv('ESP_SMTP_USER') ?: '');
    if (!defined('SMTP_PASSWORD')) define('SMTP_PASSWORD', getenv('ESP_SMTP_PASS') ?: '');
    if (!defined('SMTP_FROM_EMAIL')) define('SMTP_FROM_EMAIL', getenv('ESP_SMTP_FROM') ?: 'esprutingkle@yahoo.com.ph');
    if (!defined('SMTP_FROM_NAME')) define('SMTP_FROM_NAME', 'Esprutingkle Beach Cafe');

    // Dev Mode: reveals OTP preview when SMTP_ENABLED is false
    if (!defined('DEV_MAIL_PREVIEW')) define('DEV_MAIL_PREVIEW', !SMTP_ENABLED);

    // Security & Session Settings
    if (!defined('OTP_EXPIRY_MINUTES')) define('OTP_EXPIRY_MINUTES', 15);
    if (!defined('SESSION_LIFETIME')) define('SESSION_LIFETIME', 86400);

    date_default_timezone_set('Asia/Manila');
}
