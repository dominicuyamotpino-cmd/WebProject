<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';

$pageTitle = "Assignments";
include '../../layout/header.php';

// FILTER INPUTS
$search  = $_GET['search'] ?? '';
$status  = $_GET['status'] ?? '';
$program = $_GET['program'] ?? '';

// DELETE ACTION — must run BEFORE renderLayoutStart() so header() redirect works
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {

    $delete_id = (int) $_POST['delete_id'];

    $stmt = $conn->prepare("DELETE FROM training_assignment WHERE assignment_id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// BASE QUERY
$sql = "
SELECT 
    ta.assignment_id,
    ta.status,
    ta.date_assigned,

    CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name, r.suffix) AS full_name,
    r.birth_date,
    r.sex,

    a.purok,
    tp.program_id,
    tp.title AS program_title,
    tp.location

FROM training_assignment ta
INNER JOIN resident r ON ta.resident_id = r.resident_id
LEFT JOIN address a ON r.address_id = a.address_id
INNER JOIN training_program tp ON ta.program_id = tp.program_id
WHERE 1=1
";

$params = [];
$types  = "";

// SEARCH
if (!empty($search)) {
    $sql .= " AND (
        r.first_name LIKE ? 
        OR r.last_name LIKE ? 
        OR tp.title LIKE ?
    )";

    $like = "%$search%";
    $params = [$like, $like, $like];
    $types .= "sss";
}

// STATUS FILTER
if (!empty($status)) {
    $sql .= " AND ta.status = ?";
    $params[] = $status;
    $types .= "s";
}

// PROGRAM FILTER
if (!empty($program)) {
    $sql .= " AND tp.program_id = ?";
    $params[] = $program;
    $types .= "i";
}

$sql .= " ORDER BY ta.date_assigned DESC";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

/* PROGRAM LIST */
$programs = $conn->query("SELECT program_id, title FROM training_program ORDER BY title ASC");

// STATUS BADGE HELPER
function statusBadgeClass(string $status): string
{
    return match ($status) {
        'Assigned'  => 'badge badge-assigned',
        'Enrolled'  => 'badge badge-enrolled',
        'Completed' => 'badge badge-completed',
        'Missed'    => 'badge badge-missed',
        default     => 'badge',
    };
}

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../../assets/css/style.css') ?>">
<link rel="stylesheet" href="../../assets/css/admin_training_assignments.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_training_assignments.css') ?>">

<div class="container">

        <!-- ── HEADER ── -->
        <div class="page-header">
            <div>
                <h2>Training Assignments</h2>
                <p class="page-subtitle">Manage and track resident training enrollment records</p>
            </div>
            <div class="export-container" style="width: auto; margin-bottom: 0;">
                <a href="export.php?<?= http_build_query($_GET) ?>" class="btn-csv">
                    <i class="fas fa-file-csv"></i> Download CSV
                </a>
                <a href="../training/index.php">
                    <button type="button" class="btn-back">← Back</button>
                </a>
            </div>
        </div>

        <!-- ── FILTER PANEL ── -->
        <form method="GET" class="filter-box">

            <input aria-label="Search resident or program…"
                type="text"
                name="search"
                placeholder="Search resident or program…"
                value="<?= htmlspecialchars($search) ?>">

            <select aria-label="Status" name="status">
                <option value="">All Status</option>
                <?php foreach (['Assigned', 'Enrolled', 'Completed', 'Missed'] as $s): ?>
                    <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>>
                        <?= $s ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select aria-label="Program" name="program">
                <option value="">All Programs</option>
                <?php while ($pr = $programs->fetch_assoc()): ?>
                    <option value="<?= $pr['program_id'] ?>"
                        <?= $program == $pr['program_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($pr['title']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <div class="filter-actions">
                <button type="submit" class="btn-filter">Filter</button>
                <a href="index.php"><button type="button" class="btn-reset">Reset</button></a>
            </div>

        </form>

        <!-- ── RESULTS COUNT ── -->
        <?php if (!empty($search) || !empty($status) || !empty($program)): ?>
            <p class="results-count">
                <?= $result->num_rows ?> result<?= $result->num_rows !== 1 ? 's' : '' ?> found
            </p>
        <?php endif; ?>

        <!-- ── TABLE ── -->
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Resident</th>
                        <th>Age</th>
                        <th>Sex</th>
                        <th>Purok</th>
                        <th>Program</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Date Assigned</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <?php
                            $age = date_diff(
                                date_create($row['birth_date']),
                                date_create('today')
                            )->y;
                            ?>
                            <tr>
                                <td class="td-name"><?= htmlspecialchars($row['full_name']) ?></td>
                                <td><?= $age ?></td>
                                <td><?= htmlspecialchars($row['sex']) ?></td>
                                <td><?= htmlspecialchars($row['purok'] ?? 'N/A') ?></td>
                                <td class="td-program"><?= htmlspecialchars($row['program_title']) ?></td>
                                <td><?= htmlspecialchars($row['location'] ?? 'N/A') ?></td>
                                <td>
                                    <span class="<?= statusBadgeClass($row['status']) ?>">
                                        <?= htmlspecialchars($row['status']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($row['date_assigned']) ?></td>
                                <td>
                                    <div class="action-group">
                                        <a href="view.php?id=<?= $row['assignment_id'] ?>">
                                            <button type="button" class="btn-view">View</button>
                                        </a>
                                        <a href="update_status.php?id=<?= $row['assignment_id'] ?>">
                                            <button type="button" class="btn-update">Update</button>
                                        </a>
                                        <form method="POST" class="delete-form"
                                            onsubmit="return confirm('Delete this assignment?');">
                                            <input type="hidden" name="delete_id"
                                                value="<?= $row['assignment_id'] ?>">
                                            <button type="submit" class="btn-delete">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="empty-state">
                                <div class="empty-icon">📋</div>
                                <p>No training assignments found.</p>
                                <?php if (!empty($search) || !empty($status) || !empty($program)): ?>
                                    <a href="index.php" class="empty-reset">Clear filters</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>

            </table>
        </div><!-- /.table-wrapper -->

    </div><!-- /.container -->

<?php renderLayoutEnd(); ?>

