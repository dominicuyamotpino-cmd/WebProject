<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';

$pageTitle = "Notifications";
    include '../../layout/header.php';

// DELETE NOTIFICATION (SECURE POST)
if (isset($_POST['delete_id'])) {

    // CSRF validation
    if (!validateCsrf($_POST['csrf_token'] ?? '')) {
        die("Invalid security token. Please refresh the page and try again.");
    }

    $delete_id = (int) $_POST['delete_id'];

    $stmt = $conn->prepare("
        DELETE FROM notification 
        WHERE notification_id = ?
    ");

    $stmt->bind_param("i", $delete_id);
    $stmt->execute();

    header("Location: index.php");
    exit();
}

// FILTER SYSTEM
$filter = $_GET['filter'] ?? 'all';

$allowedFilters = ['all', 'unread', 'training', 'evaluation'];

if (!in_array($filter, $allowedFilters)) {
    $filter = 'all';
}

$where = "WHERE 1=1";

if ($filter === 'unread') {
    $where .= " AND n.is_read = 0";
} elseif ($filter === 'training') {
    $where .= " AND n.type = 'Training'";
} elseif ($filter === 'evaluation') {
    $where .= " AND n.type = 'Evaluation'";
}

// FETCH NOTIFICATIONS
$sql = "
    SELECT 
        n.notification_id,
        n.resident_id,
        n.message,
        n.date_sent,
        n.type,
        n.is_read,
        CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name, r.suffix) AS full_name
    FROM notification n
    INNER JOIN resident r ON n.resident_id = r.resident_id
    $where
    ORDER BY n.date_sent DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute();
$notifications = $stmt->get_result();

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_notification.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_notification.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<div class="container">
    <?php if (!empty($_SESSION['success'])): ?>
        <div class="alert alert-success" style="margin-bottom:16px; padding:12px 16px; background:#dcfce7; color:#166534; border:1px solid #bbf7d0; border-radius:8px;">
            <?= htmlspecialchars($_SESSION['success']) ?>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['error'])): ?>
        <div class="alert alert-error" style="margin-bottom:16px; padding:12px 16px; background:#fee2e2; color:#b91c1c; border:1px solid #fecaca; border-radius:8px;">
            <?= htmlspecialchars($_SESSION['error']) ?>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <!-- HEADER -->
    <div class="header-card">
        <i class="fa-solid fa-bell notification-icon-main"></i>
        <div>
            <h2>Notification Center</h2>
            <small>Manage all system notifications</small>
        </div>
    </div>

    <!-- ACTIONS -->
    <a href="../dashboard.php" class="view-btn">
        <i class="fa-solid fa-arrow-left"></i> Back
    </a>

    <a href="send.php" class="view-btn">
        <i class="fa-solid fa-plus"></i> Create Notification
    </a>

    <hr>

    <!-- FILTERS -->
    <a href="?filter=all" class="view-btn">All</a>
    <a href="?filter=unread" class="view-btn">Unread</a>
    <a href="?filter=training" class="view-btn">Training</a>
    <a href="?filter=evaluation" class="view-btn">Evaluation</a>

    <hr>

    <!-- NOTIFICATION LIST -->
    <div id="notification-list">

        <?php if ($notifications->num_rows > 0): ?>
            <?php while ($n = $notifications->fetch_assoc()): ?>

                <?php
                    $type = strtolower($n['type'] ?? 'default');

                    $icon = match ($type) {
                        'training' => 'fa-chalkboard-user',
                        'evaluation' => 'fa-clipboard-check',
                        default => 'fa-bell'
                    };
                ?>

                <div class="card notif-item notif-<?= htmlspecialchars($type) ?>">

                    <!-- ICON -->
                    <div class="notif-icon">
                        <i class="fa-solid <?= $icon ?>"></i>
                    </div>

                    <!-- CONTENT -->
                    <div class="notif-content">

                        <p class="notif-message">
                            <strong><?= htmlspecialchars($n['full_name']) ?></strong>

                            <?php if ((int)$n['is_read'] === 0): ?>
                                <span style="color:#ef4444;font-weight:700;">(UNREAD)</span>
                            <?php endif; ?>
                        </p>

                        <div class="notif-meta">
                            <span class="notif-type">
                                <?= htmlspecialchars($n['type']) ?>
                            </span>

                            <span class="notif-date">
                                <i class="fa-regular fa-clock"></i>
                                <?= date("M d, Y h:i A", strtotime($n['date_sent'])) ?>
                            </span>
                        </div>

                        <!-- ACTIONS -->
                        <div class="notif-actions">

                            <a class="view-btn" href="view.php?id=<?= (int)$n['notification_id'] ?>">
                                <i class="fa-solid fa-eye"></i> View
                            </a>

                            <form method="POST" onsubmit="return confirm('Delete this notification?')">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="delete_id" value="<?= (int)$n['notification_id'] ?>">
                                <button class="delete-btn" type="submit">
                                    <i class="fa-solid fa-trash"></i> Delete
                                </button>
                            </form>

                        </div>

                    </div>

                </div>

            <?php endwhile; ?>
        <?php else: ?>

            <div class="empty-state">
                <i class="fa-regular fa-bell-slash"></i>
                <p>No notifications found</p>
            </div>

        <?php endif; ?>

    </div>

</div>

<?php renderLayoutEnd(); ?>

<!-- ===================== SMOOTH & AMAZING ANIMATION (JavaScript Only) ===================== -->
<script>
// Beautiful staggered animation for notification cards
document.addEventListener('DOMContentLoaded', function() {
    const items = document.querySelectorAll('.notif-item');

    items.forEach((item, index) => {
        // Initial hidden state
        item.style.opacity = '0';
        item.style.transform = 'translateY(40px) scale(0.92)';

        // Trigger animation with staggered delay + bounce effect
        setTimeout(() => {
            item.style.transition = 'all 0.65s cubic-bezier(0.34, 1.56, 0.64, 1)'; // bouncy & premium feel
            item.style.transitionDelay = (index * 80) + 'ms';
            item.style.opacity = '1';
            item.style.transform = 'translateY(0) scale(1)';
        }, 120);
    });

    // Optional: Nice hover lift effect
    items.forEach(item => {
        item.addEventListener('mouseenter', () => {
            item.style.transition = 'transform 0.3s ease';
            item.style.transform = 'translateY(-6px) scale(1.02)';
        });

        item.addEventListener('mouseleave', () => {
            item.style.transform = 'translateY(0) scale(1)';
        });
    });
});
</script>

