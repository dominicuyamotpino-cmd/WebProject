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

$stmt = $conn->prepare("SELECT category_id, category_name FROM skill_category ORDER BY category_id DESC");
$stmt->execute();
$result = $stmt->get_result();

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_skill_category.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_skill_category.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container">

    <div class="card">
        <h2><i class="fas fa-layer-group"></i> Skill Categories</h2>

        <div style="margin-bottom:15px;">
            <a href="add.php">
                <button type="button">+ Add Category</button>
            </a>
            <a href="../skills/index.php">
                <button type="button">← Back to Skills</button>
            </a>
        </div>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Category Name</th>
                    <th style="width:160px;">Actions</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr>

                        <td data-label="ID">
                            <?= $row['category_id'] ?>
                        </td>

                        <td data-label="Category Name">
                            <?= htmlspecialchars($row['category_name']) ?>
                        </td>

                        <td data-label="Actions">
                            <a href="edit.php?id=<?= $row['category_id'] ?>">
                                <button type="button" class="btn-edit">
                                    <i class="fas fa-pen"></i> Edit
                                </button>
                            </a>

                            <a href="delete.php?id=<?= $row['category_id'] ?>&csrf_token=<?= $_SESSION['csrf_token'] ?>"
                               onclick="return confirm('Are you sure you want to delete this category?')">
                                <button type="button" class="btn-delete">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </a>
                        </td>

                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3" style="text-align:center; padding:25px;">
                        No categories found
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>

        </table>
    </div>

</div>

<?php renderLayoutEnd(); ?>

