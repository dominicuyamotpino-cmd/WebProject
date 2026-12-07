<?php
$allowed_roles = ['Resident'];
include '../auth/check_session.php';
include '../config/db.php';
include 'layout.php';

$user_id = $_SESSION['user_id'];
$message = '';

// HANDLE FORM SUBMISSION BEFORE ANY OUTPUT.
// The success path ends the session and redirects; doing that after the
// layout had already printed the page caused a "headers already sent"
// failure and the resident was never sent back to the login page.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCsrf($_POST['csrf_token'] ?? '')) {
        die("Invalid security token. Please refresh the page and try again.");
    }

    $current = trim($_POST['current_password'] ?? '');
    $new     = trim($_POST['new_password'] ?? '');
    $confirm = trim($_POST['confirm_password'] ?? '');

    // VALIDATION
    if ($current === '' || $new === '' || $confirm === '') {
        $message = "All fields are required.";
    } elseif ($new !== $confirm) {
        $message = "New passwords do not match.";
    } elseif (strlen($new) < 8) {
        $message = "Password must be at least 8 characters.";
    } else {

        // FETCH CURRENT PASSWORD
        $stmt = $conn->prepare("SELECT password FROM user WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->bind_result($hashed_password);
        $stmt->fetch();
        $stmt->close();

        // VERIFY CURRENT PASSWORD
        if (!$hashed_password || !password_verify($current, $hashed_password)) {
            $message = "Current password is incorrect.";
        } else {

            // UPDATE PASSWORD
            $newHashed = password_hash($new, PASSWORD_DEFAULT);

            $update = $conn->prepare("UPDATE user SET password = ? WHERE user_id = ?");
            $update->bind_param("si", $newHashed, $user_id);

            if ($update->execute()) {
                $update->close();

                session_unset();
                session_destroy();

                header("Location: ../auth/login.php?message=Password updated successfully. Please login again.");
                exit();
            }

            $message = "Failed to update password.";
        }
    }
}

$pageTitle = "Change Password";
include '../layout/header.php';

renderResidentLayoutStart();
?>

<link rel="stylesheet" href="../assets/css/change_password.css?v=<?= filemtime(__DIR__ . '/../assets/css/change_password.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container">
    <div class="card">
        <!-- Back Button -->
        <div class="back-container">
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>

        <h2><i class="fas fa-key"></i> Change Password</h2>

        <?php if (!empty($message)): ?>
            <div class="message">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <div class="input-group">
                <label for="current_password">Current Password</label>
                <div style="position: relative;">
                    <input type="password" id="current_password" name="current_password" required placeholder="Enter current password">
                    <button type="button" class="toggle-password" onclick="togglePassword('current_password', 'toggle-icon-1')">
                        <i class="fas fa-eye" id="toggle-icon-1"></i>
                    </button>
                </div>
            </div>

            <div class="input-group">
                <label for="new_password">New Password</label>
                <div style="position: relative;">
                    <input type="password" id="new_password" name="new_password" required placeholder="At least 8 characters">
                    <button type="button" class="toggle-password" onclick="togglePassword('new_password', 'toggle-icon-2')">
                        <i class="fas fa-eye" id="toggle-icon-2"></i>
                    </button>
                </div>
            </div>

            <div class="input-group">
                <label for="confirm_password">Confirm New Password</label>
                <div style="position: relative;">
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="Repeat new password">
                    <button type="button" class="toggle-password" onclick="togglePassword('confirm_password', 'toggle-icon-3')">
                        <i class="fas fa-eye" id="toggle-icon-3"></i>
                    </button>
                </div>
            </div>

            <button type="submit">
                Update Password
            </button>

        </form>
    </div>
</div>

<script>
    /**
     * Toggle Password Visibility
     */
    function togglePassword(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        const isHidden = input.type === 'password';

        input.type = isHidden ? 'text' : 'password';
        icon.className = isHidden ? 'fas fa-eye-slash' : 'fas fa-eye';
    }
</script>

<?php renderResidentLayoutEnd(); ?>
