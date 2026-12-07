<?php
$allowed_roles = ['Resident'];
include '../auth/check_session.php';

$pageTitle = "Complete Profile";
    include '../layout/header.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();

    
}
?>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/resident_complete_profile.css">
</head>
<body class="dashboard-body">

<main class="container" id="main-content">

    <h1 class="sr-only">Complete your resident profile</h1>

    <div class="back-button-container">
        <a href="dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <div class="card">
        <div class="profile-title">
            <i class="fas fa-user-circle"></i> Complete Your Resident Profile
        </div>
        
        <?php if (!empty($_SESSION['error'])): ?>
            <div class="alert-error" role="alert">
                <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                <span><?= htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if (!empty($_SESSION['info'])): ?>
            <div class="alert-info" role="alert">
                <i class="fas fa-info-circle" aria-hidden="true"></i>
                <span><?= htmlspecialchars($_SESSION['info'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <?php unset($_SESSION['info']); ?>
        <?php endif; ?>

        <form method="POST" action="profile_process.php" class="glass-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-section">
                <h3><i class="fas fa-id-card"></i> Personal Information</h3>
                <div class="input-grid">
                    <div class="input-group">
                        <label for="first_name">First Name</label>
                        <input type="text" id="first_name" name="first_name" required placeholder="Juan">
                    </div>
                    <div class="input-group">
                        <label for="middle_name">Middle Name</label>
                        <input type="text" id="middle_name" name="middle_name" placeholder="Santos">
                    </div>
                    <div class="input-group">
                        <label for="last_name">Last Name</label>
                        <input type="text" id="last_name" name="last_name" required placeholder="Dela Cruz">
                    </div>
                    <div class="input-group">
                        <label for="suffix">Suffix</label>
                        <input type="text" id="suffix" name="suffix" placeholder="e.g. Jr, III">
                    </div>
                </div>

                <div class="input-grid">
                    <div class="input-group">
                        <label>Sex</label>
                        <div class="radio-group">
                            <label class="radio-item"><input type="radio" name="sex" value="Male" required> Male</label>
                            <label class="radio-item"><input type="radio" name="sex" value="Female" required> Female</label>
                        </div>
                    </div>
                    <div class="input-group">
                        <label for="birth_date">Birth Date</label>
                        <input type="date" id="birth_date" name="birth_date" required>
                    </div>
                    <div class="input-group">
                        <label for="civil_status">Civil Status</label>
                        <select id="civil_status" name="civil_status" required>
                            <option value="">-- Select --</option>
                            <option value="Single">Single</option>
                            <option value="Married">Married</option>
                            <option value="Widowed">Widowed</option>
                        </select>
                    </div>
                    <div class="input-group">
                        <label for="contact_no">Contact Number</label>
                        <input type="text" id="contact_no" name="contact_no" required placeholder="09123456789">
                    </div>
                </div>

                <div class="input-grid">
                    <div class="input-group">
                        <label for="employment_status">Employment Status</label>
                        <select id="employment_status" name="employment_status" required>
                            <option value="">-- Select --</option>
                            <option value="Unemployed">Unemployed</option>
                            <option value="Employed">Employed</option>
                            <option value="Self-employed">Self-employed</option>
                        </select>
                    </div>
                    <div class="input-group">
                        <label for="education">Highest Education Attained</label>
                        <select id="education" name="education" required>
                            <option value="">-- Select --</option>
                            <option value="Elementary Undergraduate">Elementary Undergraduate</option>
                            <option value="Elementary Graduate">Elementary Graduate</option>
                            <option value="High School Undergraduate">High School Undergraduate</option>
                            <option value="High School Graduate">High School Graduate</option>
                            <option value="Senior High School Graduate">Senior High School Graduate</option>
                            <option value="Vocational Graduate">Vocational Graduate</option>
                            <option value="College Undergraduate">College Undergraduate</option>
                            <option value="College Graduate">College Graduate</option>
                            <option value="Master's/Doctorate Degree">Master's/Doctorate Degree</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h3><i class="fas fa-map-marked-alt"></i> Address Information</h3>
                <div class="input-grid">
                    <div class="input-group">
                        <label>House No. <span class="optional">(Optional)</span></label>
                        <input type="text" id="house_no" name="house_no" aria-label="House No. (optional)" placeholder="e.g. 123">
                    </div>
                    <div class="input-group">
                        <label>Street <span class="optional">(Optional)</span></label>
                        <input type="text" id="street" name="street" aria-label="Street (optional)" placeholder="e.g. Rizal St.">
                    </div>
                    <div class="input-group">
                        <label for="purok">Purok</label>
                        <input type="text" id="purok" name="purok" required placeholder="Purok 1">
                    </div>
                    <div class="input-group">
                        <label for="barangay">Barangay</label>
                        <input type="text" id="barangay" name="barangay" required placeholder="Name of Barangay">
                    </div>
                </div>

                <div class="input-grid">
                    <div class="input-group">
                        <label for="city">City / Municipality</label>
                        <input type="text" id="city" name="city" required placeholder="Enter City/Municipality">
                    </div>
                    <div class="input-group">
                        <label for="province">Province</label>
                        <input type="text" id="province" name="province" required placeholder="Enter Province">
                    </div>
                    <div class="input-group">
                        <label for="region">Region</label>
                        <input type="text" id="region" name="region" required placeholder="Enter Region">
                    </div>
                    <div class="input-group">
                        <label for="country">Country</label>
                        <input type="text" id="country" name="country" value="Philippines" readonly>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-save">
                <span>Save Profile Information</span>
            </button>
        </form>
    </div>
</main>

</body>
</html>