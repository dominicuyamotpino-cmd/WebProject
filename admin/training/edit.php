<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';

$pageTitle = "Programs";
    include '../../layout/header.php';

if ($_SESSION['role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

/* VALIDATE ID */
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    die("Invalid program ID.");
}

/* FETCH DATA */
$stmt = $conn->prepare("SELECT * FROM training_program WHERE program_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    die("Training program not found.");
}

/* CATEGORIES */
$categories = $conn->query("SELECT * FROM skill_category");

/* UPDATE */
if (isset($_POST['update'])) {

    $title       = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category_id = (int) $_POST['category_id'];
    $provider    = trim($_POST['provider']);
    $schedule    = trim($_POST['schedule']);
    $location    = trim($_POST['location']);
    $slots       = (int) $_POST['slots'];

    if ($title === '' || $category_id <= 0) {
        echo "<script>alert('Title and Category are required');</script>";
    } elseif ($slots < 1) {
        echo "<script>alert('Slots must be at least 1');</script>";
    } else {

        $stmt = $conn->prepare("
            UPDATE training_program 
            SET title=?, description=?, category_id=?, provider=?, schedule=?, location=?, slots=?
            WHERE program_id=?
        ");

        $stmt->bind_param(
            "ssisssii",
            $title,
            $description,
            $category_id,
            $provider,
            $schedule,
            $location,
            $slots,
            $id
        );

        if ($stmt->execute()) {
            header("Location: index.php");
            exit();
        }

        error_log('Training update failed: ' . $stmt->error);
        $_SESSION['error'] = 'The training program could not be updated. Please try again.';
    }
}

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_edit_training_program.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_edit_training_program.css') ?>">

<div class="container">

    <div class="card">

        <h2>Edit Training Program</h2>

        <a href="index.php">← Back</a>

        <form method="POST">

            <!-- TITLE -->
            <label>Program Title</label>
            <input aria-label="Program Title" type="text" name="title"
                   value="<?= htmlspecialchars($data['title']) ?>"
                   placeholder="Enter program title" required>

            <!-- DESCRIPTION -->
            <label>Description</label>
            <textarea aria-label="Description" name="description"
                      placeholder="Enter description"><?= htmlspecialchars($data['description']) ?></textarea>

            <!-- CATEGORY -->
            <label>Category</label>
            <select aria-label="Category" name="category_id" required>
                <option value="">Select Category</option>
                <?php while($row = $categories->fetch_assoc()): ?>
                    <option value="<?= $row['category_id'] ?>"
                        <?= ($row['category_id'] == $data['category_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($row['category_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <!-- PROVIDER -->
            <label>Provider</label>
            <input aria-label="Provider" type="text" name="provider"
                   value="<?= htmlspecialchars($data['provider']) ?>"
                   placeholder="Enter provider">

            <!-- SCHEDULE -->
            <label>Schedule</label>
            <input aria-label="Schedule" type="datetime-local" name="schedule"
            value="<?= !empty($data['schedule']) ? date('Y-m-d\TH:i', strtotime($data['schedule'])) : '' ?>">

            <!-- LOCATION -->
            <label>Location</label>
            <input aria-label="Location" type="text" name="location"
                   value="<?= htmlspecialchars($data['location']) ?>"
                   placeholder="Enter location">

            <!-- SLOTS -->
            <label>Slots</label>
            <input aria-label="Slots" type="number" name="slots"
                   value="<?= (int)$data['slots'] ?>"
                   min="1"
                   placeholder="Enter number of slots">

            <!-- BUTTON -->
            <button type="submit" name="update">Update Program</button>

        </form>

    </div>

</div>

<?php renderLayoutEnd(); ?>

