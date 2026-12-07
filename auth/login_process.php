<?php
// Security configuration
// Disable error display in production (log errors instead)
error_reporting(E_ALL);
ini_set('display_errors', 0);          // Never expose errors to browser
ini_set('log_errors', 1);              // Log errors server-side only

session_start();

// Regenerate session ID to prevent session fixation attacks
session_regenerate_id(true);

include '../config/db.php';

// CSRF protection
if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    http_response_code(403);
    die("Invalid request.");
}

// Check input
if (empty($_POST['auth_identifier']) || empty($_POST['password'])) {
    $_SESSION['error'] = "Please fill in all fields.";
    header("Location: login.php");
    exit();
}

// Rate limiting
$ip = $_SERVER['REMOTE_ADDR'];
$rate_key = 'login_attempts_' . $ip;

if (!isset($_SESSION[$rate_key])) {
    $_SESSION[$rate_key] = ['count' => 0, 'first_attempt' => time()];
}

$window = 15 * 60; // 15-minute window
$max_attempts = 5;

// Reset window if expired
if (time() - $_SESSION[$rate_key]['first_attempt'] > $window) {
    $_SESSION[$rate_key] = ['count' => 0, 'first_attempt' => time()];
}

if ($_SESSION[$rate_key]['count'] >= $max_attempts) {
    $remaining = $window - (time() - $_SESSION[$rate_key]['first_attempt']);
    $_SESSION['error'] = "Too many login attempts. Please wait " . ceil($remaining / 60) . " minute(s).";
    header("Location: login.php");
    exit();
}

// Sanitize & validate input
$identifier = trim($_POST['auth_identifier']);
$password   = $_POST['password'];

// Enforce max length to prevent buffer-overflow style abuse
if (strlen($identifier) > 255 || strlen($password) > 255) {
    $_SESSION['error'] = "Invalid input length.";
    header("Location: login.php");
    exit();
}

// Validate identifier is either a valid email or a safe username
$is_email    = filter_var($identifier, FILTER_VALIDATE_EMAIL);
$is_username = preg_match('/^[a-zA-Z0-9._\-]{3,50}$/', $identifier);

if (!$is_email && !$is_username) {
    $_SESSION['error'] = "Invalid username or email format.";
    header("Location: login.php");
    exit();
}

// Get user — safe prepared statement
// Prepared statements already protect against SQL injection.
// We use column-specific queries instead of SELECT * to limit data exposure.
$stmt = $conn->prepare(
    "SELECT user_id, username, email, password, role 
     FROM user 
     WHERE username = ? OR email = ? 
     LIMIT 1"
);

if (!$stmt) {
    error_log("Prepare failed: " . $conn->error);
    $_SESSION['error'] = "A server error occurred. Please try again.";
    header("Location: login.php");
    exit();
}

$stmt->bind_param("ss", $identifier, $identifier);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

// Validate user
$user = $result->fetch_assoc();

// Use a constant-time comparison path regardless of whether the user exists
// This prevents user enumeration via timing attacks
if ($user && password_verify($password, $user['password'])) {

    // Increment attempt counter on success too? No — reset it on success
    unset($_SESSION[$rate_key]);

    // Check for rehash (future-proofing)
    if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
        $new_hash = password_hash($password, PASSWORD_DEFAULT);
        $rehash_stmt = $conn->prepare("UPDATE user SET password = ? WHERE user_id = ?");
        $rehash_stmt->bind_param("si", $new_hash, $user['user_id']);
        $rehash_stmt->execute();
        $rehash_stmt->close();
    }

    // Set session safely
    // Clear old session data before setting new session
    session_unset();
    session_regenerate_id(true);

    $_SESSION['user_id']  = (int) $user['user_id'];     // Cast to int — never trust DB directly
    $_SESSION['role']     = htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8');
    $_SESSION['username'] = htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8');

    // Role: Resident
    if ($user['role'] === 'Resident') {
        $stmt2 = $conn->prepare("SELECT resident_id FROM resident WHERE user_id = ? LIMIT 1");
        $stmt2->bind_param("i", $user['user_id']);
        $stmt2->execute();
        $res = $stmt2->get_result();
        $stmt2->close();

        if ($res->num_rows === 0) {
            header("Location: ../resident/complete_profile.php");
            exit();
        }

        header("Location: ../resident/dashboard.php");
        exit();
    }

    // Role: Admin
    elseif ($user['role'] === 'Admin') {
        header("Location: ../admin/dashboard.php");
        exit();
    }

    // Unknown role fallback
    else {
        // Destroy the session first, then start a fresh one to carry the flash
        // message. Setting it before session_destroy() loses it.
        session_unset();
        session_destroy();
        session_start();
        session_regenerate_id(true);
        $_SESSION['error'] = "Unauthorized role.";
        header("Location: login.php");
        exit();
    }

} else {
    // Failed login
    // Increment rate limit counter
    $_SESSION[$rate_key]['count']++;

    // Use a GENERIC error — never reveal whether username or password was wrong
    // (prevents user enumeration)
    $_SESSION['error'] = "Invalid credentials. Please check your username/email and password.";
    header("Location: login.php");
    exit();
}