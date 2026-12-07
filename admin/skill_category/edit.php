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

// VALIDATE ID
$id = $_GET['id'] ?? null;

if (!$id || !is_numeric($id)) {
    die("Invalid category ID");
}

// FETCH CATEGORY (SAFE)
$stmt = $conn->prepare("SELECT * FROM skill_category WHERE category_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$category = $result->fetch_assoc();

if (!$category) {
    die("Category not found");
}

// UPDATE CATEGORY (SAFE)
$error = "";

if (isset($_POST['update'])) {

    $name = trim($_POST['category_name']);

    if (!empty($name)) {

        $update = $conn->prepare("
            UPDATE skill_category 
            SET category_name = ? 
            WHERE category_id = ?
        ");

        $update->bind_param("si", $name, $id);

        if ($update->execute()) {
            header("Location: index.php");
            exit();
        } else {
            $error = "Failed to update category.";
        }

    } else {
        $error = "Category name cannot be empty.";
    }
}

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_edit_category.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_edit_category.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container">

    <div class="card">

        <h2><i class="fas fa-edit"></i> Edit Category</h2>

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
            <input aria-label="Category Name" type="text"
                   name="category_name"
                   value="<?= htmlspecialchars($category['category_name']) ?>"
                   required>

            <div style="margin-top:15px;">
                <button type="submit" name="update">
                    <i class="fas fa-save"></i> Update Category
                </button>
            </div>

        </form>

    </div>

</div>

<?php renderLayoutEnd(); ?>

