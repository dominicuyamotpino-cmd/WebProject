<?php
// notification.php
session_start();
include("../config/db.php");
include("layout.php");
$pageTitle = "Notification";
include '../layout/header.php';

$pageTitle = "Notifications";

// AUTH CHECK
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

// GET RESIDENT ID
$stmt = $conn->prepare("
    SELECT resident_id 
    FROM resident 
    WHERE user_id = ? 
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();

if (!$res) {
    die("Resident profile not found. Please complete your profile.");
}

$resident_id = (int) $res['resident_id'];

// FETCH NOTIFICATIONS
$stmt = $conn->prepare("
    SELECT notification_id, message, type, date_sent, is_read
    FROM notification
    WHERE resident_id = ?
    ORDER BY date_sent DESC
");
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$result = $stmt->get_result();

// UNREAD COUNT
$stmt = $conn->prepare("
    SELECT COUNT(*) AS unread_count
    FROM notification
    WHERE resident_id = ? AND is_read = 0
");
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$unread = $stmt->get_result()->fetch_assoc()['unread_count'];

renderResidentLayoutStart();
?>

<link rel="stylesheet" href="../assets/css/resident_notifications.css?v=<?= filemtime(__DIR__ . '/../assets/css/resident_notifications.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<div class="container">

    <!-- HEADER -->
    <div class="card header-card">
        <i class="fas fa-bell notification-icon-main"></i>

        <div>
            <h2>
                Notifications
                <?php if ($unread > 0): ?>
                    <span class="badge" id="unread-count"><?= $unread ?></span>
                <?php endif; ?>
            </h2>
            <p>Stay updated with your training, evaluations, and announcements.</p>
        </div>
    </div>

    <!-- LIST -->
    <div class="notification-list">

        <?php if ($result->num_rows > 0): ?>

            <?php while ($n = $result->fetch_assoc()):

                $type = strtolower($n['type'] ?? '');

                // Default icon
                $icon = 'fa-info-circle';
                $colorClass = 'notif-default';

                if (str_contains($type, 'training')) {
                    $icon = 'fa-chalkboard-user';
                    $colorClass = 'notif-training';
                } elseif (str_contains($type, 'evaluation')) {
                    $icon = 'fa-clipboard-check';
                    $colorClass = 'notif-evaluation';
                }

                $isUnread = ((int)$n['is_read'] === 0);
            ?>

                <div class="notif-item card <?= $colorClass ?> <?= $isUnread ? 'unread' : '' ?>">

                    <!-- ICON -->
                    <div class="notif-icon">
                        <i class="fas <?= $icon ?>"></i>
                    </div>

                    <!-- CONTENT -->
                    <div class="notif-content">

                        <p class="notif-message">
                            <?= htmlspecialchars($n['message']) ?>

                            <?php if ($isUnread): ?>
                                <span class="unread-dot"></span>
                            <?php endif; ?>
                        </p>

                        <div class="notif-meta">
                            <span class="notif-type">
                                <?= htmlspecialchars(ucfirst($n['type'])) ?>
                            </span>

                            <span class="notif-date">
                                <i class="far fa-clock"></i>
                                <?= date("M d, Y • h:i A", strtotime($n['date_sent'])) ?>
                            </span>
                        </div>

                        <!-- ACTIONS -->
                        <div class="notif-actions">

                            <a href="notification_view.php?id=<?= (int)$n['notification_id'] ?>" class="view-btn">
                                <i class="fas fa-eye"></i> View
                            </a>

                            <a href="resident_delete_notification.php?id=<?= (int)$n['notification_id'] ?>"
                                onclick="return confirm('Delete this notification?');"
                                class="delete-btn" aria-label="Delete this notification">
                                <i class="fas fa-trash"></i>
                            </a>

                        </div>

                    </div>

                    <!-- NEW BADGE -->
                    <?php if ($isUnread): ?>
                        <span class="unread-badge">NEW</span>
                    <?php endif; ?>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="card empty-state">
                <i class="fas fa-bell-slash fa-3x" style="opacity: 0.3;"></i>
                <p>No notifications yet.</p>
                <small>You will be notified about updates here.</small>
            </div>

        <?php endif; ?>

    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const items = document.querySelectorAll('.notif-item');

        items.forEach((item, index) => {
            item.style.animationDelay = (index * 70) + 'ms';
        });

        document.querySelectorAll('.view-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const item = this.closest('.notif-item');
                const badge = item.querySelector('.unread-badge');
                const count = document.getElementById('unread-count');

                if (badge) badge.remove();
                if (item) item.classList.remove('unread');

                if (count) {
                    let val = parseInt(count.textContent || 0);
                    if (val > 1) count.textContent = val - 1;
                    else count.remove();
                }
            });
        });
    });
</script>

<?php renderResidentLayoutEnd(); ?>
