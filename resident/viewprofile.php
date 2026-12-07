<?php
session_start();
include '../config/db.php';
include '../auth/check_session.php';
include 'layout.php';

$pageTitle = "View Profile";
    include '../layout/header.php';

// AUTH VALIDATION
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Resident') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

// FETCH RESIDENT PROFILE
$stmt = $conn->prepare("
    SELECT 
        CONCAT(
            r.first_name, ' ',
            IFNULL(CONCAT(r.middle_name, ' '), ''),
            r.last_name,
            IFNULL(CONCAT(' ', r.suffix), '')
        ) AS full_name,

        r.sex,
        r.birth_date,
        r.civil_status,
        r.contact_no,
        r.employment_status,
        r.education,

        a.house_no,
        a.street,
        a.purok,
        a.barangay,
        a.city,
        a.province,
        a.region

    FROM resident r
    LEFT JOIN address a ON r.address_id = a.address_id
    WHERE r.user_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$data = $stmt->get_result()->fetch_assoc();

// START LAYOUT
renderResidentLayoutStart();

// HANDLE MISSING DATA
if (!$data) {
    echo "
    <div class='container'>
        <div class='card'>
            <p style='color:#ef4444;font-weight:600;'>
                Profile not found.
            </p>
        </div>
    </div>";
    renderResidentLayoutEnd();
    exit();
}
?>

<link rel="stylesheet" href="../assets/css/resident_profile.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container">

    <!-- HEADER -->
    <div class="card">

        <div class="export-container">
            <a href="dashboard.php" class="back-btn">← Back</a>
            <a href="export_profile.php" class="btn-csv">
                <i class="fas fa-file-csv"></i> Download CSV
            </a>
        </div>

        <div class="welcome">
            <i class="fas fa-user-circle"></i>
            Welcome, <?= htmlspecialchars($data['full_name']) ?>
        </div>

        <p>Your personal information and account overview.</p>
    </div>

    <!-- PERSONAL INFO -->
    <div class="card">
        <h3 class="profile-title">
            <i class="fas fa-id-card"></i> Personal Information
        </h3>

        <div class="grid">
            <div class="box"><strong>Sex:</strong> <?= htmlspecialchars($data['sex']) ?></div>
            <div class="box"><strong>Birth Date:</strong> <?= htmlspecialchars($data['birth_date']) ?></div>
            <div class="box"><strong>Civil Status:</strong> <?= htmlspecialchars($data['civil_status']) ?></div>
            <div class="box"><strong>Contact:</strong> <?= htmlspecialchars($data['contact_no']) ?></div>
            <div class="box"><strong>Employment:</strong> <?= htmlspecialchars($data['employment_status']) ?></div>
            <div class="box"><strong>Education:</strong> <?= htmlspecialchars($data['education']) ?></div>
        </div>
    </div>

    <!-- ADDRESS INFO -->
    <div class="card">
        <h3 class="profile-title">
            <i class="fas fa-map-marker-alt"></i> Address Information
        </h3>

        <div class="grid">
            <div class="box">
                <i class="fas fa-home"></i>
                <?= htmlspecialchars(trim($data['house_no'] . ' ' . $data['street'])) ?>
            </div>

            <div class="box"><strong>Purok:</strong> <?= htmlspecialchars($data['purok']) ?></div>
            <div class="box"><strong>Barangay:</strong> <?= htmlspecialchars($data['barangay']) ?></div>
            <div class="box"><strong>City:</strong> <?= htmlspecialchars($data['city']) ?></div>
            <div class="box"><strong>Province:</strong> <?= htmlspecialchars($data['province']) ?></div>
            <div class="box"><strong>Region:</strong> <?= htmlspecialchars($data['region']) ?></div>
        </div>
    </div>

    <!-- QUICK ACTIONS -->
    <div class="card links">
        <h3 class="profile-title">
            <i class="fas fa-tools"></i> Quick Actions
        </h3>

        <a href="dashboard.php">
            <i class="fas fa-chart-pie"></i> View Dashboard
        </a>

        <a href="resident_change_password.php">
            <i class="fas fa-lock"></i> Change Password
        </a>
    </div>

</div>

<?php renderResidentLayoutEnd(); ?>