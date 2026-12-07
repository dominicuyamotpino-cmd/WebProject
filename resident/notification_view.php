<?php
session_start();
include("../config/db.php");
include("layout.php");
$pageTitle = "Notification";
include '../layout/header.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header("Location: notifications.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$notification_id = (int)$_GET['id'];

// 1. LOGIC: MARK AS READ & FETCH
// Update read status
$update_stmt = $conn->prepare("
    UPDATE notification n
    JOIN resident r ON n.resident_id = r.resident_id
    SET n.is_read = 1 
    WHERE n.notification_id = ? AND r.user_id = ?
");
$update_stmt->bind_param("ii", $notification_id, $user_id);
$update_stmt->execute();

// Fetch data
$stmt = $conn->prepare("
    SELECT n.* 
    FROM notification n
    JOIN resident r ON n.resident_id = r.resident_id
    WHERE n.notification_id = ? AND r.user_id = ?
    LIMIT 1
");
$stmt->bind_param("ii", $notification_id, $user_id);
$stmt->execute();
$n = $stmt->get_result()->fetch_assoc();

if (!$n) {
    die("Notification not found.");
}

// 2. UI MAPPING
$type = strtolower($n['type'] ?? 'default');
$headerClass = 'default';
$icon = 'fa-bell';

if (str_contains($type, 'training') || str_contains($type, 'assignment')) {
    $headerClass = 'training';
    $icon = 'fa-chalkboard-user';
} elseif (str_contains($type, 'skill') || str_contains($type, 'evaluation')) {
    $headerClass = 'skill';
    $icon = 'fa-award';
} elseif (str_contains($type, 'alert') || str_contains($type, 'warning')) {
    $headerClass = 'alert';
    $icon = 'fa-triangle-exclamation';
}

$pageTitle = "View Notification";
renderResidentLayoutStart();
?>

<link rel="stylesheet" href="../assets/css/resident_notification_view.css?v=<?= filemtime(__DIR__ . '/../assets/css/resident_notification_view.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container">
    <div class="back-button-container">
        <a href="notifications.php" class="back-btn">
            <i class="fas fa-chevron-left"></i> 
            <span>Back to Notifications</span>
        </a>
    </div>

    <!-- The 'card' class now triggers the hover glow and shimmer -->
    <div class="card">
        <div class="notif-header <?= $headerClass ?>">
            <div class="header-icon">
                <i class="fas <?= $icon ?>"></i>
            </div>
            <div class="header-info">
                <h2><?= htmlspecialchars(ucfirst($n['type'])) ?> Update</h2>
                <p><i class="far fa-calendar-alt"></i> <?= date("F d, Y • h:i A", strtotime($n['date_sent'])) ?></p>
            </div>
        </div>

        <div class="notif-body">
            <div class="section-title">Message Details</div>
            <div class="message-box">
                <?= nl2br(htmlspecialchars($n['message'])) ?>
            </div>
        </div>

        <div class="notif-footer" style="margin-top: 30px; display: flex; justify-content: flex-end;">
            <!-- Danger hover effect -->
            <a href="resident_delete_notification.php?id=<?= $n['notification_id'] ?>" 
               class="back-btn delete-hover" 
               onclick="return confirm('Delete this notification?');">
                <i class="fas fa-trash-alt"></i> Delete
            </a>
        </div>
    </div>
</div>

<style>
/* Specific Delete Button Hover Override */
.delete-hover:hover {
    border-color: rgba(239, 68, 68, 0.5) !important;
    color: var(--danger) !important;
    background: rgba(239, 68, 68, 0.05) !important;
}
</style>

<?php renderResidentLayoutEnd(); ?>
