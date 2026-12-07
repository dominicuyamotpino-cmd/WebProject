<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';
$pageTitle = "Officials";
    include '../../layout/header.php';

// SEARCH INPUT
$search = trim($_GET['search'] ?? '');

// BASE QUERY
$sql = "
    SELECT 
        bo.official_id,
        bo.first_name,
        bo.middle_name,
        bo.last_name,
        bo.suffix,
        bo.position,
        bo.contact_no,
        bo.term_start,
        bo.term_end,
        a.barangay,
        a.city,
        a.province
    FROM barangay_official bo
    LEFT JOIN address a ON bo.address_id = a.address_id
    WHERE 1=1
";

$params = [];
$types = "";

/* SEARCH FILTER */
if ($search !== '') {
    $sql .= " AND (
        bo.first_name LIKE ? OR
        bo.middle_name LIKE ? OR
        bo.last_name LIKE ? OR
        bo.position LIKE ? OR
        a.barangay LIKE ? OR
        a.city LIKE ?
    )";

    $like = "%$search%";

    for ($i = 0; $i < 6; $i++) {
        $params[] = $like;
        $types .= "s";
    }
}

$sql .= " ORDER BY bo.official_id DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_barangay_officials.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_barangay_officials.css') ?>">

<div class="container">

<h2>Barangay Officials</h2>

<div class="top-actions" style="display: flex; gap: 10px; align-items: center;">
    <a href="../dashboard.php"><button type="button">← Back</button></a>
    <a href="create.php"><button type="button" class="primary">+ Add Official</button></a>
    <a href="export.php?<?= http_build_query($_GET) ?>" class="btn-csv">
        <i class="fas fa-file-csv"></i> Download CSV
    </a>
</div>

<!-- SEARCH FORM -->
<form method="GET" class="search-box">
    <input aria-label="Search name, position, barangay, city..." 
        type="text" 
        name="search" 
        placeholder="Search name, position, barangay, city..."
        value="<?= htmlspecialchars($search) ?>"
    >
    <button type="submit">Search</button>
    <a href="index.php"><button type="button">Reset</button></a>
</form>

<br>

<!-- TABLE -->
<table>
    <tr>
        <th>Name</th>
        <th>Position</th>
        <th>Contact</th>
        <th>Address</th>
        <th>Term Start</th>
        <th>Term End</th>
        <th>Action</th>
    </tr>

    <tbody id="officials-table">
    <?php if ($result && $result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): ?>

            <?php
                $full_name = trim(
                    $row['first_name'] . ' ' .
                    $row['middle_name'] . ' ' .
                    $row['last_name'] . ' ' .
                    $row['suffix']
                );
            ?>

            <tr>
                <td><?= htmlspecialchars($full_name) ?></td>
                <td><?= htmlspecialchars($row['position']) ?></td>
                <td><?= htmlspecialchars($row['contact_no']) ?></td>
                <td>
                    <?= htmlspecialchars($row['barangay'] . ', ' . $row['city']) ?>
                </td>
                <td><?= htmlspecialchars($row['term_start']) ?></td>
                <td><?= htmlspecialchars($row['term_end']) ?></td>
                <td class="actions">

                    <a href="edit.php?id=<?= (int)$row['official_id'] ?>">
                        <button type="button" class="edit">Edit</button>
                    </a>

                    <a href="delete.php?id=<?= (int)$row['official_id'] ?>&csrf_token=<?= $_SESSION['csrf_token'] ?>"
                       onclick="return confirm('Delete this official?')">
                        <button type="button" class="delete">Delete</button>
                    </a>

                </td>
            </tr>

        <?php endwhile; ?>
    <?php else: ?>
        <tr>
            <td colspan="7">No officials found</td>
        </tr>
    <?php endif; ?>
    </tbody>

</table>

</div>

<?php renderLayoutEnd(); ?>

<!-- ===================== AMAZING ROW ANIMATION (JavaScript Only) ===================== -->
<script>
// Beautiful staggered entrance animation for table rows
document.addEventListener('DOMContentLoaded', function() {
    const rows = document.querySelectorAll('#officials-table tr');

    rows.forEach((row, index) => {
        // Initial state - hidden and slightly scaled down
        row.style.opacity = '0';
        row.style.transform = 'translateY(40px) scale(0.95)';

        // Trigger animation with increasing delay for staggered effect
        setTimeout(() => {
            row.style.transition = 'all 0.6s cubic-bezier(0.34, 1.56, 0.64, 1)'; // bouncy feel
            row.style.transitionDelay = (index * 70) + 'ms';
            row.style.opacity = '1';
            row.style.transform = 'translateY(0) scale(1)';
        }, 150);
    });

    // Optional: Add subtle hover lift effect
    rows.forEach(row => {
        row.addEventListener('mouseenter', () => {
            row.style.transition = 'transform 0.3s ease';
            row.style.transform = 'translateY(-4px) scale(1.02)';
        });

        row.addEventListener('mouseleave', () => {
            row.style.transform = 'translateY(0) scale(1)';
        });
    });
});
</script>

