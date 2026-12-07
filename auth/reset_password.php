<?php
session_start();
// FORCE TIMEZONE: Ensure this matches forgot_password_process.php and reset_password_process.php
date_default_timezone_set('Asia/Manila');

include '../config/db.php';

$pageTitle = "Reset Password";

// Extract and validate token from URL
$token = $_GET['token'] ?? '';
$email = '';

if (!empty($token)) {
    $current_time = date("Y-m-d H:i:s");
    // Fetch email from database using token and verify it hasn't expired
    $stmt = $conn->prepare("SELECT email FROM password_resets WHERE token = ? AND expires_at > ?");
    $stmt->bind_param("ss", $token, $current_time);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $email = $row['email'];
    } else {
        $_SESSION['error'] = "Link expired or invalid. Please request a new one.";
        header("Location: forgot_password.php");
        exit();
    }
    $stmt->close();
}

include '../layout/header.php';
?>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/resident_login.css">
</head>
<body class="dashboard-body login-page">

<main class="login-container" id="main-content">

    <h1 class="sr-only">Choose a new SkillLink password</h1>

    <div class="card glass-card">
        <div class="login-logo-container">
            <img src="../assets/Logo.png" alt="SKILLLINK Logo" class="login-logo">
        </div>
        
        <div class="profile-title login-header">
            SKILLLINK
        </div>
        <p class="login-subtitle">Enter your new password.</p>

        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert error-alert" style="color: #ef4444; font-size: 13px; margin-bottom: 15px;">
                <i class="fas fa-exclamation-circle" aria-hidden="true"></i> <?php echo htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <form action="reset_password_process.php" method="POST" class="glass-form">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
            
            <div class="input-group">
                <label for="password"><i class="fas fa-lock" aria-hidden="true"></i> New Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div class="input-group">
                <label for="confirm_password"><i class="fas fa-shield-alt" aria-hidden="true"></i> Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>

            <button type="submit" class="btn-save btn-login">
                <span>Reset Password</span>
            </button>
        </form>

        <div class="login-footer">
            <p><a href="login.php">Back to Login</a></p>
        </div>
    </div>
</main>

</body>
</html>