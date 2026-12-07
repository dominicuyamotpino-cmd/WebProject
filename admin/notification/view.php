<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';

$pageTitle = "Notifications";
    include '../../layout/header.php';


// VALIDATE ID
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header("Location: index.php");
    exit();
}

// MARK AS READ (SAFE)
$update = $conn->prepare("
    UPDATE notification 
    SET is_read = 1 
    WHERE notification_id = ?
");
$update->bind_param("i", $id);
$update->execute();

// FETCH NOTIFICATION
$stmt = $conn->prepare("
    SELECT n.*, r.first_name, r.last_name
    FROM notification n
    INNER JOIN resident r ON n.resident_id = r.resident_id
    WHERE n.notification_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$n = $result->fetch_assoc();

if (!$n) {
    die("Notification not found.");
}

// FORMAT DATA
$full_name = $n['first_name'] . ' ' . $n['last_name'];

$type = strtolower($n['type'] ?? 'default');

$icon = match ($type) {
    'training'   => 'fa-chalkboard-user',
    'evaluation' => 'fa-clipboard-check',
    default      => 'fa-bell'
};

$isRead = (int)$n['is_read'] === 1;

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_view_notification.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_view_notification.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<div class="container">

    <div class="view-card">

        <h2>
            <i class="fa-solid <?= $icon ?>"></i>
            Notification Details
        </h2>

        <!-- RESIDENT -->
        <div class="info-group">
            <span class="info-label">Resident</span>
            <span class="info-value">
                <strong><?= htmlspecialchars($full_name) ?></strong>
            </span>
        </div>

        <!-- MESSAGE -->
        <div class="info-group">
            <span class="info-label">Message</span>
            <div class="info-value">
                <?= nl2br(htmlspecialchars($n['message'])) ?>
            </div>
        </div>

        <!-- TYPE -->
        <div class="info-group">
            <span class="info-label">Type</span>
            <span class="info-value">
                <?= htmlspecialchars($n['type']) ?>
            </span>
        </div>

        <!-- DATE -->
        <div class="info-group">
            <span class="info-label">Date Sent</span>
            <span class="info-value">
                <?= date("M d, Y h:i A", strtotime($n['date_sent'])) ?>
            </span>
        </div>

        <!-- STATUS -->
        <div class="info-group">
            <span class="info-label">Status</span>
            <span class="status-badge <?= $isRead ? 'read' : 'unread' ?>">
                <i class="fa-solid <?= $isRead ? 'fa-check-double' : 'fa-clock' ?>"></i>
                <?= $isRead ? 'READ' : 'UNREAD' ?>
            </span>
        </div>

    </div>

    <a href="index.php" class="back-link">
        <i class="fa-solid fa-arrow-left"></i> Back
    </a>

</div>

<?php renderLayoutEnd(); ?>

