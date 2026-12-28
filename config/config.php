<?php
/**
 * KTV RUSH — Application Configuration
 * Copy this file's settings into your environment or edit credentials here.
 */

declare(strict_types=1);

define('APP_NAME', 'KTV RUSH');
define('APP_VERSION', '1.0.0');
define('BASE_PATH', dirname(__DIR__));

// ---------------------------------------------------------------------------
// Database credentials — EDIT THESE for your MariaDB/MySQL server
// ---------------------------------------------------------------------------
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'ktv_rush');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// ---------------------------------------------------------------------------
// Session security
// ---------------------------------------------------------------------------
define('SESSION_NAME', 'ktvrush_session');
define('SESSION_LIFETIME', 3600 * 8); // 8 hours

// ---------------------------------------------------------------------------
// URL paths (adjust if installed in a subdirectory)
// ---------------------------------------------------------------------------
define('PUBLIC_URL', '/public');
define('STAFF_URL', '/staff');
define('MANAGER_URL', '/manager');
define('ASSET_URL', PUBLIC_URL . '/assets');

// ---------------------------------------------------------------------------
// Role codes (must match `roles` table)
// ---------------------------------------------------------------------------
define('ROLE_CLIENT', 'client');
define('ROLE_STAFF', 'staff');
define('ROLE_ADMIN', 'admin');

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Manila');
