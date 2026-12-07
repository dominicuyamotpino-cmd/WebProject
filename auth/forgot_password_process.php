<?php
session_start();
// FORCE TIMEZONE: This fixes the 6-hour offset issue
date_default_timezone_set('Asia/Manila');

// 1. Load PHPMailer Classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../includes/PHPMailer/src/Exception.php';
require '../includes/PHPMailer/src/PHPMailer.php';
require '../includes/PHPMailer/src/SMTP.php';

include '../config/db.php';

// SMTP settings (credentials come from the environment, never from source)
$mailConfig = require __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/../config/paths.php';
$appConfig = require __DIR__ . '/../config/app.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $_SESSION['error'] = "Email is required.";
        header("Location: forgot_password.php");
        exit();
    }

    $current_time = date("Y-m-d H:i:s");

    // Delete expired password reset tokens using prepared statement
    $deleteStmt = $conn->prepare("DELETE FROM password_resets WHERE expires_at < ?");
    $deleteStmt->bind_param("s", $current_time);
    $deleteStmt->execute();
    $deleteStmt->close();

    // Verify if email exists
    $stmt = $conn->prepare("SELECT user_id FROM user WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Create token and expiration
        $token = bin2hex(random_bytes(32));
        $expires = date("Y-m-d H:i:s", strtotime("+15 minutes"));

        // Clear old tokens for this specific email
        $delete = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
        $delete->bind_param("s", $email);
        $delete->execute();

        // Store the new token
        // password_resets.reset_id is not AUTO_INCREMENT: without an explicit
        // id the first token is stored as 0 and the next request fails with a
        // duplicate primary key.
        $insert = $conn->prepare("
            INSERT INTO password_resets (reset_id, email, token, expires_at)
            SELECT COALESCE(MAX(reset_id), 0) + 1, ?, ?, ?
            FROM password_resets
        ");
        $insert->bind_param("sss", $email, $token, $expires);

        if ($insert->execute()) {
            // Build the link once: the email and the on-screen fallback both use it.
            $protocol  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
            $host      = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $resetLink = $protocol . $host . app_base_path() . "/auth/reset_password.php?token=" . $token;
            $expiresLabel = date("h:i A", strtotime($expires));

            $smtpConfigured = $mailConfig['username'] !== '' && $mailConfig['password'] !== '';

            if ($smtpConfigured) {
                // --- PHPMAILER INTEGRATION START ---
                $mail = new PHPMailer(true);

                try {
                    // Server settings (config/mail.php or environment variables)
                    $mail->isSMTP();
                    $mail->Host       = $mailConfig['host'];
                    $mail->SMTPAuth   = true;
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = (int) $mailConfig['port'];
                    $mail->Username   = $mailConfig['username'];
                    $mail->Password   = $mailConfig['password'];
                    $mail->Timeout    = 10;   // do not hang the form when the port is blocked

                    // Recipients
                    $mail->setFrom($mailConfig['from_email'], $mailConfig['from_name']);
                    $mail->addAddress($email);

                    // Content
                    $mail->isHTML(true);
                    $mail->Subject = 'SkillLink Password Reset';
                    $mail->Body    = "
                        <div style='font-family: sans-serif;'>
                            <h2>Password Reset Request</h2>
                            <p>We received a request to reset your password for your SkillLink account.</p>
                            <p>Click the link below to set a new password. This link expires at {$expiresLabel}.</p>
                            <a href='{$resetLink}' style='background: #7c3aed; color: white; padding: 10px; text-decoration: none; border-radius: 5px;'>Reset Password</a>
                        </div>";

                    $mail->send();
                    $_SESSION['success'] = "A reset link has been sent to your email!";
                    header("Location: login.php");
                    exit();
                } catch (Throwable $e) {
                    $reason = $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $e->getMessage();
                    error_log('SkillLink: password reset email could not be sent: ' . $reason);
                }
                // --- PHPMAILER INTEGRATION END ---
            } else {
                error_log('SkillLink: SMTP is not configured, so the reset link is shown on screen instead.');
            }

            // Hosts that block outbound mail (free hosting, school networks) still
            // need a way to finish the reset. The link lives in this session only,
            // is shown once, and expires with the token.
            if (!empty($appConfig['show_reset_link_on_mail_failure'])) {
                $_SESSION['reset_link']         = $resetLink;
                $_SESSION['reset_link_expires'] = $expiresLabel;
                header("Location: forgot_password.php");
                exit();
            }

            $_SESSION['error'] = "Email could not be sent. Please contact the barangay office.";
            header("Location: forgot_password.php");
            exit();
        }
    } else {
        // Security: Don't reveal if the email exists
        $_SESSION['success'] = "A reset link has been sent to your email!";
        header("Location: login.php");
        exit();
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: forgot_password.php");
    exit();
}
?>
