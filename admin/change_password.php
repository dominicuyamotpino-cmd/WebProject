<?php
$allowed_roles = ['Admin'];
include '../auth/check_session.php';
include '../config/db.php';
include '../layout/main.php';

$pageTitle = "Change Password";
include '../layout/header.php';

renderLayoutStart();

$user_id = $_SESSION['user_id'];
$message = "";

// HANDLE FORM SUBMIT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCsrf($_POST['csrf_token'] ?? '')) {
        die("Invalid security token. Please refresh the page and try again.");
    }

    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($current) || empty($new) || empty($confirm)) {
        $message = "All fields are required.";
    } elseif ($new !== $confirm) {
        $message = "New passwords do not match.";
    } elseif (strlen($new) < 8) {
        $message = "Password must be at least 8 characters.";
    } else {

        /* FETCH CURRENT PASSWORD */
        $stmt = $conn->prepare("SELECT password FROM user WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->bind_result($hashed);
        $stmt->fetch();
        $stmt->close();

        if (!$hashed || !password_verify($current, $hashed)) {
            $message = "Current password is incorrect.";
        } else {

            $newHashed = password_hash($new, PASSWORD_DEFAULT);

            /* UPDATE PASSWORD */
            $update = $conn->prepare("UPDATE user SET password = ? WHERE user_id = ?");
            $update->bind_param("si", $newHashed, $user_id);

            if ($update->execute()) {
                $message = "Password updated successfully.";
            } else {
                $message = "Something went wrong.";
            }
        }
    }
}
?>

<link rel="stylesheet" href="../assets/css/change_password.css?v=<?= filemtime(__DIR__ . '/../assets/css/change_password.css') ?>">

<div class="container">
    <div class="card">
        <!-- Back Button -->
        <div class="back-container">
            <a href="javascript:void(0)" onclick="goBack()" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>

        <h2><i class="fas fa-lock"></i> Change Password</h2>

        <?php if ($message): ?>
            <div class="message"><?= htmlspecialchars($message) ?></div>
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

            <button type="submit" class="submit-btn">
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
    const icon  = document.getElementById(iconId);
    const isHidden = input.type === 'password';
    
    input.type      = isHidden ? 'text' : 'password';
    icon.className  = isHidden ? 'fas fa-eye' + (isHidden ? '-slash' : '') : 'fas fa-eye';
}

function goBack() {
    if (document.referrer && document.referrer.indexOf(window.location.host) !== -1) {
        window.history.back();
    } else {
        // Calculate relative path for Hostinger compatibility
        const depth = (window.location.pathname.split('/skilllink/').pop() || window.location.pathname).split('/').length - 1;
        const rel = "../".repeat(depth);
        window.location.href = "dashboard.php";
    }
}
</script>

<?php renderLayoutEnd(); ?>

