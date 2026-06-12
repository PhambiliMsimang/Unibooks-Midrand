<?php
/**
 * UniBooks Midrand - Central configuration.
 *
 * Local (XAMPP/MAMP) defaults are used unless the app detects it is running
 * on InfinityFree, in which case the live credentials below are used.
 * Edit the LIVE_* values after you create the MySQL database in the
 * InfinityFree control panel.
 */

// ---- Environment detection -------------------------------------------------
// InfinityFree hostnames contain "infinityfree" / "epizy" / "rf.gd" etc.
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$isLive = !in_array($host, ['localhost', '127.0.0.1', 'localhost:8000'], true)
          && strpos($host, 'localhost') === false;

if ($isLive) {
    // ---- InfinityFree (production) ----  EDIT THESE AFTER DEPLOYMENT
    // Values are shown in InfinityFree control panel -> MySQL Databases.
    define('DB_HOST', 'sqlXXX.infinityfree.com');
    define('DB_NAME', 'if0_XXXXXXXX_unibooks');
    define('DB_USER', 'if0_XXXXXXXX');
    define('DB_PASS', 'your_db_password');
} else {
    // ---- Local development (XAMPP default) ----
    define('DB_HOST', '127.0.0.1');
    define('DB_NAME', 'unibooks');
    define('DB_USER', 'root');
    define('DB_PASS', '');
}

define('DB_CHARSET', 'utf8mb4');

// ---- App settings ----------------------------------------------------------
define('APP_NAME', 'UniBooks Midrand');
define('APP_TAGLINE', 'Safe student textbook trade for Midrand campuses');

// Escrow / platform fee (kept inside the local academic community).
define('PLATFORM_FEE_PERCENT', 5);

// Upload settings for book cover photos.
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('UPLOAD_URL', 'assets/uploads/');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024); // 2 MB
$GLOBALS['ALLOWED_IMAGE_TYPES'] = ['image/jpeg', 'image/png', 'image/webp'];

// Show errors locally, hide on live.
if ($isLive) {
    error_reporting(0);
    ini_set('display_errors', '0');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

date_default_timezone_set('Africa/Johannesburg');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
