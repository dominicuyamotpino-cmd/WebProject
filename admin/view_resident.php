<?php
$allowed_roles = ['Admin'];
include '../auth/check_session.php';
include '../config/db.php';
include '../layout/main.php';

$pageTitle = "View Residents";
include '../layout/header.php';

// Validate input
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid request.");
}

$id = (int) $_GET['id'];

// Fetch data
$stmt = $conn->prepare("
    SELECT r.*, a.*
    FROM resident r
    INNER JOIN address a ON r.address_id = a.address_id
    WHERE r.user_id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    die("Resident not found.");
}

// Mark as viewed
$updateStmt = $conn->prepare("UPDATE resident SET is_viewed_by_admin = 1 WHERE user_id = ?");
$updateStmt->bind_param("i", $id);
$updateStmt->execute();

// Fetch Evaluation History
$evalStmt = $conn->prepare("
    SELECT evaluation_id, date_evaluated, notes
    FROM evaluation
    WHERE resident_id = ?
    ORDER BY date_evaluated DESC
");
$evalStmt->bind_param("i", $data['resident_id']);
$evalStmt->execute();
$evaluations = $evalStmt->get_result();

// Safe output function
function show($val) {
    return (!empty($val)) ? htmlspecialchars($val) : 'N/A';
}

// Build full name (normalized)
$full_name = trim(implode(' ', array_filter([
    $data['first_name'],
    $data['middle_name'],
    $data['last_name'],
    $data['suffix']
])));

renderLayoutStart();
?>

<link rel="stylesheet" href="../assets/css/admin_view_resident.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin_view_resident.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container">

    <!-- BACK BUTTON -->
    <div class="top-bar">
        <a href="residents.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back
        </a>
    </div>

    <!-- HEADER -->
    <div class="card header-card">
        <div class="header-flex">
            <div>
                <h2><?= show($full_name) ?></h2>
                <p class="subtitle">Resident Information Overview</p>
            </div>
            <div class="header-icon">
                <i class="fas fa-user"></i>
            </div>
        </div>
    </div>

    <!-- DETAILS -->
    <div class="card">
        <div class="details-grid">

            <div class="detail-box">
                <h4><i class="fas fa-venus-mars"></i> Sex</h4>
                <p><?= show($data['sex']) ?></p>
            </div>

            <div class="detail-box">
                <h4><i class="fas fa-birthday-cake"></i> Birth Date</h4>
                <p><?= show($data['birth_date']) ?></p>
            </div>

            <div class="detail-box">
                <h4><i class="fas fa-phone"></i> Contact</h4>
                <p><?= show($data['contact_no']) ?></p>
            </div>

            <div class="detail-box">
                <h4><i class="fas fa-briefcase"></i> Employment</h4>
                <p><?= show($data['employment_status']) ?></p>
            </div>

        </div>
    </div>

    <!-- ADDRESS -->
    <div class="card">
        <h3 class="section-title"><i class="fas fa-map-marker-alt"></i> Address</h3>

        <div class="details-grid">

            <div class="detail-box">
                <h4>House No</h4>
                <p><?= show($data['house_no']) ?></p>
            </div>

            <div class="detail-box">
                <h4>Street</h4>
                <p><?= show($data['street']) ?></p>
            </div>

            <div class="detail-box">
                <h4>Purok</h4>
                <p><?= show($data['purok']) ?></p>
            </div>

            <div class="detail-box">
                <h4>Barangay</h4>
                <p><?= show($data['barangay']) ?></p>
            </div>

            <div class="detail-box">
                <h4>City</h4>
                <p><?= show($data['city']) ?></p>
            </div>

            <div class="detail-box">
                <h4>Province</h4>
                <p><?= show($data['province']) ?></p>
            </div>

            <div class="detail-box">
                <h4>Country</h4>
                <p><?= show($data['country']) ?></p>
            </div>

        </div>
    </div>

    <!-- EVALUATION HISTORY -->
    <div class="card" style="margin-top: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h3 class="section-title" style="margin-bottom: 0;"><i class="fas fa-clipboard-check"></i> Evaluation History</h3>
            <a href="evaluation/export.php?resident_id=<?= (int)$data['resident_id'] ?>" class="btn-csv">
                <i class="fas fa-download"></i> Export History (CSV)
            </a>
        </div>

        <div class="table-responsive">
            <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                <thead>
                    <tr style="text-align: left; border-bottom: 2px solid #eee;">
                        <th style="padding: 12px;">Date</th>
                        <th style="padding: 12px;">Summary/Notes</th>
                        <th style="padding: 12px; text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($evaluations->num_rows > 0): ?>
                        <?php while ($ev = $evaluations->fetch_assoc()): ?>
                            <tr style="border-bottom: 1px solid #f9f9f9;">
                                <td style="padding: 12px;"><?= show($ev['date_evaluated']) ?></td>
                                <td style="padding: 12px; font-size: 0.9em; color: #666;"><?= show(mb_strimwidth($ev['notes'] ?? '', 0, 80, "...")) ?></td>
                                <td style="padding: 12px; text-align: right;">
                                    <a href="evaluation/view.php?id=<?= $ev['evaluation_id'] ?>" style="color: #007bff; text-decoration: none; font-weight: 500; border: 1px solid #007bff; padding: 4px 10px; border-radius: 4px; font-size: 0.85em;">
                                        View Details
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="padding: 20px; text-align: center; color: #999;">No evaluation records found for this resident.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php renderLayoutEnd(); ?>

