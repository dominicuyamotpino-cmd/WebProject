<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';

$pageTitle = "Send Notification";
include '../../layout/header.php';

// SEARCH & FILTER LOGIC
$search = $_GET['search'] ?? '';
$barangay = $_GET['barangay'] ?? '';

$sql = "
    SELECT 
        r.resident_id,
        CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name, r.suffix) AS full_name,
        a.barangay,
        a.city
    FROM resident r
    LEFT JOIN address a ON r.address_id = a.address_id
    WHERE 1=1
";

$filterTypes = '';
$filterParams = [];

if ($search !== '') {
    $sql .= " AND (r.first_name LIKE ? OR r.last_name LIKE ?)";
    $like = "%$search%";
    $filterParams[] = $like;
    $filterParams[] = $like;
    $filterTypes .= 'ss';
}
if ($barangay !== '') {
    $sql .= " AND a.barangay = ?";
    $filterParams[] = $barangay;
    $filterTypes .= 's';
}

$stmt = $conn->prepare($sql);
if (!empty($filterParams)) {
    $stmt->bind_param($filterTypes, ...$filterParams);
}
$stmt->execute();
$residents = $stmt->get_result();

// POST ACTION: SEND NOTIFICATION
if (isset($_POST['send'])) {
    // CSRF validation
    if (!validateCsrf($_POST['csrf_token'] ?? '')) {
        die("Invalid security token. Please refresh the page and try again.");
    }

    $resident_id = (int) $_POST['resident_id'];
    $message = trim($_POST['message']);
    $type = trim($_POST['type']);

    $allowedTypes = ['Info', 'Training', 'Evaluation'];
    if (!in_array($type, $allowedTypes)) { $type = 'Info'; }

    if ($resident_id <= 0) {
        $_SESSION['error'] = 'Please select a resident.';
    } elseif (empty($message)) {
        $_SESSION['error'] = 'Please enter a message.';
    } else {
        // notification has UNIQUE (resident_id, message(255), type): sending the
        // same message to the same resident again used to abort the request.
        // Re-sending refreshes the existing row instead.
        $stmt = $conn->prepare("
            INSERT INTO notification (resident_id, message, type, date_sent, is_read)
            VALUES (?, ?, ?, NOW(), 0)
            ON DUPLICATE KEY UPDATE date_sent = NOW(), is_read = 0
        ");
        $stmt->bind_param("iss", $resident_id, $message, $type);

        if ($stmt->execute()) {
            $_SESSION['success'] = 'Notification sent to the selected resident.';
            header("Location: index.php");
            exit();
        }

        error_log('Notification send failed: ' . $stmt->error);
        $_SESSION['error'] = 'The notification could not be sent. Please try again.';
    }
}

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_send_notification.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_send_notification.css') ?>">
<!-- Link to your shared Design System CSS if available, otherwise styles are below -->

<div class="container">
    <div class="header-section">
        <h2><i class="fa-solid fa-paper-plane"></i> Send Notification</h2>
        <a href="index.php" class="back-btn"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <div class="grid-layout">
        <!-- LEFT COLUMN: RESIDENT SELECTION -->
        <div class="card search-section">
            <div class="section-title">Step 1: Find Resident</div>
            <form method="GET" class="filter-form">
                <input aria-label="Name..." type="text" name="search" placeholder="Name..." value="<?= htmlspecialchars($search) ?>">
                <input aria-label="Barangay..." type="text" name="barangay" placeholder="Barangay..." value="<?= htmlspecialchars($barangay) ?>">
                <button type="submit" class="btn-filter" aria-label="Search residents"><i class="fa fa-search" aria-hidden="true"></i></button>
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Barangay</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($r = $residents->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['full_name']) ?></td>
                                <td><small><?= htmlspecialchars($r['barangay'] ?? '-') ?></small></td>
                                <td>
                                    <!-- Data attributes keep the name out of executable inline JS -->
                                    <button type="button" class="btn-select"
                                            data-resident-id="<?= (int) $r['resident_id'] ?>"
                                            data-resident-name="<?= htmlspecialchars($r['full_name'], ENT_QUOTES, 'UTF-8') ?>">
                                        Select
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- RIGHT COLUMN: NOTIFICATION FORM -->
        <div class="card form-section">
            <div class="section-title">Step 2: Compose Message</div>
            <form method="POST" class="glass-form">
                
                <div class="selected-badge" id="selected-name-display">
                    No resident selected
                </div>

                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="resident_id" id="form-resident-id" required>

                <div class="form-group">
                    <label><i class="fa-solid fa-tags"></i> Category</label>
                    <select aria-label="Category" name="type" class="glass-input">
                        <option value="Info">General Info</option>
                        <option value="Training">Training Invitation</option>
                        <option value="Evaluation">Evaluation Result</option>
                    </select>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-message"></i> Message Content</label>
                    <textarea aria-label="Message Content" name="message" class="glass-input" rows="5" placeholder="Type your announcement here..." required></textarea>
                </div>

                <button type="submit" name="send" class="btn-send">
                    <i class="fa-solid fa-paper-plane"></i> Dispatch Notification
                </button>
            </form>
        </div>
    </div>
</div>

<script>
/**
 * Auto-fills the hidden ID and updates the UI display
 */
function selectResident(id, name) {
    document.getElementById('form-resident-id').value = id;

    // Build the label with textContent so a resident name can never be
    // interpreted as HTML.
    const display = document.getElementById('selected-name-display');
    display.textContent = '';

    const icon = document.createElement('i');
    icon.className = 'fa-solid fa-user-check';

    const text = document.createElement('span');
    text.append(' Sending to: ');

    const strong = document.createElement('strong');
    strong.textContent = name;

    text.append(strong);
    display.append(icon, text);
    display.classList.add('active');

    // Visual feedback: scroll to form on mobile
    if (window.innerWidth < 768) {
        document.querySelector('.form-section').scrollIntoView({ behavior: 'smooth' });
    }
}

document.querySelectorAll('.btn-select').forEach(function (btn) {
    btn.addEventListener('click', function () {
        selectResident(this.dataset.residentId, this.dataset.residentName);
    });
});
</script>

<?php renderLayoutEnd(); ?>

