<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$pageTitle = "Forgot Password";
    include '../layout/header.php';
?>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/resident_login.css">
</head>
<body class="dashboard-body login-page">

<main class="login-container" id="main-content">

    <h1 class="sr-only">Reset your SkillLink password</h1>

    <div class="card glass-card">
        <div class="login-logo-container">
            <img src="../assets/Logo.png" alt="SKILLLINK Logo" class="login-logo">
        </div>
        
        <div class="profile-title login-header">
            SKILLLINK
        </div>
        <p class="login-subtitle">Enter your email to receive a password reset link.</p>

        <?php 

        if(isset($_SESSION['error'])): ?>
            <div class="alert error-alert" style="color: #ef4444; font-size: 13px; margin-bottom: 15px;">
                <i class="fas fa-exclamation-circle" aria-hidden="true"></i> <?php echo htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($_SESSION['reset_link'])): ?>
            <div class="alert" style="background: rgba(124,58,237,.12); border: 1px solid rgba(124,58,237,.45); font-size: 13px; padding: 14px; border-radius: 10px; margin-bottom: 15px; text-align: left;">
                <p style="margin-bottom: 10px;">
                    <strong>Email could not be sent from this server.</strong>
                    Use the link below to reset your password<?php echo !empty($_SESSION['reset_link_expires']) ? ' (expires at ' . htmlspecialchars($_SESSION['reset_link_expires'], ENT_QUOTES, 'UTF-8') . ')' : ''; ?>.
                </p>
                <a href="<?php echo htmlspecialchars($_SESSION['reset_link'], ENT_QUOTES, 'UTF-8'); ?>"
                   class="btn-save btn-login"
                   style="display: block; text-align: center; text-decoration: none; margin-bottom: 10px;">
                    <span>Open Reset Password Page</span>
                </a>
                <p style="font-size: 12px; word-break: break-all; opacity: .85; margin: 0;">
                    <?php echo htmlspecialchars($_SESSION['reset_link'], ENT_QUOTES, 'UTF-8'); ?>
                </p>
            </div>
            <?php unset($_SESSION['reset_link'], $_SESSION['reset_link_expires']); ?>
        <?php endif; ?>

        <form action="forgot_password_process.php" method="POST" class="glass-form">
            <div class="input-group">
                <label for="email"><i class="fas fa-envelope" aria-hidden="true"></i> Registered Email</label>
                <input type="email" id="email" name="email" required placeholder="example@email.com">
            </div>

            <button type="submit" class="btn-save btn-login">
                <span>Send Reset Link</span>
            </button>
        </form>

        <div class="login-footer">
            <p>Remembered your password? <a href="login.php">Login here</a></p>
        </div>
    </div>
</main>

</body>
</html>