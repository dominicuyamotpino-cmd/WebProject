<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");

// PROGRAM ID VALIDATION
$program_id = isset($_GET['program_id']) ? (int) $_GET['program_id'] : 0;

if ($program_id <= 0) {
    http_response_code(400);
    exit("Invalid program ID");
}

// FETCH PROGRAM
$stmt = $conn->prepare("
    SELECT program_id, title, slots 
    FROM training_program 
    WHERE program_id = ?
");
$stmt->bind_param("i", $program_id);
$stmt->execute();
$program = $stmt->get_result()->fetch_assoc();

if (!$program) {
    http_response_code(404);
    exit("Program not found");
}

// ASSIGN TRAINING (TRANSACTION SAFE WITH DUPLICATE CHECK)
// This runs BEFORE the page markup is printed. Calling header() after the
// layout has started sending HTML fails with "headers already sent", the
// redirect never happens and the browser receives only the opening <head>,
// which is the blank page seen after assigning residents.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign'])) {

    $resident_ids = $_POST['resident_ids'] ?? [];

    if (empty($resident_ids)) {
        $_SESSION['error'] = "No residents selected";
    } else {

        try {
            $conn->begin_transaction();

            $slotStmt = $conn->prepare("
                SELECT slots, title 
                FROM training_program 
                WHERE program_id = ? 
                FOR UPDATE
            ");
            $slotStmt->bind_param("i", $program_id);
            $slotStmt->execute();
            $slotData = $slotStmt->get_result()->fetch_assoc();

            if (!$slotData) {
                throw new Exception("Program not found.");
            }

            $availableSlots = (int)$slotData['slots'];
            $title = $slotData['title'];
            $duplicateCount = 0;
            $successCount = 0;

            foreach ($resident_ids as $resident_id) {

                if ($availableSlots <= 0) {
                    break;
                }

                $resident_id = (int)$resident_id;

                // CHECK FOR DUPLICATE ASSIGNMENT
                $check = $conn->prepare("
                    SELECT 1 
                    FROM training_assignment 
                    WHERE resident_id = ? AND program_id = ?
                ");
                $check->bind_param("ii", $resident_id, $program_id);
                $check->execute();

                if ($check->get_result()->num_rows > 0) {
                    $duplicateCount++;
                    continue;
                }

                $insert = $conn->prepare("
                    INSERT INTO training_assignment 
                    (resident_id, program_id, status, date_assigned)
                    VALUES (?, ?, 'Assigned', NOW())
                ");
                $insert->bind_param("ii", $resident_id, $program_id);
                $insert->execute();

                $msg = "You have been assigned to training: " . $title;

                // notification has a UNIQUE key on (resident_id, message, type),
                // so assigning the same resident to the same program again used
                // to fail with a duplicate-key error and roll back the whole
                // assignment. Re-use the existing row instead and mark it unread.
                $notif = $conn->prepare("
                    INSERT INTO notification 
                    (resident_id, message, type, date_sent)
                    VALUES (?, ?, 'Training', NOW())
                    ON DUPLICATE KEY UPDATE date_sent = NOW(), is_read = 0
                ");
                $notif->bind_param("is", $resident_id, $msg);
                $notif->execute();

                $availableSlots--;
                $successCount++;

                $update = $conn->prepare("
                    UPDATE training_program 
                    SET slots = slots - 1 
                    WHERE program_id = ? AND slots > 0
                ");
                $update->bind_param("i", $program_id);
                $update->execute();
            }

            $conn->commit();

            // FEEDBACK MESSAGE
            if ($duplicateCount > 0 && $successCount > 0) {
                $_SESSION['success'] = "Training assigned successfully! $successCount resident(s) assigned. $duplicateCount resident(s) were already assigned to this program and were skipped.";
            } elseif ($duplicateCount > 0 && $successCount === 0) {
                $_SESSION['error'] = "All selected residents were already assigned to this training program. No new assignments were made.";
            } elseif ($successCount === 0) {
                $_SESSION['error'] = "No slots left for this training program. No new assignments were made.";
            } else {
                $_SESSION['success'] = "Training assigned successfully to $successCount resident(s).";
            }

            header("Location: assign.php?program_id=$program_id");
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            // Logged for the server error log; visitors get a readable message
            // instead of a blank page when something goes wrong mid-assignment.
            error_log('Training assign failed: ' . $e->getMessage());
            $_SESSION['error'] = "Assignment failed. Please try again.";
        }
    }
}

// FILTERS
$search     = trim($_GET['search'] ?? '');
$purok      = trim($_GET['purok'] ?? '');
$barangay   = trim($_GET['barangay'] ?? '');
$city       = trim($_GET['city'] ?? '');
$employment = trim($_GET['employment'] ?? '');
$age        = trim($_GET['age'] ?? '');

// BUILD RESIDENT QUERY
$sql = "
SELECT 
    r.resident_id,
    CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name, r.suffix) AS full_name,
    r.sex,
    r.employment_status,
    a.purok,
    a.barangay,
    a.city,
    TIMESTAMPDIFF(YEAR, r.birth_date, CURDATE()) AS age,
    (SELECT COUNT(1) FROM training_assignment ta 
     WHERE ta.resident_id = r.resident_id 
     AND ta.program_id = ?) AS is_assigned
FROM resident r
LEFT JOIN address a ON r.address_id = a.address_id
WHERE 1=1
";

$params = [$program_id];
$types = "i";

/* SEARCH */
if ($search !== '') {
    $sql .= " AND CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name, r.suffix) LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}

/* FILTERS */
if ($purok) {
    $sql .= " AND a.purok = ?";
    $params[] = $purok;
    $types .= "s";
}

if ($barangay) {
    $sql .= " AND a.barangay = ?";
    $params[] = $barangay;
    $types .= "s";
}

if ($city) {
    $sql .= " AND a.city = ?";
    $params[] = $city;
    $types .= "s";
}

if ($employment) {
    $sql .= " AND r.employment_status = ?";
    $params[] = $employment;
    $types .= "s";
}

if ($age !== '' && is_numeric($age)) {
    $sql .= " AND TIMESTAMPDIFF(YEAR, r.birth_date, CURDATE()) = ?";
    $params[] = (int)$age;
    $types .= "i";
}

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$residents = $stmt->get_result();

// RENDER PAGE
$pageTitle = "Programs";
include '../../layout/main.php';
include '../../layout/header.php';

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_assign_training.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_assign_training.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container">

    <h2>Assign Training</h2>

    <div style="display:flex; gap:10px; margin-bottom:15px;">
        <a href="index.php"><button type="button">← Back</button></a>
        <a href="../assignment/index.php">
            <button type="button">View Assigned Programs</button>
        </a>
    </div>

    <p><strong>Program:</strong> <?= htmlspecialchars($program['title']) ?></p>
    <p><strong>Available Slots:</strong> <?= (int)$program['slots'] ?></p>

    <!-- FILTER -->
    <form method="GET">
        <input type="hidden" name="program_id" value="<?= $program_id ?>">

        <input aria-label="Search name" type="text" name="search" placeholder="Search name" value="<?= htmlspecialchars($search) ?>">
        <input aria-label="Purok" type="text" name="purok" placeholder="Purok" value="<?= htmlspecialchars($purok) ?>">
        <input aria-label="Barangay" type="text" name="barangay" placeholder="Barangay" value="<?= htmlspecialchars($barangay) ?>">
        <input aria-label="City" type="text" name="city" placeholder="City" value="<?= htmlspecialchars($city) ?>">

        <select aria-label="Employment" name="employment">
            <option value="">Employment</option>
            <option value="Employed" <?= $employment === 'Employed' ? 'selected' : '' ?>>Employed</option>
            <option value="Unemployed" <?= $employment === 'Unemployed' ? 'selected' : '' ?>>Unemployed</option>
            <option value="Self-employed" <?= $employment === 'Self-employed' ? 'selected' : '' ?>>Self-employed</option>
        </select>

        <input aria-label="Age" type="number" name="age" placeholder="Age" value="<?= htmlspecialchars($age) ?>">

        <button type="submit">Filter</button>
    </form>


    <!-- TABLE -->
    <form method="POST">

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Select</th>
                        <th>Full Name</th>
                        <th>Age</th>
                        <th>Sex</th>
                        <th>Purok</th>
                        <th>Barangay</th>
                        <th>City</th>
                        <th>Employment</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody id="assign-table">
                <?php if ($residents->num_rows > 0): ?>
                <?php while ($r = $residents->fetch_assoc()): ?> 
        <tr>
            <td>
                <input type="checkbox" name="resident_ids[]" value="<?= (int)$r['resident_id'] ?>">
            </td>
            <td><?= htmlspecialchars($r['full_name']) ?></td>
            <td><?= (int)$r['age'] ?></td>
            <td><?= htmlspecialchars($r['sex']) ?></td>
            <td><?= htmlspecialchars($r['purok']) ?></td>
            <td><?= htmlspecialchars($r['barangay']) ?></td>
            <td><?= htmlspecialchars($r['city']) ?></td>
            <td><?= htmlspecialchars($r['employment_status']) ?></td>
            <td>  
    <?php if ($r['is_assigned']): ?>
        <span style="
            background:#16a34a;
            color:#fff;
            font-size:0.75rem;
            padding:3px 10px;
            border-radius:999px;
            font-weight:600;
        ">Assigned</span>
    <?php else: ?>
        <span style="
            background:#e5e7eb;
            color:#6b7280;
            font-size:0.75rem;
            padding:3px 10px;
            border-radius:999px;
            font-weight:600;
        ">Not Assigned</span>
    <?php endif; ?>
</td>
        </tr>
    <?php endwhile; ?>                                
                <?php else: ?>
                    <tr>
                        <td colspan="9">No residents found</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <br>

        <button type="submit" name="assign">Assign Selected Residents</button>
    </form>

</div>

<?php renderLayoutEnd(); ?>

<!-- ===================== SMOOTH ROW TRANSITION (JS ONLY) ===================== -->
<script>
// Smooth fade-in transition for table rows
document.addEventListener('DOMContentLoaded', function() {
    const rows = document.querySelectorAll('#assign-table tr');

    rows.forEach((row, index) => {
        // Set initial hidden state
        row.style.opacity = '0';
        row.style.transform = 'translateY(25px)';

        // Trigger animation with staggered delay
        setTimeout(() => {
            row.style.transition = 'all 0.5s cubic-bezier(0.25, 0.1, 0.25, 1)';
            row.style.transitionDelay = (index * 50) + 'ms';
            row.style.opacity = '1';
            row.style.transform = 'translateY(0)';
        }, 100);
    });
});
</script>
