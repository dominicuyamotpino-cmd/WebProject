<?php
session_start();
include("../config/db.php");
include("layout.php");

$pageTitle = "Trainings";
include '../layout/header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// GET RESIDENT ID
$stmt = $conn->prepare("SELECT resident_id FROM resident WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();

$resident_id = $res['resident_id'] ?? 0;

// FILTER INPUTS
$search   = $_GET['search'] ?? '';
$provider = $_GET['provider'] ?? '';
$status   = $_GET['status'] ?? '';

// DROPDOWN DATA using prepared statement
$provStmt = $conn->prepare("SELECT DISTINCT provider FROM training_program");
$provStmt->execute();
$providers = $provStmt->get_result();

// MAIN QUERY (WITH VIEW SUPPORT)
$sql = "
    SELECT 
        ta.assignment_id,
        tp.title,
        tp.schedule,
        tp.location,
        tp.provider,
        ta.status,
        ta.is_viewed
    FROM training_assignment ta
    JOIN training_program tp ON ta.program_id = tp.program_id
    WHERE ta.resident_id = ?
";

$params = [$resident_id];
$types = "i";

/* SEARCH */
if (!empty($search)) {
    $sql .= " AND (tp.title LIKE ? OR tp.provider LIKE ? OR tp.location LIKE ?)";
    $searchTerm = "%$search%";
    array_push($params, $searchTerm, $searchTerm, $searchTerm);
    $types .= "sss";
}

/* PROVIDER */
if (!empty($provider)) {
    $sql .= " AND tp.provider = ?";
    $params[] = $provider;
    $types .= "s";
}

/* STATUS */
if (!empty($status)) {
    $sql .= " AND ta.status = ?";
    $params[] = $status;
    $types .= "s";
}

$sql .= " ORDER BY tp.schedule DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

renderResidentLayoutStart();
?>

<link rel="stylesheet" href="../assets/css/resident_mytraining.css?v=<?= filemtime(__DIR__ . '/../assets/css/resident_mytraining.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<script>
    document.body.classList.add('dashboard-body');
</script>

<div class="container">

    <!-- HEADER -->
    <div class="card header-card">
        <div class="header-flex">
            <div>
                <h2 class="welcome">My Training Tracker</h2>
                <p>View your assigned programs and track your completion status.</p>
            </div>
            <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 10px;">
                <div class="header-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <a href="export_my_training.php?<?= http_build_query($_GET) ?>" class="btn-csv">
                    <i class="fas fa-file-csv"></i> Download CSV
                </a>
            </div>
        </div>
    </div>

    <!-- FILTER -->
    <div class="card">
        <form method="GET" class="filter-form">

            <input aria-label="Search training..." type="text" name="search"
                placeholder="Search training..."
                value="<?= htmlspecialchars($search) ?>">

            <select aria-label="Provider" name="provider">
                <option value="">All Providers</option>
                <?php while ($p = $providers->fetch_assoc()): ?>
                    <option value="<?= htmlspecialchars($p['provider']) ?>"
                        <?= ($provider === $p['provider']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['provider']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <select aria-label="Status" name="status">
                <option value="">All Status</option>
                <option value="assigned" <?= ($status === 'assigned') ? 'selected' : '' ?>>Assigned</option>
                <option value="enrolled" <?= ($status === 'enrolled') ? 'selected' : '' ?>>Enrolled</option>
                <option value="completed" <?= ($status === 'completed') ? 'selected' : '' ?>>Completed</option>
                <option value="missed" <?= ($status === 'missed') ? 'selected' : '' ?>>Missed</option>
            </select>

            <button type="submit" class="filter-btn">
                <i class="fas fa-search"></i> Filter
            </button>

            <a href="my_training.php" class="reset-btn">Reset</a>

        </form>

    </div>

    <!-- TABLE -->
    <div class="card">
        <div class="table-responsive">
            <table class="my-training-table">

                <thead>
                    <tr>
                        <th>Training Program</th>
                        <th>Details</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()):
                            $st = strtolower($row['status']);
                        ?>
                            <tr>

                                <!-- PROGRAM -->
                                <td>
                                    <div class="program-box">
                                        <span class="program-name">
                                            <?= htmlspecialchars($row['title']) ?>
                                            <?php if ($row['is_viewed'] == 0): ?>
                                                <span class="badge status-new" style="background:#8b5cf6; color: white; font-size:9px; padding:1px 5px; margin-left:5px; border-radius:4px; vertical-align: middle;">NEW</span>
                                            <?php endif; ?>
                                        </span>
                                        <span class="provider-tag">
                                            by <?= htmlspecialchars($row['provider']) ?>
                                        </span>
                                    </div>
                                </td>

                                <!-- DETAILS -->
                                <td>
                                    <div class="details-box">
                                        <span>
                                            <i class="far fa-calendar-alt"></i>
                                            <?= !empty($row['schedule']) ? date("M d, Y h:i A", strtotime($row['schedule'])) : 'N/A' ?>
                                        </span>
                                        <span>
                                            <i class="fas fa-map-marker-alt"></i>
                                            <?= htmlspecialchars($row['location']) ?>
                                        </span>
                                    </div>
                                </td>

                                <!-- STATUS -->
                                <td>
                                    <span class="badge status-<?= $st ?>">
                                        <?= ucfirst($st) ?>
                                    </span>
                                </td>

                                <!-- VIEW ACTION -->
                                <td>
                                    <a href="view_my_training.php?id=<?= $row['assignment_id'] ?>"
                                        class="view-btn">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>

                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="empty-state">
                                <i class="fas fa-tasks"></i>
                                <p>No training records found.</p>
                                <a href="view_training.php" class="browse-link">
                                    Browse Programs
                                </a>
                            </td>
                        </tr>
                    <?php endif; ?>

                </tbody>

            </table>
        </div>
    </div>

</div>

<?php renderResidentLayoutEnd(); ?>

