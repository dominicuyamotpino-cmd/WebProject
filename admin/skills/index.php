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

// FETCH CATEGORIES using prepared statement
$catStmt = $conn->prepare("SELECT * FROM skill_category");
$catStmt->execute();
$categories = $catStmt->get_result();

// FILTER INPUTS (SAFE)
$search = trim($_GET['search'] ?? '');
$category_id = $_GET['category_id'] ?? '';

// BASE QUERY
$sql = "
SELECT s.*, c.category_name
FROM skills s
LEFT JOIN skill_category c ON s.category_id = c.category_id
WHERE s.is_deleted = 0
";

$params = [];
$types = "";

/* Search Filter */
if (!empty($search)) {
    $sql .= " AND s.skill_name LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}

/* Category Filter */
if (!empty($category_id)) {
    $sql .= " AND s.category_id = ?";
    $params[] = $category_id;
    $types .= "i";
}

$sql .= " ORDER BY s.skill_id DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_skills.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_skills.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container">

    <!-- HEADER -->
    <div class="card">
        <h2>Skills Management</h2>

        <!-- NAV BUTTONS -->
        <div style="margin-bottom:15px;">
            <a href="add.php"><button type="button">+ Add Skill</button></a>
            <a href="../skill_category/index.php"><button type="button">Manage Categories</button></a>
            <a href="../dashboard.php"><button type="button">← Back</button></a>
        </div>

        <!-- FILTER FORM -->
        <form method="GET">
            <input type="text" name="search"
                   aria-label="Search skills"
                   placeholder="Search skill..."
                   value="<?= htmlspecialchars($search) ?>">

            <select name="category_id" aria-label="Filter by skill category">
                <option value="">All Categories</option>
                <?php while ($cat = $categories->fetch_assoc()): ?>
                    <option value="<?= $cat['category_id'] ?>"
                        <?= ($category_id == $cat['category_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['category_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <button type="submit">Filter</button>

            <a href="index.php">
                <button type="button">Reset</button>
            </a>
        </form>
    </div>

    <!-- TABLE -->
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Skill</th>
                    <th>Description</th>
                    <th>Category</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody id="skills-table">
            <?php if ($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['skill_id'] ?></td>
                        <td><?= htmlspecialchars($row['skill_name']) ?></td>
                        <td><?= htmlspecialchars($row['description']) ?></td>
                        <td><?= htmlspecialchars($row['category_name']) ?></td>
                        <td>
                            <a href="edit.php?id=<?= $row['skill_id'] ?>">
                                <button type="button">Edit</button>
                            </a>

                            <a href="delete.php?id=<?= (int) $row['skill_id'] ?>&csrf_token=<?= urlencode($_SESSION['csrf_token']) ?>"
                               onclick="return confirm('Delete this skill?')">
                                <button type="button">Delete</button>
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align:center;">
                        No skills found
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<?php renderLayoutEnd(); ?>

<!-- ===================== SMOOTH ROW TRANSITION ===================== -->
<script>
// Smooth fade-in transition for table rows (No CSS added)
document.addEventListener('DOMContentLoaded', function() {
    const rows = document.querySelectorAll('#skills-table tr');

    rows.forEach((row, index) => {
        // Set initial hidden state
        row.style.opacity = '0';
        row.style.transform = 'translateY(20px)';

        // Trigger animation with staggered delay
        setTimeout(() => {
            row.style.transition = 'all 0.45s cubic-bezier(0.25, 0.1, 0.25, 1)';
            row.style.transitionDelay = (index * 45) + 'ms';
            row.style.opacity = '1';
            row.style.transform = 'translateY(0)';
        }, 100);
    });
});
</script>

