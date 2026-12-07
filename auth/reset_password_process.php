<?php
session_start();
// CRITICAL: Ensure this matches the timezone in your other files
date_default_timezone_set('Asia/Manila');

include '../config/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $token            = $_POST['token'] ?? '';
    $email            = $_POST['email'] ?? '';
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($token === '' || $email === '') {
        header("Location: forgot_password.php");
        exit();
    }

    // 1. Validation
    if (strlen($password) < 8) {
        $_SESSION['error'] = "Password must be at least 8 characters.";
        header("Location: reset_password.php?token=" . $token);
        exit();
    }

    if ($password !== $confirm_password) {
        $_SESSION['error'] = "Passwords do not match.";
        header("Location: reset_password.php?token=" . $token);
        exit();
    }

    // 2. Token Validation (Final Check)
    // Using NOW() works here because we've synced the PHP/DB timezones
    $stmt = $conn->prepare("SELECT email FROM password_resets WHERE token = ? AND email = ? AND expires_at > NOW()");
    $stmt->bind_param("ss", $token, $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // 3. Update Password
        $new_hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $update = $conn->prepare("UPDATE user SET password = ? WHERE email = ?");
        $update->bind_param("ss", $new_hashed_password, $email);

        if ($update->execute()) {
            // 4. Cleanup: Remove used token
            $delete = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
            $delete->bind_param("s", $email);
            $delete->execute();

            // SUCCESS REDIRECT
            $_SESSION['success'] = "Password updated successfully! Please login with your new password.";
            header("Location: login.php");
            exit(); // Always exit after a header redirect
        } else {
            $_SESSION['error'] = "Failed to update database. Try again.";
            header("Location: reset_password.php?token=" . $token);
            exit();
        }
    } else {
        $_SESSION['error'] = "Link expired or invalid. Please request a new one.";
        header("Location: forgot_password.php");
        exit();
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: login.php");
    exit();
}
