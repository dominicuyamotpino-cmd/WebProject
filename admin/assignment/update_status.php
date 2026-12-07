<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';

$pageTitle = "Assignments";
include '../../layout/header.php';

// VALIDATE ID
$id = $_GET['id'] ?? null;

if (!$id || !is_numeric($id)) {
    die("Invalid assignment ID");
}

$id = (int) $id;

// FETCH CURRENT DATA (OPTIONAL FOR VALIDATION/UI)
$stmt = $conn->prepare("
    SELECT assignment_id, status 
    FROM training_assignment 
    WHERE assignment_id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$data) {
    die("Assignment not found");
}

// UPDATE STATUS
if (isset($_POST['update'])) {

    // CSRF validation
    if (!validateCsrf($_POST['csrf_token'] ?? '')) {
        die("Invalid CSRF token.");
    }

    $status = $_POST['status'] ?? '';

    // Allowed statuses (security + data integrity)
    $allowed_status = ['Assigned', 'Enrolled', 'Completed', 'Missed'];

    if (!in_array($status, $allowed_status, true)) {
        die("Invalid status value");
    }

    $update = $conn->prepare("
        UPDATE training_assignment 
        SET status = ?, is_viewed = 0 
        WHERE assignment_id = ?
    ");

    $update->bind_param("si", $status, $id);
    $update->execute();
    $update->close();

    header("Location: index.php");
    exit();
}

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_update_assignment.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_update_assignment.css') ?>">

<div class="container">

    <div class="card">

        <h2>Update Training Status</h2>

        <form method="POST">

            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <label>Status</label>
            <select aria-label="Status" name="status" required>
                <option value="Assigned" <?= ($data['status'] == 'Assigned') ? 'selected' : '' ?>>Assigned</option>
                <option value="Enrolled" <?= ($data['status'] == 'Enrolled') ? 'selected' : '' ?>>Enrolled</option>
                <option value="Completed" <?= ($data['status'] == 'Completed') ? 'selected' : '' ?>>Completed</option>
                <option value="Missed" <?= ($data['status'] == 'Missed') ? 'selected' : '' ?>>Missed</option>
            </select>

            <button type="submit" name="update">Update Status</button>

        </form>

        <p style="margin-top:16px;"><a href="index.php">&larr; Back to assignments</a></p>

    </div>

</div>

<?php renderLayoutEnd(); ?>
