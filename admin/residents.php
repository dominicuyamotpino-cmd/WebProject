<?php
$allowed_roles = ['Admin'];
include '../auth/check_session.php';
include '../config/db.php';
include '../layout/main.php';

$pageTitle = "Residents";
include '../layout/header.php';

function clean(string $data): string {
    return htmlspecialchars(trim($data));
}

// INPUTS
$search     = clean($_GET['search'] ?? '');
$barangay   = clean($_GET['barangay'] ?? '');
$purok      = clean($_GET['purok'] ?? '');
$city       = clean($_GET['city'] ?? '');
$employment = clean($_GET['employment'] ?? '');
$age        = clean($_GET['age'] ?? '');

$filterSql = "";
$params = [];
$types = "";

// FILTERS
if ($search) {
    $filterSql .= " AND (
        CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name, r.suffix) LIKE ?
        OR r.contact_no LIKE ?
    )";
    $s = "%$search%";
    $params[] = $s;
    $params[] = $s;
    $types .= "ss";
}

if ($barangay) {
    $filterSql .= " AND a.barangay LIKE ?";
    $params[] = "%$barangay%";
    $types .= "s";
}

if ($purok) {
    $filterSql .= " AND a.purok LIKE ?";
    $params[] = "%$purok%";
    $types .= "s";
}

if ($city) {
    $filterSql .= " AND a.city LIKE ?";
    $params[] = "%$city%";
    $types .= "s";
}

if ($employment) {
    $filterSql .= " AND r.employment_status LIKE ?";
    $params[] = "%$employment%";
    $types .= "s";
}

if ($age) {
    $filterSql .= " AND TIMESTAMPDIFF(YEAR, r.birth_date, CURDATE()) = ?";
    $params[] = (int)$age;
    $types .= "i";
}

// PAGINATION
$limit = 10;
$page = max(1, intval($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// COUNT QUERY
$countSql = "SELECT COUNT(*) as total 
             FROM resident r
             JOIN address a ON r.address_id = a.address_id
             WHERE 1=1 $filterSql";

$stmt = $conn->prepare($countSql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$total = $stmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($total / $limit);

// MAIN QUERY
$sql = "SELECT 
        r.user_id,
        CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name, r.suffix) AS full_name,
        r.sex,
        TIMESTAMPDIFF(YEAR, r.birth_date, CURDATE()) AS age,
        r.contact_no,
        r.employment_status,
        r.is_viewed_by_admin,
        a.house_no,
        a.street,
        a.purok,
        a.barangay,
        a.city
        FROM resident r
        JOIN address a ON r.address_id = a.address_id
        WHERE 1=1 $filterSql
        LIMIT ? OFFSET ?";

/* Add pagination params */
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// REBUILD QUERY STRING FOR PAGINATION
$queryParams = $_GET;
unset($queryParams['page']);
$queryString = http_build_query($queryParams);
$queryPrefix = $queryString ? '&' . $queryString : '';

renderLayoutStart();
?>

<link rel="stylesheet" href="../assets/css/residents.css?v=<?= filemtime(__DIR__ . '/../assets/css/residents.css') ?>">

<h2 class="page-title">Resident Management</h2>

<!-- TOP BAR -->
<div class="top-bar">
    <div class="top-left" style="display: flex; gap: 10px; align-items: center;">
        <a href="residents.php" class="reset-btn">Reset Filters</a>
        <a href="export_residents.php?<?= http_build_query($_GET) ?>" class="btn-csv">
            <i class="fas fa-file-csv"></i> Download CSV
        </a>
    </div>

    <div class="top-right">
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a class="page-btn" href="?page=<?= $page-1 ?><?= $queryPrefix ?>">«</a>
            <?php else: ?>
                <span class="page-btn disabled">«</span>
            <?php endif; ?>

            <?php for ($i=1; $i<=$totalPages; $i++): ?>
                <a class="page-btn <?= $i==$page?'active':'' ?>" href="?page=<?= $i ?><?= $queryPrefix ?>">
                   <?= $i ?>
                </a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a class="page-btn" href="?page=<?= $page+1 ?><?= $queryPrefix ?>">»</a>
            <?php else: ?>
                <span class="page-btn disabled">»</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- FILTER FORM -->
<form method="GET">
    <input type="text" name="search" aria-label="Search residents" placeholder="Search..." value="<?= $search ?>">
    <input type="text" name="barangay" aria-label="Filter by barangay" placeholder="Barangay" value="<?= $barangay ?>">
    <input type="text" name="purok" aria-label="Filter by purok" placeholder="Purok" value="<?= $purok ?>">
    <input type="text" name="city" aria-label="Filter by city" placeholder="City" value="<?= $city ?>">
    <input type="text" name="employment" aria-label="Filter by employment status" placeholder="Employment" value="<?= $employment ?>">
    <input type="number" name="age" aria-label="Filter by age" placeholder="Age" value="<?= $age ?>">
    <button type="submit">Apply</button>
</form>

<!-- TABLE -->
<div class="card">
<table>
<thead>
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Sex</th>
    <th>Age</th>
    <th>Contact</th>
    <th>Employment</th>
    <th>House No</th>
    <th>Street</th>
    <th>Purok</th>
    <th>Barangay</th>
    <th>City</th>
    <th>Actions</th>
</tr>
</thead>

<tbody id="resident-table">
<?php if ($result->num_rows > 0): ?>
    <?php while($row = $result->fetch_assoc()): ?>
    <tr>
        <td><?= (int) $row['user_id'] ?></td>
        <td>
            <?= htmlspecialchars($row['full_name']) ?>
            <?php if($row['is_viewed_by_admin'] == 0): ?>
                <span class="badge" style="background:#8b5cf6; color:white; font-size:9px; padding:1px 5px; border-radius:4px; margin-left:5px;">NEW</span>
            <?php endif; ?>
        </td>
        <td><?= htmlspecialchars($row['sex']) ?></td>
        <td><?= (int) $row['age'] ?></td>
        <td><?= htmlspecialchars($row['contact_no']) ?></td>
        <td><?= htmlspecialchars($row['employment_status']) ?></td>
        <td><?= htmlspecialchars($row['house_no']) ?></td>
        <td><?= htmlspecialchars($row['street']) ?></td>
        <td><?= htmlspecialchars($row['purok']) ?></td>
        <td><?= htmlspecialchars($row['barangay']) ?></td>
        <td><?= htmlspecialchars($row['city']) ?></td>
        <td>
            <a href="view_resident.php?id=<?= $row['user_id'] ?>" class="action-btn view-btn">View</a>
            <a href="edit_resident.php?id=<?= $row['user_id'] ?>" class="action-btn edit-btn">Edit</a>
            <a href="delete_resident.php?id=<?= $row['user_id'] ?>&csrf_token=<?= $_SESSION['csrf_token'] ?>" class="action-btn delete-btn"
               onclick="return confirm('Delete this resident?')">Delete</a>
        </td>
    </tr>
    <?php endwhile; ?>
<?php else: ?>
    <tr><td colspan="12" class="empty-state">No residents found.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>

<?php renderLayoutEnd(); ?>

<!-- ===================== TABLE ROW FADE-IN TRANSITION ===================== -->
<script>
// Smooth fade-in transition for table rows
document.addEventListener('DOMContentLoaded', function() {
    const rows = document.querySelectorAll('#resident-table tr');

    rows.forEach((row, index) => {
        // Start with hidden state
        row.style.opacity = '0';
        row.style.transform = 'translateY(15px)';

        // Trigger animation with staggered delay
        setTimeout(() => {
            row.style.transition = 'all 0.4s cubic-bezier(0.25, 0.1, 0.25, 1)';
            row.style.transitionDelay = (index * 40) + 'ms';   // Staggered effect
            row.style.opacity = '1';
            row.style.transform = 'translateY(0)';
        }, 80);
    });
});
</script>

