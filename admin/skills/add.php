<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';

$pageTitle = "Skills";

// FETCH CATEGORIES
$categories = $conn->query("SELECT * FROM skill_category");

$error = '';

// HANDLE FORM SUBMISSION (SECURE)
// Handled before the layout prints anything, so a successful save redirects.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {

    // CSRF Validation
    if (!validateCsrf($_POST['csrf_token'] ?? '')) {
        die("Invalid security token.");
    }

    $skill_name  = trim($_POST['skill_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);

    // VALIDATION
    if ($skill_name === '' || $category_id <= 0) {
        $error = "Skill name and category are required.";
    } else {
        // Duplicates are blocked inside the same category only - the same rule
        // the table's unique_skill_category key enforces.
        $dupCheck = $conn->prepare("SELECT 1 FROM skills WHERE category_id = ? AND skill_name = ? AND is_deleted = 0 LIMIT 1");
        $dupCheck->bind_param("is", $category_id, $skill_name);
        $dupCheck->execute();

        if ($dupCheck->get_result()->num_rows > 0) {
            $error = "That skill already exists in the selected category.";
        } else {
            // skills.skill_id is a plain INT primary key with no AUTO_INCREMENT,
            // so the id has to be supplied. Leaving it out stored 0 for the
            // first skill and then failed every later save with
            // "Duplicate entry '0' for key 'PRIMARY'" - the blank page after
            // pressing Save.
            $stmt = $conn->prepare("
                INSERT INTO skills (skill_id, category_id, skill_name, description)
                SELECT COALESCE(MAX(skill_id), 0) + 1, ?, ?, ?
                FROM skills
            ");

            $stmt->bind_param("iss", $category_id, $skill_name, $description);

            if ($stmt->execute()) {
                header("Location: index.php?success=1");
                exit();
            }

            error_log('Skill insert failed: ' . $stmt->error);

            if ((int) $conn->errno === 1062) {
                $error = "That skill already exists in the selected category.";
            } else {
                $error = "The skill could not be saved. Please try again.";
            }
        }
    }
}

// The <head> is printed only after the save has been dealt with.
include '../../layout/header.php';

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_skills_add.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_skills_add.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container">

    <div class="card">

        <h2><i class="fas fa-plus-circle"></i> Add New Skill</h2>

        <!-- ERROR MESSAGE -->
        <?php if (!empty($error)): ?>
            <p style="color:red; font-weight:600; margin-bottom:10px;">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <!-- FORM -->
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

            <input aria-label="Enter Skill Name" type="text"
                   name="skill_name"
                   placeholder="Enter Skill Name"
                   required>

            <textarea aria-label="Skill Description (optional)" name="description"
                      placeholder="Skill Description (optional)"></textarea>

            <select aria-label="Category" name="category_id" required>
                <option value="">Select Category</option>

                <?php while($row = $categories->fetch_assoc()): ?>
                    <option value="<?= $row['category_id'] ?>">
                        <?= htmlspecialchars($row['category_name']) ?>
                    </option>
                <?php endwhile; ?>

            </select>

            <button type="submit" name="submit">
                <i class="fas fa-save"></i> Save Skill
            </button>

        </form>

        <!-- BACK BUTTON -->
        <div style="margin-top:15px;">
            <a href="index.php">
                <button type="button">← Back</button>
            </a>
        </div>

    </div>

</div>

<?php renderLayoutEnd(); ?>
