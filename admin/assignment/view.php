<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';

$pageTitle = "Assignment Details";
include '../../layout/header.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    die("Invalid assignment ID");
}

// FETCH ASSIGNMENT (SECURE + SCHEMA MATCHED)
$stmt = $conn->prepare("
    SELECT 
        ta.assignment_id,
        ta.status,
        ta.date_assigned,

        r.resident_id,
        r.first_name,
        r.middle_name,
        r.last_name,
        r.suffix,
        r.sex,
        r.contact_no,

        tp.title,
        tp.description,
        tp.provider,
        tp.location,
        tp.schedule

    FROM training_assignment ta
    INNER JOIN resident r ON ta.resident_id = r.resident_id
    INNER JOIN training_program tp ON ta.program_id = tp.program_id
    WHERE ta.assignment_id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    die("Assignment not found");
}

// FORMAT FULL NAME
$full_name = trim(
    $data['first_name'] . ' ' .
    ($data['middle_name'] ? $data['middle_name'] . ' ' : '') .
    $data['last_name'] . ' ' .
    ($data['suffix'] ?? '')
);
?>

    <?php renderLayoutStart(); ?>

    <link rel="stylesheet" href="../../assets/css/admin_view_training_assignments.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_view_training_assignments.css') ?>">

<div class="container">

    <h1>Assignment Details</h1>

    <!-- BACK BUTTON -->
    <a href="index.php">← Back</a>

    <!-- RESIDENT INFO -->
    <div class="section">
        <h3>Resident Information</h3>
        <p><strong>Name:</strong> <?= htmlspecialchars($full_name) ?></p>
        <p><strong>Sex:</strong> <?= htmlspecialchars($data['sex']) ?></p>
        <p><strong>Contact:</strong> <?= htmlspecialchars($data['contact_no']) ?></p>
    </div>

    <!-- TRAINING INFO -->
    <div class="section">
        <h3>Training Information</h3>
        <p><strong>Program:</strong> <?= htmlspecialchars($data['title']) ?></p>
        <p><strong>Provider:</strong> <?= htmlspecialchars($data['provider']) ?></p>
        <p><strong>Location:</strong> <?= htmlspecialchars($data['location']) ?></p>
        <p><strong>Schedule:</strong> <?= !empty($data['schedule']) ? date("M d, Y h:i A", strtotime($data['schedule'])) : 'N/A' ?></p>
        <p><strong>Status:</strong> <?= htmlspecialchars($data['status']) ?></p>
        <p><strong>Date Assigned:</strong> <?= htmlspecialchars($data['date_assigned']) ?></p>
    </div>

    <!-- DESCRIPTION -->
    <div class="section">
        <h3>Description</h3>
        <p><?= nl2br(htmlspecialchars($data['description'])) ?></p>
    </div>

</div>

<?php renderLayoutEnd(); ?>


