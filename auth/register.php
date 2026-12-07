<?php
session_start();
$pageTitle = "Register";
include '../layout/header.php';

// CSRF token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/resident_login.css">
</head>
<body class="dashboard-body login-page">

<main class="login-container" id="main-content">

    <h1 class="sr-only">Create your SkillLink account</h1>

    <div class="card glass-card">
        <div class="login-logo-container">
            <img src="../assets/Logo.png" alt="SKILLLINK Logo" class="login-logo">
        </div>
        
        <div class="profile-title login-header">
            SKILLLINK
        </div>
        <p class="login-subtitle">Create your account to access the system</p>

        <!-- Feedback messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert-success" role="alert">
                <i class="fas fa-check-circle"></i>
                <span><?php echo htmlspecialchars($_SESSION['success'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert-error" role="alert">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <form action="register_process.php" method="POST" class="glass-form" autocomplete="off">
            <!-- CSRF Hidden Token -->
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

            <div class="input-group">
                <label for="username"><i class="fas fa-user-plus" aria-hidden="true"></i> Choose Username</label>
                <input type="text" id="username" name="username" required placeholder="e.g. juandelacruz2024" minlength="3" maxlength="50">
            </div>

            <div class="input-group">
                <label for="email"><i class="fas fa-envelope" aria-hidden="true"></i> Email Address</label>
                <input type="email" id="email" name="email" required placeholder="juandelacruz@example.com">
            </div>

            <div class="input-group">
                <label for="password"><i class="fas fa-lock"></i> Password</label>
                <div class="password-wrapper" style="position: relative;">
                    <input type="password" id="password" name="password" required placeholder="Create a strong password" minlength="8" maxlength="72">
                    <button type="button" class="toggle-password" onclick="togglePassword('password', 'toggle-icon-1')" 
                            style="position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color: inherit;">
                        <i class="fas fa-eye" id="toggle-icon-1"></i>
                    </button>
                </div>
            </div>

            <div class="input-group">
                <label for="confirm_password"><i class="fas fa-shield-alt"></i> Confirm Password</label>
                <div class="password-wrapper" style="position: relative;">
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="Repeat your password">
                    <button type="button" class="toggle-password" onclick="togglePassword('confirm_password', 'toggle-icon-2')" 
                            style="position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color: inherit;">
                        <i class="fas fa-eye" id="toggle-icon-2"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-save btn-login">
                <span>Create Account</span>
            </button>
        </form>

        <div class="login-footer">
            <p>Already have an account? <a href="login.php">Login here</a></p>
        </div>
    </div>
</main>

<script>
    function togglePassword(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon  = document.getElementById(iconId);
        const isHidden = input.type === 'password';
        
        input.type      = isHidden ? 'text' : 'password';
        icon.className  = isHidden ? 'fas fa-eye-slash' : 'fas fa-eye';
    }
</script>

</body>
</html>