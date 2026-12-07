<?php
// Secure session bootstrap
session_start();

// Response security headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: no-store, no-cache, must-revalidate, private");
header("Referrer-Policy: strict-origin-when-cross-origin");

// Method guard
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: register.php");
    exit();
}

// CSRF validation
if (
    empty($_POST['csrf_token']) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $_SESSION['error'] = "Invalid request. Please try again.";
    header("Location: register.php");
    exit();
}

// Consume the token — one-time use only
unset($_SESSION['csrf_token']);

// Rate limiting (prevents automated mass registration)
$rate_key     = 'register_attempts_' . ($_SERVER['REMOTE_ADDR'] ?? '');
$max_attempts = 5;
$window       = 900; // 15 minutes

if (!isset($_SESSION[$rate_key])) {
    $_SESSION[$rate_key] = ['count' => 0, 'first_attempt' => time()];
}

// Reset window if expired
if (time() - $_SESSION[$rate_key]['first_attempt'] > $window) {
    $_SESSION[$rate_key] = ['count' => 0, 'first_attempt' => time()];
}

if ($_SESSION[$rate_key]['count'] >= $max_attempts) {
    $remaining = $window - (time() - $_SESSION[$rate_key]['first_attempt']);
    $_SESSION['error'] = "Too many attempts. Please wait " . ceil($remaining / 60) . " minute(s).";
    header("Location: register.php");
    exit();
}

$_SESSION[$rate_key]['count']++;

// Collect & sanitize input
$username         = trim($_POST['username']         ?? '');
$email            = trim($_POST['email']            ?? '');
$password         = $_POST['password']              ?? '';
$confirm_password = $_POST['confirm_password']      ?? '';

// 1. Presence check
if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
    $_SESSION['error'] = "All fields are required.";
    header("Location: register.php");
    exit();
}

// 2. Length limits (prevents buffer abuse and bcrypt truncation)
if (strlen($username) < 3 || strlen($username) > 50) {
    $_SESSION['error'] = "Username must be between 3 and 50 characters.";
    header("Location: register.php");
    exit();
}

if (strlen($email) > 254) { // RFC 5321 max email length
    $_SESSION['error'] = "Email address is too long.";
    header("Location: register.php");
    exit();
}

// CRITICAL: bcrypt silently truncates at 72 bytes — enforce this limit explicitly
if (strlen($password) < 8 || strlen($password) > 72) {
    $_SESSION['error'] = "Password must be between 8 and 72 characters.";
    header("Location: register.php");
    exit();
}

// 3. Format validation
// Only allow safe characters in usernames — blocks SQLi/XSS attempts via username
if (!preg_match('/^[a-zA-Z0-9._\-]{3,50}$/', $username)) {
    $_SESSION['error'] = "Username may only contain letters, numbers, dots, underscores, and hyphens.";
    header("Location: register.php");
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = "Please enter a valid email address.";
    header("Location: register.php");
    exit();
}

// 4. Password strength
if (
    !preg_match('/[A-Z]/', $password) ||   // At least one uppercase
    !preg_match('/[a-z]/', $password) ||   // At least one lowercase
    !preg_match('/[0-9]/', $password) ||   // At least one digit
    !preg_match('/[\W_]/', $password)      // At least one special character
) {
    $_SESSION['error'] = "Password must include uppercase, lowercase, a number, and a special character.";
    header("Location: register.php");
    exit();
}

// 5. Password confirmation
if (!hash_equals($password, $confirm_password)) {
    $_SESSION['error'] = "Passwords do not match.";
    header("Location: register.php");
    exit();
}

// Database connection check
include '../config/db.php';

if (!$conn || $conn->connect_error) {
    error_log("DB connection failed: " . ($conn->connect_error ?? 'Unknown error'));
    $_SESSION['error'] = "A server error occurred. Please try again later.";
    header("Location: register.php");
    exit();
}

// 6. Uniqueness check (prevents account enumeration)
$check = $conn->prepare("SELECT username, email FROM user WHERE username = ? OR email = ? LIMIT 1");

if (!$check) {
    error_log("Prepare failed: " . $conn->error);
    $_SESSION['error'] = "A server error occurred. Please try again.";
    header("Location: register.php");
    exit();
}

$check->bind_param("ss", $username, $email);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    // Generic message — do NOT reveal which field is taken (prevents enumeration)
    $_SESSION['error'] = "An account with those details already exists.";
    $check->close();
    header("Location: register.php");
    exit();
}

$check->close();


$hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

if ($hashed_password === false) {
    error_log("password_hash() failed for user: " . $username);
    $_SESSION['error'] = "A server error occurred. Please try again.";
    header("Location: register.php");
    exit();
}

// 8. Secure insert
$stmt = $conn->prepare(
    "INSERT INTO user (username, email, password, role) 
     VALUES (?, ?, ?, 'Resident')"
);

if (!$stmt) {
    error_log("Prepare failed: " . $conn->error);
    $_SESSION['error'] = "A server error occurred. Please try again.";
    header("Location: register.php");
    exit();
}

$stmt->bind_param("sss", $username, $email, $hashed_password);

if ($stmt->execute()) {
    // Clear rate limit counter on success
    unset($_SESSION[$rate_key]);

    // Regenerate session ID after privilege change (new account = new identity)
    session_regenerate_id(true);

    $_SESSION['success'] = "Account created! You can now log in.";
    header("Location: login.php");
    exit();
} else {
    error_log("Insert failed for username [{$username}]: " . $stmt->error);
    $_SESSION['error'] = "Unable to create account. Please try again.";
    header("Location: register.php");
    exit();
}

$stmt->close();
$conn->close();
?>