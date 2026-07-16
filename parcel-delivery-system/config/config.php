<?php
/**
 * Global application configuration and bootstrap.
 * This file is included at the top of every page.
 */

// ---- session cookie hardening (must run before session_start) ----
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---- error visibility (turn off display_errors in production) ----
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// ---- app-wide constants ----
define('APP_NAME', 'ParcelTrack');
define('BASE_URL', '/parcel-delivery-system');
define('UPLOAD_DIR_PHOTOS', __DIR__ . '/../assets/uploads/delivery_photos/');
define('UPLOAD_DIR_PROFILE', __DIR__ . '/../assets/uploads/profile_photos/');
define('UPLOAD_URL_PHOTOS', BASE_URL . '/assets/uploads/delivery_photos/');
define('UPLOAD_URL_PROFILE', BASE_URL . '/assets/uploads/profile_photos/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5 MB safety cap (images are compressed client-side first)
define('LOCATION_UPDATE_INTERVAL', 15); // seconds, used by rider.js

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
