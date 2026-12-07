<?php
session_start();
include("../config/db.php");
include("layout.php");

$pageTitle = "View Officials";
include '../layout/header.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Resident') {
    header("Location: ../auth/login.php");
    exit();
}

$sql = "
    SELECT 
        bo.first_name, bo.middle_name, bo.last_name, bo.suffix,
        bo.position, bo.contact_no, bo.term_start, bo.term_end,
        a.barangay, a.city
    FROM barangay_official bo
    LEFT JOIN address a ON bo.address_id = a.address_id
    ORDER BY 
        CASE 
            WHEN bo.position = 'Punong Barangay' THEN 1
            WHEN bo.position = 'Barangay Kagawad' THEN 2
            WHEN bo.position = 'SK Chairperson' THEN 3
            WHEN bo.position = 'Secretary' THEN 4
            WHEN bo.position = 'Treasurer' THEN 5
            ELSE 6
        END, bo.last_name ASC
";

$result = $conn->query($sql);
renderResidentLayoutStart();
?>

<link rel="stylesheet" href="../assets/css/resident_officials.css?v=<?= filemtime(__DIR__ . '/../assets/css/resident_officials.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="export-container">
    <a href="export_officials.php" class="btn-csv">
        <i class="fas fa-file-csv"></i> Download CSV
    </a>
</div>

<div class="header-card">
    <i class="fas fa-users-viewfinder"></i>
    <div>
        <h2>Barangay Directory</h2>
        <p>Official list of leaders serving your community.</p>
    </div>
</div>


<div class="table-container">
    <?php if ($result && $result->num_rows > 0): ?>
        <table class="glass-table">
            <thead>
                <tr>
                    <th>Official Name</th>
                    <th>Position</th>
                    <th>Contact No.</th>
                    <th>Term Period</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php
                    $mi = !empty($row['middle_name']) ? strtoupper(substr($row['middle_name'], 0, 1)) . '. ' : '';
                    $fullName = htmlspecialchars($row['first_name'] . ' ' . $mi . $row['last_name'] . ($row['suffix'] ? ' ' . $row['suffix'] : ''));
                    $term = date("Y", strtotime($row['term_start'])) . ' - ' . date("Y", strtotime($row['term_end']));
                    ?>
                    <tr>
                        <td class="name-cell">
                            <strong><?= $fullName ?></strong>
                            <span><?= htmlspecialchars($row['barangay'] ?? '') ?></span>
                        </td>
                        <td><span class="pos-badge"><?= htmlspecialchars($row['position']) ?></span></td>
                        <td><i class="fas fa-phone-alt icon-small"></i> <?= htmlspecialchars($row['contact_no'] ?: 'N/A') ?></td>
                        <td><i class="fas fa-calendar-day icon-small"></i> <?= $term ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <p>No records found.</p>
        </div>
    <?php endif; ?>
</div>
</div>

<?php renderResidentLayoutEnd(); ?>
