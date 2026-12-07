<?php
$allowed_roles = ['Admin', 'Officer'];
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';

$pageTitle = "Evaluation";
include '../../layout/header.php';

$officer_id = (int) $_SESSION['user_id'];

// Filter inputs
$search     = trim($_GET['search'] ?? '');
$purok      = trim($_GET['purok'] ?? '');
$barangay   = trim($_GET['barangay'] ?? '');
$employment = trim($_GET['employment'] ?? '');
$age        = trim($_GET['age'] ?? '');

// Resident query
$sql = "
SELECT 
    r.resident_id,
    CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name, r.suffix) AS full_name,
    r.employment_status,
    a.purok,
    a.barangay,
    TIMESTAMPDIFF(YEAR, r.birth_date, CURDATE()) AS age,
    (SELECT COUNT(1) FROM evaluation e 
     WHERE e.resident_id = r.resident_id) AS is_evaluated 
FROM resident r
LEFT JOIN address a ON r.address_id = a.address_id
WHERE 1=1
";

$params = [];
$types = "";

if ($search !== '') {
    $sql .= " AND CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name, r.suffix) LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}
if ($purok !== '') {
    $sql .= " AND a.purok LIKE ?";
    $params[] = "%$purok%";
    $types .= "s";
}
if ($barangay !== '') {
    $sql .= " AND a.barangay LIKE ?";
    $params[] = "%$barangay%";
    $types .= "s";
}
if ($employment !== '') {
    $sql .= " AND r.employment_status = ?";
    $params[] = $employment;
    $types .= "s";
}
if ($age !== '' && is_numeric($age)) {
    $sql .= " AND TIMESTAMPDIFF(YEAR, r.birth_date, CURDATE()) = ?";
    $params[] = (int)$age;
    $types .= "i";
}

$sql .= " ORDER BY r.resident_id DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$residents = $stmt->get_result();

// Create evaluation (POST - PRG Pattern)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create'])) {
    $resident_id = (int) ($_POST['resident_id'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');

    if ($resident_id <= 0) {
        header("Location: create.php?error=invalid_resident");
        exit();
    }

    // Check for duplicate evaluation
    $dupCheck = $conn->prepare("SELECT 1 FROM evaluation WHERE resident_id = ? LIMIT 1");
    $dupCheck->bind_param("i", $resident_id);
    $dupCheck->execute();
    
    if ($dupCheck->get_result()->num_rows > 0) {
        header("Location: create.php?error=duplicate_evaluation");
        exit();
    }

    $insert = $conn->prepare("
        INSERT INTO evaluation (resident_id, officer_user_id, date_evaluated, notes)
        VALUES (?, ?, NOW(), ?)
    ");
    $insert->bind_param("iis", $resident_id, $officer_id, $notes);

    if ($insert->execute()) {
        header("Location: create.php?success=1");
        exit();
    } else {
        header("Location: create.php?error=failed");
        exit();
    }
}

// Reset handler
if (isset($_GET['reset'])) {
    header("Location: create.php");
    exit();
}

$success = $_GET['success'] ?? null;
$error   = $_GET['error'] ?? null;

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_create_evaluation.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_create_evaluation.css') ?>">

<div class="container">
    <div class="header-flex" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2>Create Evaluation</h2>
        <a href="../training/index.php">
            <button type="button" class="btn-reset">← Back</button>
        </a>
    </div>

    <?php if ($success): ?>
        <div class="alert success">Evaluation created successfully.</div>
    <?php elseif ($error === 'invalid_resident'): ?>
        <div class="alert error">Please select a valid resident from the list.</div>
    <?php elseif ($error === 'duplicate_evaluation'): ?>
        <div class="alert error">This resident already has an evaluation record.</div>
    <?php elseif ($error === 'failed'): ?>
        <div class="alert error">Failed to create evaluation. Please try again.</div>
    <?php endif; ?>

    <div class="filter-card">
        <form method="GET" class="filter-grid">
            <input aria-label="Search name..." type="text" name="search" placeholder="Search name..." value="<?= htmlspecialchars($search) ?>">
            <input aria-label="Purok" type="text" name="purok" placeholder="Purok" value="<?= htmlspecialchars($purok) ?>">
            <input aria-label="Age" type="number" name="age" placeholder="Age" value="<?= htmlspecialchars($age) ?>">
            <select aria-label="Employment" name="employment" class="filter-select">
                <option value="">Employment Status</option>
                <option value="Employed" <?= $employment === "Employed" ? "selected" : "" ?>>Employed</option>
                <option value="Unemployed" <?= $employment === "Unemployed" ? "selected" : "" ?>>Unemployed</option>
                <option value="Self-employed" <?= $employment === "Self-employed" ? "selected" : "" ?>>Self-employed</option>
            </select>
            <button type="submit" class="btn-filter">Filter Results</button>
            <a href="create.php?reset=1" class="reset-link">
                <button type="button" class="btn-reset">Reset</button>
            </a>
        </form>
    </div>

    <form method="POST">
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th style="width: 60px; text-align: center;">Sel.</th>
                        <th>Name</th>
                        <th>Age</th>
                        <th>Employment</th>
                        <th>Purok</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($residents->num_rows > 0): ?>
                       <?php while ($r = $residents->fetch_assoc()): ?>
    <tr onclick="<?= $r['is_evaluated'] ? '' : "this.querySelector('input[type=radio]').checked = true;" ?>"
        style="<?= $r['is_evaluated'] ?'cursor:default;' : '' ?>">
        <td style="text-align: center;">
            <?php if ($r['is_evaluated']): ?>
                <input type="radio" name="resident_id" value="<?= (int)$r['resident_id'] ?>" disabled>
            <?php else: ?>
                <input type="radio" name="resident_id" value="<?= (int)$r['resident_id'] ?>" required>
            <?php endif; ?>
        </td>
        <td><strong><?= htmlspecialchars($r['full_name']) ?></strong></td>
        <td><?= (int)$r['age'] ?></td>
        <td><?= htmlspecialchars($r['employment_status']) ?></td>
        <td><?= htmlspecialchars($r['purok'] ?? 'N/A') ?></td>
        <td>  
            <?php if ($r['is_evaluated']): ?>
                <span style="
                    background:#16a34a;
                    color:#fff;
                    font-size:0.75rem;
                    padding:3px 10px;
                    border-radius:999px;
                    font-weight:600;
                ">Evaluated</span>
            <?php else: ?>
                <span style="
                    background:#e5e7eb;
                    color:#6b7280;
                    font-size:0.75rem;
                    padding:3px 10px;
                    border-radius:999px;
                    font-weight:600;
                ">Not Evaluated</span>
            <?php endif; ?>
        </td>
    </tr>
<?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 40px; color: #94a3b8;">
                                No residents found matching your criteria.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div style="margin-top: 30px;">
            <textarea aria-label="Enter evaluation notes, skill observations, or remarks here..." name="notes" class="evaluation-notes" placeholder="Enter evaluation notes, skill observations, or remarks here..." required></textarea>
            <div style="text-align: right; margin-top: 20px;">
                <button type="submit" name="create" class="btn-create">Submit Evaluation</button>
            </div>
        </div>
    </form>
</div>

<?php renderLayoutEnd(); ?>

