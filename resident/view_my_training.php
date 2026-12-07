<?php
session_start();
include("../config/db.php");
include("layout.php");

$pageTitle = "My Trainings";
include '../layout/header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// GET RESIDENT ID
$stmt = $conn->prepare("SELECT resident_id FROM resident WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();

$resident_id = $res['resident_id'] ?? 0;

// VALIDATE ID
$assignment_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$assignment_id || $assignment_id < 1) {
    header("Location: my_training.php");
    exit();
}

// FETCH TRAINING DETAILS (SECURED)
$stmt = $conn->prepare("
    SELECT 
        ta.assignment_id,
        ta.status,
        tp.title,
        tp.schedule,
        tp.location,
        tp.provider
    FROM training_assignment ta
    JOIN training_program tp ON ta.program_id = tp.program_id
    WHERE ta.assignment_id = ?
    AND ta.resident_id = ?
");

$stmt->bind_param("ii", $assignment_id, $resident_id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    die("Training record not found.");
}

// MARK AS VIEWED
$updateStmt = $conn->prepare("UPDATE training_assignment SET is_viewed = 1 WHERE assignment_id = ?");
$updateStmt->bind_param("i", $assignment_id);
$updateStmt->execute();

renderResidentLayoutStart();
?>

<link rel="stylesheet" href="../assets/css/resident_view_mytraining.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container">

    <!-- BACK -->
    <div class="card">
        <a href="my_training.php" class="reset-btn">
            <i class="fas fa-arrow-left"></i> Back
        </a>
    </div>

    <!-- HEADER -->
    <div class="card header-card">
        <div class="header-flex">
            <div>
                <h2 class="welcome"><?= htmlspecialchars($data['title']) ?></h2>
                <p>Training Program Details</p>
            </div>
            <div class="header-icon">
                <i class="fas fa-book-open"></i>
            </div>
        </div>
    </div>

    <!-- DETAILS CARD -->
    <div class="card">

        <div class="details-grid">

            <div class="detail-box">
                <h4><i class="fas fa-building"></i> Provider</h4>
                <p><?= htmlspecialchars($data['provider']) ?></p>
            </div>

            <div class="detail-box">
                <h4><i class="far fa-calendar-alt"></i> Schedule</h4>
                <p><?= !empty($data['schedule']) ? date("M d, Y h:i A", strtotime($data['schedule'])) : 'N/A' ?></p>
            </div>

            <div class="detail-box">
                <h4><i class="fas fa-map-marker-alt"></i> Location</h4>
                <p><?= htmlspecialchars($data['location']) ?></p>
            </div>

            <div class="detail-box">
                <h4><i class="fas fa-info-circle"></i> Status</h4>

                <?php
                $st = strtolower($data['status']);
                ?>
                <span class="badge status-<?= $st ?>">
                    <?= ucfirst($st) ?>
                </span>
            </div>

        </div>

    </div>

</div>

<?php renderResidentLayoutEnd(); ?>
