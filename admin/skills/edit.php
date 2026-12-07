<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';

$pageTitle = "Skills";
    include '../../layout/header.php';

if ($_SESSION['role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

// VALIDATE ID SAFELY
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid request.");
}

$id = (int) $_GET['id'];

// FETCH SKILL (SAFE PREPARED STATEMENT)
$stmt = $conn->prepare("SELECT * FROM skills WHERE skill_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$skill = $stmt->get_result()->fetch_assoc();

if (!$skill) {
    die("Skill not found.");
}

// FETCH CATEGORIES
$categories = $conn->query("SELECT * FROM skill_category");

// UPDATE HANDLER
if (isset($_POST['update'])) {

    $name = trim($_POST['skill_name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $cat  = (int) ($_POST['category_id'] ?? 0);

    if ($name === '' || $cat <= 0) {
        $_SESSION['error'] = 'Skill name and category are required.';
    } else {
        // skills has UNIQUE (category_id, skill_name): renaming a skill onto a
        // name already used in that category used to abort the whole request.
        $dupCheck = $conn->prepare("
            SELECT 1 FROM skills
            WHERE category_id = ? AND skill_name = ? AND skill_id <> ?
            LIMIT 1
        ");
        $dupCheck->bind_param("isi", $cat, $name, $id);
        $dupCheck->execute();

        if ($dupCheck->get_result()->num_rows > 0) {
            $_SESSION['error'] = 'Another skill in this category already uses that name.';
        } else {
            $stmt = $conn->prepare("
                UPDATE skills 
                SET skill_name = ?, description = ?, category_id = ?
                WHERE skill_id = ?
            ");

            $stmt->bind_param("ssii", $name, $desc, $cat, $id);

            if ($stmt->execute()) {
                $_SESSION['success'] = 'Skill updated.';
                header("Location: index.php");
                exit();
            }

            error_log('Skill update failed: ' . $stmt->error);
            $_SESSION['error'] = 'The skill could not be updated. Please try again.';
        }
    }
}

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_edit_skills.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_edit_skills.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container">

    <div class="card">

        <h2><i class="fa-solid fa-pen-to-square"></i> Edit Skill</h2>

        <form method="POST">

            <!-- SKILL NAME -->
            <div class="form-group">
                <label>Skill Name</label>
                <input aria-label="Skill Name" type="text" name="skill_name"
                       value="<?= htmlspecialchars($skill['skill_name']) ?>"
                       required>
            </div>

            <!-- DESCRIPTION -->
            <div class="form-group">
                <label>Description</label>
                <textarea aria-label="Description" name="description"><?= htmlspecialchars($skill['description']) ?></textarea>
            </div>

            <!-- CATEGORY -->
            <div class="form-group">
                <label>Category</label>
                <select aria-label="Category" name="category_id" required>
                    <?php while ($row = $categories->fetch_assoc()): ?>
                        <option value="<?= $row['category_id'] ?>"
                            <?= ($row['category_id'] == $skill['category_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($row['category_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- ACTION BUTTONS -->
            <div class="button-group">

                <button type="submit" name="update" class="btn-save">
                    <i class="fa-solid fa-floppy-disk"></i> Update Skill
                </button>

                <a href="index.php" class="btn-cancel">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

<?php renderLayoutEnd(); ?>

