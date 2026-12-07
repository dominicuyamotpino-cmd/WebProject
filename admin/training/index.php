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

// FILTER INPUTS (SAFE)
$search   = trim($_GET['search'] ?? '');
$category = $_GET['category'] ?? '';
$provider = trim($_GET['provider'] ?? '');

// BASE QUERY
$sql = "
    SELECT tp.*, sc.category_name
    FROM training_program tp
    LEFT JOIN skill_category sc 
    ON tp.category_id = sc.category_id
    WHERE 1=1
";

$params = [];
$types = "";

/* Search Filter */
if (!empty($search)) {
    $sql .= " AND tp.title LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}

/* Category Filter */
if (!empty($category)) {
    $sql .= " AND tp.category_id = ?";
    $params[] = $category;
    $types .= "i";
}

/* Provider Filter */
if (!empty($provider)) {
    $sql .= " AND tp.provider LIKE ?";
    $params[] = "%$provider%";
    $types .= "s";
}

$sql .= " ORDER BY tp.schedule DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

/* Filter Options using prepared statements */
$catStmt = $conn->prepare("SELECT * FROM skill_category");
$catStmt->execute();
$categories = $catStmt->get_result();

$provStmt = $conn->prepare("SELECT DISTINCT provider FROM training_program");
$provStmt->execute();
$providers = $provStmt->get_result();

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_training_program.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_training_program.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container">

    <!-- HEADER -->
    <h2><i class="fas fa-graduation-cap"></i> Training Programs</h2>

    <div style="margin-bottom:15px; display: flex; gap: 10px; align-items: center;">
        <a href="../dashboard.php"><button type="button">← Back</button></a>
        <a href="add.php"><button type="button">+ Add Program</button></a>
        <a href="export.php?<?= http_build_query($_GET) ?>" class="btn-csv">
            <i class="fas fa-file-csv"></i> Download CSV
        </a>
    </div>

    <!-- FILTER FORM -->
  <!-- FILTER FORM -->
<form method="GET">
    <input aria-label="Search title..." type="text"
           name="search"
           placeholder="Search title..."
           value="<?= htmlspecialchars($search) ?>">

    <div class="select-wrapper">
        <select aria-label="Category" name="category">
            <option value="">All Categories</option>
            <?php while($c = $categories->fetch_assoc()): ?>
                <option value="<?= $c['category_id'] ?>"
                    <?= ($category == $c['category_id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['category_name']) ?>
                </option>
            <?php endwhile; ?>
        </select>
    </div>

    <div class="select-wrapper">
        <select aria-label="Provider" name="provider">
            <option value="">All Providers</option>
            <?php while($p = $providers->fetch_assoc()): ?>
                <option value="<?= htmlspecialchars($p['provider']) ?>"
                    <?= ($provider == $p['provider']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($p['provider']) ?>
                </option>
            <?php endwhile; ?>
        </select>
    </div>

    <button type="submit">Filter</button>

    <a href="index.php">
        <button type="button">Reset</button>
    </a>
</form>

    <!-- TABLE -->
    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Category</th>
                <th>Provider</th>
                <th>Schedule</th>
                <th>Location</th>
                <th>Slots</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody id="training-table">
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['title']) ?></td>
                    <td><?= htmlspecialchars($row['category_name']) ?></td>
                    <td><?= htmlspecialchars($row['provider']) ?></td>
                    <td><?= !empty($row['schedule']) ? date("M d, Y h:i A", strtotime($row['schedule'])) : 'N/A' ?></td>
                    <td><?= htmlspecialchars($row['location']) ?></td>
                    <td><?= htmlspecialchars($row['slots']) ?></td>

                    <td>
                        <a href="edit.php?id=<?= $row['program_id'] ?>">
                            <button type="button">Edit</button>
                        </a>

                        <a href="delete.php?id=<?= $row['program_id'] ?>&csrf_token=<?= $_SESSION['csrf_token'] ?>"
                           onclick="return confirm('Delete this training program?')">
                            <button type="button">Delete</button>
                        </a>

                        <a href="assign.php?program_id=<?= $row['program_id'] ?>">
                            <button type="button">Assign</button>
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="7" style="text-align:center;">
                    No training programs found
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php renderLayoutEnd(); ?>

<!-- ===================== SMOOTH TABLE ROW TRANSITION (JS ONLY) ===================== -->
<script>
// Smooth fade-in transition for table rows
document.addEventListener('DOMContentLoaded', function() {
    const rows = document.querySelectorAll('#training-table tr');

    rows.forEach((row, index) => {
        // Initial hidden state
        row.style.opacity = '0';
        row.style.transform = 'translateY(25px)';

        // Trigger staggered animation
        setTimeout(() => {
            row.style.transition = 'all 0.5s cubic-bezier(0.25, 0.1, 0.25, 1)';
            row.style.transitionDelay = (index * 50) + 'ms';
            row.style.opacity = '1';
            row.style.transform = 'translateY(0)';
        }, 80);
    });
});
</script>


