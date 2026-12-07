<?php
session_start();
$pageTitle = "Login";
include '../layout/header.php';

// CSRF TOKEN GENERATION
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/resident_login.css">
</head>
<body class="dashboard-body login-page">

<!-- FIXED: Removed duplicate .login-container opening tag -->
<main class="login-container" id="main-content">

    <h1 class="sr-only">Log in to SkillLink</h1>

    <div class="back-to-home">
        <a href="../index.php">
            <i class="fas fa-arrow-left"></i> Back to Landing Page
        </a>
    </div>

    <div class="card glass-card">
        <div class="login-logo-container">
            <img src="../assets/Logo.png" alt="SKILLLINK Logo" class="login-logo">
        </div>

        <div class="profile-title login-header">SKILLLINK</div>
        <p class="login-subtitle">Barangay Skills & Employment Information System</p>

        <!-- =====================
            FEEDBACK MESSAGES
            FIX: htmlspecialchars() prevents XSS — never echo raw session data
        ===================== -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert-success" role="alert">
                <i class="fas fa-check-circle" aria-hidden="true"></i>
                <span><?php echo htmlspecialchars($_SESSION['success'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert-error" role="alert">
                <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                <span><?php echo htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php 
        $reason = $_GET['reason'] ?? '';
        if ($reason === 'idle'): ?>
            <div class="alert-error" role="alert">
                <i class="fas fa-clock" aria-hidden="true"></i>
                <span>Session expired due to inactivity. Please log in again.</span>
            </div>
        <?php elseif ($reason === 'expired'): ?>
            <div class="alert-error" role="alert">
                <i class="fas fa-history" aria-hidden="true"></i>
                <span>Session expired (absolute limit). Please log in again.</span>
            </div>
        <?php endif; ?>

        <!-- =====================
            LOGIN FORM
        ===================== -->
        <form action="login_process.php" method="POST" class="glass-form" autocomplete="off" novalidate>

            <!-- CSRF Hidden Token — must match login_process.php validation -->
            <input type="hidden" name="csrf_token" 
                   value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

            <div class="input-group">
                <label for="auth_identifier">
                    <i class="fas fa-user-circle" aria-hidden="true"></i> Username or Email
                </label>
                <input 
                    type="text" 
                    id="auth_identifier"
                    name="auth_identifier" 
                    required 
                    placeholder="Enter username or email"
                    maxlength="255"
                    autocomplete="username"
                    spellcheck="false"
                    autocapitalize="none">
            </div>

            <div class="input-group">
                <label for="password">
                    <i class="fas fa-lock" aria-hidden="true"></i> Password
                </label>
                <div class="password-wrapper" style="position: relative;">
                    <input 
                        type="password" 
                        id="password"
                        name="password" 
                        required 
                        placeholder="Enter your password"
                        maxlength="255"
                        autocomplete="current-password">
                    <!-- Toggle password visibility -->
                    <button 
                        type="button" 
                        class="toggle-password"
                        aria-label="Toggle password visibility"
                        onclick="togglePassword()"
                        style="position:absolute; right:12px; top:50%; transform:translateY(-50%); 
                               background:none; border:none; cursor:pointer; color: inherit;">
                        <i class="fas fa-eye" id="toggle-icon"></i>
                    </button>
                </div>
            </div>

            <div class="forgot-password-wrapper">
                <a href="forgot_password.php" class="forgot-link">Forgot Password?</a>
            </div>

            <button type="submit" class="btn-save btn-login">
                <span>Login to Account</span>
            </button>

        </form>

        <div class="login-footer">
            <p>Don't have an account? <a href="register.php">Register here</a></p>
        </div>

    </div>
</main><!-- /.login-container -->

<script>
    // Password visibility toggle — no libraries needed
    function togglePassword() {
        const input = document.getElementById('password');
        const icon  = document.getElementById('toggle-icon');
        const isHidden = input.type === 'password';
        input.type      = isHidden ? 'text' : 'password';
        icon.className  = isHidden ? 'fas fa-eye-slash' : 'fas fa-eye';
    }
</script>

</body>
</html>
