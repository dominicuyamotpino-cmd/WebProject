<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';

$pageTitle = "Programs";
include '../../layout/header.php';

// FETCH CATEGORIES
$categories = $conn->query("SELECT * FROM skill_category");

// HANDLE FORM SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {

    // CSRF Validation
    if (!validateCsrf($_POST['csrf_token'] ?? '')) {
        die("Invalid security token.");
    }

    // CLEAN INPUTS
    $title     = trim($_POST['title'] ?? '');
    $desc      = trim($_POST['description'] ?? '');
    $cat       = (int) ($_POST['category_id'] ?? 0);
    $provider  = trim($_POST['provider'] ?? '');
    $schedule  = $_POST['schedule'] ?? null;
    $location  = trim($_POST['location'] ?? '');
    $slots     = (int) ($_POST['slots'] ?? 0);

    // FORMAT DATETIME (HTML5 -> MYSQL)
    if (!empty($schedule)) {
        $schedule = str_replace("T", " ", $schedule) . ":00";
    }

    // VALIDATION
    if ($title === '' || $cat <= 0) {
        echo "<script>alert('Title and Category are required');</script>";
    }
    elseif ($slots < 1) {
        echo "<script>alert('Slots must be at least 1');</script>";
    }
    elseif (empty($provider)) {
        echo "<script>alert('Provider is required');</script>";
    }
    elseif (empty($location)) {
        echo "<script>alert('Location is required');</script>";
    }
    else {
        // Check for duplicate training program
        $dupCheck = $conn->prepare("SELECT 1 FROM training_program WHERE title = ? LIMIT 1");
        $dupCheck->bind_param("s", $title);
        $dupCheck->execute();
        
        if ($dupCheck->get_result()->num_rows > 0) {
            echo "<script>alert('A training program with this title already exists.');</script>";
        } else {
            // PREPARED INSERT (SAFE)
            $stmt = $conn->prepare("
                INSERT INTO training_program
                (program_id, title, description, category_id, provider, schedule, location, slots)
                SELECT COALESCE(MAX(program_id), 0) + 1, ?, ?, ?, ?, ?, ?, ? FROM training_program
            ");

            $stmt->bind_param(
                "ssisssi",
                $title,
                $desc,
                $cat,
                $provider,
                $schedule,
                $location,
                $slots
            );

            if ($stmt->execute()) {
                // REDIRECT
                header("Location: index.php");
                exit();
            } else {
                echo "<script>alert('Failed to add program.');</script>";
            }
        }
    }
}

// RENDER LAYOUT
renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_add_training_program.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_add_training_program.css') ?>">

<div class="container">

    <h2>Add Training Program</h2>

    <a href="index.php">← Back</a>

    <br><br>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

        <input aria-label="Program Title" type="text" name="title" placeholder="Program Title" required>

        <textarea aria-label="Description" name="description" placeholder="Description"></textarea>

        <select aria-label="Category" name="category_id" required>
            <option value="">Select Category</option>
            <?php while ($row = $categories->fetch_assoc()): ?>
                <option value="<?= $row['category_id'] ?>">
                    <?= htmlspecialchars($row['category_name']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <input aria-label="Provider" type="text" name="provider" placeholder="Provider">

        <!-- DATETIME INPUT (FIXED FOR MYSQL DATETIME) -->
        <input aria-label="Schedule" type="datetime-local" name="schedule" required>

        <input aria-label="Location" type="text" name="location" placeholder="Location">

        <input aria-label="Slots" type="number" name="slots" placeholder="Slots" min="1" required>

        <button type="submit" name="submit">Add Program</button>

    </form>

</div>

<?php renderLayoutEnd(); ?>

