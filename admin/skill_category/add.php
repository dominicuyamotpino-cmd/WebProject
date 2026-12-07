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

// HANDLE FORM SUBMISSION (SAFE VERSION)
$error = "";

if (isset($_POST['submit'])) {

    $name = trim($_POST['category_name']);

    if (!empty($name)) {

        // Prepared statement (SECURE)
        // skill_category.category_id is a plain INT primary key with no
        // AUTO_INCREMENT, so the id must be supplied: without it the first
        // category is stored as 0 and the next save fails as a duplicate key.
        $stmt = $conn->prepare("
            INSERT INTO skill_category (category_id, category_name)
            SELECT COALESCE(MAX(category_id), 0) + 1, ?
            FROM skill_category
        ");
        $stmt->bind_param("s", $name);

        if ($stmt->execute()) {
            header("Location: index.php");
            exit();
        } else {
            $error = "Failed to add category.";
        }

    } else {
        $error = "Category name is required.";
    }
}

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_add_category.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_add_category.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container">

    <div class="card">

        <h2><i class="fas fa-plus-circle"></i> Add Skill Category</h2>

        <!-- BACK BUTTON -->
        <a href="index.php">
            <button type="button">← Back</button>
        </a>

        <br>

        <!-- ERROR MESSAGE -->
        <?php if (!empty($error)): ?>
            <div style="
                background: rgba(239,68,68,0.1);
                color: #ef4444;
                padding: 10px 14px;
                border-radius: 10px;
                margin-bottom: 15px;
                font-size: 13px;
                border: 1px solid rgba(239,68,68,0.2);
            ">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <!-- FORM -->
        <form method="POST">

            <label>Category Name</label>
            <input aria-label="Category Name" type="text" name="category_name" placeholder="Enter category name..." required>

            <div style="margin-top:15px;">
                <button type="submit" name="submit">
                    <i class="fas fa-save"></i> Save Category
                </button>
            </div>

        </form>

    </div>

</div>

<?php renderLayoutEnd(); ?>

