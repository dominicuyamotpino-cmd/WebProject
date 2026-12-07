<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';

$pageTitle = "Evaluation";
    include '../../layout/header.php';

// FILTER INPUTS
$search = trim($_GET['search'] ?? '');
$date   = $_GET['date'] ?? '';

// DELETE (SECURE POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {

    $delete_id = (int) $_POST['delete_id'];

    $stmt = $conn->prepare("DELETE FROM evaluation WHERE evaluation_id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();

    header("Location: index.php");
    exit();
}

// BASE QUERY
$sql = "
SELECT 
    e.evaluation_id,
    e.date_evaluated,
    e.notes,

    CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name, r.suffix) AS full_name

FROM evaluation e
INNER JOIN resident r 
    ON e.resident_id = r.resident_id

WHERE 1=1
";

$params = [];
$types  = "";

/* SEARCH FILTER */
if (!empty($search)) {
    $sql .= " AND (
        r.first_name LIKE ?
        OR r.last_name LIKE ?
    )";

    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}

/* DATE FILTER */
if (!empty($date)) {
    $sql .= " AND e.date_evaluated = ?";
    $params[] = $date;
    $types .= "s";
}

$sql .= " ORDER BY e.date_evaluated DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_create_evaluation.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_create_evaluation.css') ?>">

<div class="container">

    <!-- BACK -->
    <a href="../dashboard.php">
        <button type="button">← Back to Dashboard</button>
    </a>

    <h2>Evaluation Records</h2>

    <!-- CREATE & DOWNLOAD -->
    <div class="export-container">
        <a href="create.php" style="flex-grow: 1;">
            <button type="button" class="btn-create" style="width: 100%;">+ Create Evaluation</button>
        </a>
        <a href="export.php?search=<?= urlencode($search) ?>&date=<?= urlencode($date) ?>" class="btn-csv" style="flex-grow: 1;">
            <i class="fas fa-file-excel"></i> Download Records (CSV)
        </a>
    </div>

    <!-- FILTER SECTION -->
    <form method="GET" class="filter-card">

        <div class="filter-grid">

            <input aria-label="Search resident name" type="text" name="search"
                   placeholder="Search resident name"
                   value="<?= htmlspecialchars($search) ?>">

            <input aria-label="Date" type="date" name="date"
                   value="<?= htmlspecialchars($date) ?>">

            <button type="submit" class="btn-filter">Filter</button>

            <a href="index.php">
                <button type="button" class="btn-reset">Reset</button>
            </a>

        </div>

    </form>

    <!-- TABLE -->
    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>Resident</th>
                    <th>Date Evaluated</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody id="evaluation-table">

            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>

                <tr>

                    <td><?= htmlspecialchars($row['full_name']) ?></td>

                    <td>
                        <?= htmlspecialchars($row['date_evaluated'] ?? 'N/A') ?>
                    </td>

                    <td style="display:flex; gap:6px; flex-wrap:wrap;">

                        <!-- VIEW -->
                        <a href="view.php?id=<?= (int)$row['evaluation_id'] ?>">
                            <button type="button">View</button>
                        </a>

                        <!-- DELETE -->
                        <form method="POST"
                              onsubmit="return confirm('Delete this evaluation permanently?');">

                            <input type="hidden" name="delete_id"
                                   value="<?= (int)$row['evaluation_id'] ?>">

                            <button type="submit">
                                Delete
                            </button>

                        </form>

                    </td>

                </tr>

                <?php endwhile; ?>
            <?php else: ?>

                <tr>
                    <td colspan="3">No evaluation records found</td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php renderLayoutEnd(); ?>

<!-- ===================== SMOOTH ROW TRANSITION (JavaScript Only) ===================== -->
<script>
// Smooth fade-in + slide-up transition for table rows
document.addEventListener('DOMContentLoaded', function() {
    const rows = document.querySelectorAll('#evaluation-table tr');

    rows.forEach((row, index) => {
        // Set initial state (hidden)
        row.style.opacity = '0';
        row.style.transform = 'translateY(30px)';

        // Trigger animation with staggered delay
        setTimeout(() => {
            row.style.transition = 'all 0.5s cubic-bezier(0.25, 0.1, 0.25, 1)';
            row.style.transitionDelay = (index * 60) + 'ms';   // Staggered effect
            row.style.opacity = '1';
            row.style.transform = 'translateY(0)';
        }, 100);
    });
});
</script>

