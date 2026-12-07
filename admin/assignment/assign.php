<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';

$pageTitle = "Assign Training";
include '../../layout/header.php';

// Fetch residents using prepared statement
$residentsStmt = $conn->prepare("SELECT resident_id, CONCAT_WS(' ', first_name, middle_name, last_name, suffix) AS full_name FROM resident ORDER BY full_name ASC");
$residentsStmt->execute();
$residents = $residentsStmt->get_result();

// Fetch programs with available slots using prepared statement
$programsStmt = $conn->prepare("SELECT program_id, title, slots FROM training_program WHERE slots > 0 ORDER BY title ASC");
$programsStmt->execute();
$programs = $programsStmt->get_result();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    
    // CSRF Validation
    if (!validateCsrf($_POST['csrf_token'] ?? '')) {
        die("Invalid CSRF token.");
    }

    $resident_id = (int) ($_POST['resident_id'] ?? 0);
    $program_id = (int) ($_POST['program_id'] ?? 0);

    if ($resident_id <= 0 || $program_id <= 0) {
        $error = "Please select both a resident and a training program.";
    } else {
        // Check for duplicate assignment
        $check = $conn->prepare("SELECT 1 FROM training_assignment WHERE resident_id = ? AND program_id = ?");
        $check->bind_param("ii", $resident_id, $program_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = "This resident is already assigned to this program.";
        } else {
            // Check slots
            $slotCheck = $conn->prepare("SELECT slots, title FROM training_program WHERE program_id = ? AND slots > 0");
            $slotCheck->bind_param("i", $program_id);
            $slotCheck->execute();
            $programData = $slotCheck->get_result()->fetch_assoc();

            if (!$programData) {
                $error = "No available slots for this program.";
            } else {
                $conn->begin_transaction();
                try {
                    // Insert assignment
                    $stmt = $conn->prepare("
                        INSERT INTO training_assignment 
                        (resident_id, program_id, status, date_assigned)
                        VALUES (?, ?, 'Assigned', NOW())
                    ");
                    $stmt->bind_param("ii", $resident_id, $program_id);
                    $stmt->execute();

                    // Update slots
                    $updateSlots = $conn->prepare("UPDATE training_program SET slots = slots - 1 WHERE program_id = ?");
                    $updateSlots->bind_param("i", $program_id);
                    $updateSlots->execute();

                    // Notification
                    $msg = "You have been assigned to training: " . $programData['title'];
                    $notif = $conn->prepare("INSERT INTO notification (resident_id, message, type, date_sent) VALUES (?, ?, 'Training', NOW())");
                    $notif->bind_param("is", $resident_id, $msg);
                    $notif->execute();

                    $conn->commit();
                    header("Location: index.php?success=assigned");
                    exit();
                } catch (Exception $e) {
                    $conn->rollback();
                    $error = "Assignment failed: " . $e->getMessage();
                }
            }
        }
    }
}

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_update_assignment.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_update_assignment.css') ?>"> <!-- Reusing update CSS for consistency -->
<style>
    .assign-card { max-width: 600px; margin: 40px auto; padding: 30px; background: white; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
    .form-group { margin-bottom: 20px; }
    .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #374151; }
    .form-control { width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 16px; }
    .btn-submit { width: 100%; padding: 12px; background: #8b5cf6; color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: background 0.2s; }
    .btn-submit:hover { background: #7c3aed; }
    .alert { padding: 12px; border-radius: 8px; margin-bottom: 20px; }
    .alert-error { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
</style>

<div class="container">

    <div class="assign-card">
        <h2 style="margin-bottom: 25px;"><i class="fas fa-plus-circle"></i> Assign Training</h2>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

            <div class="form-group">
                <label>Resident</label>
                <select aria-label="Resident" name="resident_id" class="form-control" required>
                    <option value="">-- Select Resident --</option>
                    <?php while($r = $residents->fetch_assoc()): ?>
                        <option value="<?= $r['resident_id'] ?>">
                            <?= htmlspecialchars($r['full_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Training Program</label>
                <select aria-label="Training Program" name="program_id" class="form-control" required>
                    <option value="">-- Select Program --</option>
                    <?php while($p = $programs->fetch_assoc()): ?>
                        <option value="<?= $p['program_id'] ?>">
                            <?= htmlspecialchars($p['title']) ?> (<?= $p['slots'] ?> slots)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <button type="submit" name="submit" class="btn-submit">Assign Resident</button>
            
            <div style="margin-top: 15px; text-align: center;">
                <a href="index.php" style="color: #6b7280; text-decoration: none;">Cancel and Go Back</a>
            </div>
        </form>
    </div>

</div>

<?php renderLayoutEnd(); ?>

