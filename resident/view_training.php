<?php
session_start();
include("../config/db.php");
include("layout.php");

$pageTitle = "View Training";
include '../layout/header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

// Database and session are handled by layout
renderResidentLayoutStart();

// FILTER LOGIC & DATA FETCHING
$search   = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$provider = $_GET['provider'] ?? '';
$location = $_GET['location'] ?? '';

$catStmt = $conn->prepare("SELECT category_id, category_name FROM skill_category");
$catStmt->execute();
$categories = $catStmt->get_result();

$provStmt = $conn->prepare("SELECT DISTINCT provider FROM training_program");
$provStmt->execute();
$providers = $provStmt->get_result();

$locStmt = $conn->prepare("SELECT DISTINCT location FROM training_program");
$locStmt->execute();
$locations = $locStmt->get_result();

$sql = "SELECT tp.*, sc.category_name FROM training_program tp 
        LEFT JOIN skill_category sc ON tp.category_id = sc.category_id WHERE 1=1";

$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (tp.title LIKE ? OR tp.provider LIKE ? OR tp.location LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "sss";
}
if (!empty($category)) {
    $sql .= " AND tp.category_id = ?";
    $params[] = $category;
    $types .= "i";
}
if (!empty($provider)) {
    $sql .= " AND tp.provider = ?";
    $params[] = $provider;
    $types .= "s";
}
if (!empty($location)) {
    $sql .= " AND tp.location = ?";
    $params[] = $location;
    $types .= "s";
}

$sql .= " ORDER BY tp.schedule DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// MARK AS VIEWED (FETCH OLD TIMESTAMP FIRST FOR BADGES)
$tsStmt = $conn->prepare("SELECT last_viewed_programs FROM resident WHERE user_id = ?");
$tsStmt->bind_param("i", $_SESSION['user_id']);
$tsStmt->execute();
$oldTimestamp = $tsStmt->get_result()->fetch_assoc()['last_viewed_programs'] ?? '1970-01-01 00:00:00';

$stmtRes = $conn->prepare("UPDATE resident SET last_viewed_programs = NOW() WHERE user_id = ?");
$stmtRes->bind_param("i", $_SESSION['user_id']);
$stmtRes->execute();
?>

<link rel="stylesheet" href="../assets/css/resident_viewtraining.css?v=<?= filemtime(__DIR__ . '/../assets/css/resident_viewtraining.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container">
    <div class="export-container">
        <button onclick="window.history.back()" class="back-btn">← Back</button>
        <a href="export_training.php?<?= http_build_query($_GET) ?>" class="btn-csv">
            <i class="fas fa-file-csv"></i> Download CSV
        </a>
    </div>

    <div class="card header-card">
        <div class="welcome">Available Training Programs</div>
    </div>

    <div class="card">
        <form method="GET" class="filter-form">
            <input aria-label="Search programs..." type="text" name="search" placeholder="Search programs..." value="<?= htmlspecialchars($search) ?>">

            <div class="select-wrapper">
                <select aria-label="Category" name="category">
                    <option value="">All Categories</option>
                    <?php while ($c = $categories->fetch_assoc()): ?>
                        <option value="<?= $c['category_id'] ?>" <?= ($category == $c['category_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['category_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="select-wrapper">
                <select aria-label="Provider" name="provider">
                    <option value="">All Providers</option>
                    <?php while ($p = $providers->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($p['provider']) ?>" <?= ($provider == $p['provider']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['provider']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="select-wrapper">
                <select aria-label="Location" name="location">
                    <option value="">All Locations</option>
                    <?php while ($l = $locations->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($l['location']) ?>" <?= ($location == $l['location']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($l['location']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <button type="submit" class="filter-btn"><i class="fas fa-search"></i> Filter</button>
            <a href="view_training.php" class="reset-btn">Reset</a>
        </form>

    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="training-table">
                <thead>
                    <tr>
                        <th>Program Details</th>
                        <th>Category</th>
                        <th>Schedule & Location</th>
                        <th style="text-align: center;">Availability</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): 
                            $isNew = (strtotime($row['created_at']) > strtotime($oldTimestamp));
                        ?>
                            <tr>
                                <td>
                                    <div class="program-info">
                                        <span class="program-title">
                                            <?= htmlspecialchars($row['title']) ?>
                                            <?php if ($isNew): ?>
                                                <span class="badge status-new" style="background:#8b5cf6; color: white; font-size:9px; padding:2px 6px; margin-left:6px; border-radius:12px; vertical-align: middle; font-weight:800; box-shadow: 0 2px 8px rgba(139, 92, 246, 0.3);">NEW</span>
                                            <?php endif; ?>
                                        </span>
                                        <small class="provider-text">Provided by: <?= htmlspecialchars($row['provider']) ?></small>
                                    </div>
                                </td>
                                <td>
                                    <span class="category-tag"><i class="fas fa-tag"></i> <?= htmlspecialchars($row['category_name'] ?? 'General') ?></span>
                                </td>
                                <td>
                                    <div class="meta-info">
                                        <span><i class="far fa-calendar-alt"></i> <?= !empty($row['schedule']) ? date("M d, Y h:i A", strtotime($row['schedule'])) : 'N/A' ?></span>
                                        <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['location']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="slot-count">
                                        <strong><?= htmlspecialchars($row['slots']) ?></strong>
                                        <small>Slots Left</small>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align:center; padding:40px; color:#94a3b8;">No programs found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php renderResidentLayoutEnd(); ?>

