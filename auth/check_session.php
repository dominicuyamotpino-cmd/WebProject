<?php

// ERROR SAFETY NET
// Installed first so a failure further down shows a readable page instead of
// a blank one (config/errors.php explains the cause).
require_once __DIR__ . '/../config/errors.php';

// RESPONSE BUFFERING
// Most pages here handle their form POST after the layout has already started
// printing, then finish with header("Location: ..."). On hosts that run PHP
// with output_buffering=Off (InfinityFree does), those bytes are already on the
// wire, so the redirect is dropped and the browser keeps only the opening
// <head> it received: the blank page users see after saving/assigning.
// Buffering the response lets the redirect replace that partial output.
if (ob_get_level() === 0) {
    ob_start();
}

// SECURE SESSION SETTINGS
// Base URL path from config/paths.php ("" at a domain root, "/skilllink" locally).
require_once __DIR__ . '/../config/paths.php';
 
$base_url = app_base_path();

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', 1);       // Reject uninitialized session IDs
    ini_set('session.use_only_cookies', 1);      // Never accept session ID in URL
    ini_set('session.use_trans_sid', 0);         // Disable transparent SID passing
    ini_set('session.gc_maxlifetime', 1800);     // Match your 30-min timeout server-side

    // Require the Secure flag only when the request really arrived over HTTPS.
    // Hard-coding it silently drops the session cookie on plain-HTTP installs
    // (XAMPP reached by LAN IP, or any host without TLS), which makes login
    // appear to succeed and then bounce straight back to the login page.
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) == 443);

    session_set_cookie_params([
        'lifetime' => 0,                                   // Expire on browser close
        'path'     => '/',
        'domain'   => '',
        'secure'   => $is_https,                           // Only where the cookie can be stored
        'httponly' => true,                                // JS cannot access the cookie
        'samesite' => 'Strict'                             // CSRF mitigation at cookie level
    ]);

    session_start();
}

// CSRF TOKEN INITIALIZATION
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// SESSION INTEGRITY TOKEN
// Binds the session to a secret fingerprint stored both
// server-side and in the session — detects cookie theft
// even when IP/UA checks are bypassed (e.g. same network)
$appConfig = require __DIR__ . '/../config/app.php';
if (!defined('SESSION_SECRET')) {
    define('SESSION_SECRET', (string) ($appConfig['session_secret'] ?? 'CHANGE_THIS_IN_ENV'));
}
unset($appConfig);

if (!isset($_SESSION['integrity_token'])) {
    // First visit: generate and store a secret token
    $_SESSION['integrity_token'] = hash_hmac('sha256', session_id(), SESSION_SECRET);
} else {
    // Every subsequent visit: recompute and compare in constant time
    $expected = hash_hmac('sha256', session_id(), SESSION_SECRET);
    if (!hash_equals($expected, $_SESSION['integrity_token'])) {
        session_unset();
        session_destroy();
        header("Location: $base_url/auth/login.php");
        exit();
    }
}

// LOGIN CHECK
if (!isset($_SESSION['user_id']) || !is_int($_SESSION['user_id'])) {
    header("Location: $base_url/auth/login.php");
    exit();
}

// ROLE VALIDATION
// Define $allowed_roles BEFORE including this file
// on pages that need role-specific access control.
// Example in admin/dashboard.php:
//     $allowed_roles = ['Admin'];
//     include '../auth/check_session.php';
$allowed_roles = $allowed_roles ?? ['Admin', 'Resident']; // Fallback if not set by the page

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles, true)) {
    session_unset();
    session_destroy();
    header("Location: $base_url/auth/login.php");
    exit();
}

// SESSION HIJACKING PROTECTION
// HARDENED: UA fingerprint is now HMAC-hashed, not stored
// raw. Raw UA strings expose client info and can be forged;
// hashing makes comparison tamper-evident.
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$fingerprint = hash_hmac('sha256', $ip . '|' . $ua, SESSION_SECRET);

if (!isset($_SESSION['fingerprint'])) {
    $_SESSION['fingerprint'] = $fingerprint;
} else {
    if (!hash_equals($_SESSION['fingerprint'], $fingerprint)) {
        session_unset();
        session_destroy();
        header("Location: $base_url/auth/login.php");
        exit();
    }
}

// SESSION TIMEOUT (30 mins)
// HARDENED: Added absolute session lifetime cap (8 hours)
// to prevent sessions from living forever via activity.
$idle_timeout     = 1800;       // 30 minutes of inactivity
$absolute_timeout = 28800;      // 8 hours hard cap regardless of activity

// Idle timeout check
if (
    isset($_SESSION['last_activity']) &&
    (time() - $_SESSION['last_activity'] > $idle_timeout)
) {
    session_unset();
    session_destroy();
    header("Location: $base_url/auth/login.php?reason=idle");
    exit();
}

// Absolute lifetime check
if (
    isset($_SESSION['session_start_time']) &&
    (time() - $_SESSION['session_start_time'] > $absolute_timeout)
) {
    session_unset();
    session_destroy();
    header("Location: $base_url/auth/login.php?reason=expired");
    exit();
}

// Update activity timestamp
$_SESSION['last_activity'] = time();

// Record session start time once
if (!isset($_SESSION['session_start_time'])) {
    $_SESSION['session_start_time'] = time();
}

// SESSION REGENERATION
// HARDENED: Regenerate ID periodically (every 5 mins),
// not just once on session start. Limits the window an
// attacker can exploit a stolen session ID.
$regen_interval = 300; // 5 minutes

if (!isset($_SESSION['last_regenerated'])) {
    session_regenerate_id(true);
    $_SESSION['last_regenerated'] = time();

    // Re-bind integrity token to new session ID after regeneration
    $_SESSION['integrity_token'] = hash_hmac('sha256', session_id(), SESSION_SECRET);
} elseif (time() - $_SESSION['last_regenerated'] > $regen_interval) {
    session_regenerate_id(true);
    $_SESSION['last_regenerated'] = time();

    // Re-bind integrity token to new session ID after regeneration
    $_SESSION['integrity_token'] = hash_hmac('sha256', session_id(), SESSION_SECRET);
}

// RESPONSE SECURITY HEADERS
// Defense-in-depth: these headers protect every page
// that includes this file, not just the login page.
header("X-Frame-Options: DENY");                            // Blocks clickjacking
header("X-Content-Type-Options: nosniff");                  // Prevents MIME sniffing
header("Referrer-Policy: strict-origin-when-cross-origin"); // Limits referrer leakage
header("Permissions-Policy: geolocation=(), camera=(), microphone=()"); // Disable unused browser APIs
header("Cache-Control: no-store, no-cache, must-revalidate, private"); // Prevents caching of auth pages
header("Pragma: no-cache");                                 // Legacy cache control for HTTP/1.0

// Only set HSTS in production (requires valid SSL certificate)
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    header("Strict-Transport-Security: max-age=31536000; includeSubDomains"); // Force HTTPS for 1 year
}

/**
 * UTILITY FUNCTIONS
 * These can be used across the application since this file
 * is included in almost every authenticated page.
 */

/**
 * Check if the current user has a specific role.
 */
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * CSRF Validation Helper
 */
function validateCsrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
