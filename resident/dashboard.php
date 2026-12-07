<?php
$allowed_roles = ['Resident'];
include '../auth/check_session.php';
include '../config/db.php';
include 'layout.php';
$pageTitle = "Dashboard";
include '../layout/header.php';

// Assuming layout start handles <html> and <head>
renderResidentLayoutStart();

// GET RESIDENT ID
$stmt = $conn->prepare("SELECT resident_id FROM resident WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$resident = $stmt->get_result()->fetch_assoc();

if (!$resident) {
    echo "<div class='container mt-4'><p class='alert alert-danger'>Resident profile not found.</p></div>";
    renderResidentLayoutEnd();
    exit();
}

$resident_id = $resident['resident_id'];

// COUNTS (QUERIES)
// Assigned Programs
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM training_assignment WHERE resident_id = ?");
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$assigned = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

// Known Skills
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM resident_skill WHERE resident_id = ? AND status = 'Active' AND skill_type = 'Known'");
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$known = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

// Lacking Skills
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM resident_skill WHERE resident_id = ? AND status = 'Active' AND skill_type = 'Lacking'");
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$lacking = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

// Available Programs
$programs = $conn->query("SELECT COUNT(*) AS total FROM training_program")->fetch_assoc()['total'] ?? 0;
?>

<link rel="stylesheet" href="../assets/css/resident_dashboard.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container" style="margin-top: 40px;">

    <div class="card" style="margin-bottom: 25px; background: transparent; border: none; box-shadow: none;">
        <h2 class="welcome" style="margin: 0;">Resident Dashboard</h2>
        <p style="color: #64748b;">Overview of your progress and training assignments.</p>
    </div>

    <div class="back-button-container">
        <button onclick="window.history.back()" class="back-btn">
            ← Back
        </button>
    </div>

    <div class="stats-grid">

        <div class="small-box bg-blue">
            <div class="inner">
                <h3><?= $assigned ?></h3>
                <p>Assigned Programs</p>
            </div>
            <div class="icon"><i class="fas fa-briefcase"></i></div>
            <a href="my_training.php" class="small-box-footer">
                View Assignments <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>

        <div class="small-box bg-green">
            <div class="inner">
                <h3><?= $known ?></h3>
                <p>Known Skills</p>
            </div>
            <div class="icon"><i class="fas fa-award"></i></div>
            <a href="view_skills.php" class="small-box-footer">My Competencies</a>
        </div>

        <div class="small-box bg-orange">
            <div class="inner">
                <h3><?= $lacking ?></h3>
                <p>Lacking Skills</p>

            </div>
            <div class="icon"><i class="fas fa-chart-line"></i></div>
            <a href="view_skills.php" class="small-box-footer">Skills to Learn</a>
        </div>

        <div class="small-box bg-purple">
            <div class="inner">
                <h3>
                    <?= $programs ?>
                    <?php
                    // Fetch new programs count for badge
                    $tsStmt = $conn->prepare("SELECT last_viewed_programs FROM resident WHERE user_id = ?");
                    $tsStmt->bind_param("i", $_SESSION['user_id']);
                    $tsStmt->execute();
                    $oldTimestamp = $tsStmt->get_result()->fetch_assoc()['last_viewed_programs'] ?? '1970-01-01 00:00:00';

                    $newP = $conn->prepare("SELECT COUNT(*) as c FROM training_program WHERE created_at > ?");
                    $newP->bind_param("s", $oldTimestamp);
                    $newP->execute();
                    $newCount = $newP->get_result()->fetch_assoc()['c'] ?? 0;

                    if ($newCount > 0): ?>
                        <span class="badge" style="background:#ef4444; font-size:12px; vertical-align:middle; margin-left:5px;"><?= $newCount ?></span>
                    <?php endif; ?>
                </h3>
                <p>Available Programs</p>
            </div>
            <div class="icon"><i class="fas fa-graduation-cap"></i></div>
            <a href="view_training.php" class="small-box-footer">
                Browse Training <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>

    </div>

    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));">

        <section class="card">
            <h3 class="profile-title"><i class="fas fa-list"></i> Recent Assignments</h3>
            <div class="table-responsive">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>Program</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $conn->prepare("SELECT tp.title, ta.status, ta.is_viewed FROM training_assignment ta JOIN training_program tp ON ta.program_id = tp.program_id WHERE ta.resident_id = ? ORDER BY ta.date_assigned DESC LIMIT 5");
                        $stmt->bind_param("i", $resident_id);
                        $stmt->execute();
                        $list = $stmt->get_result();
                        if ($list->num_rows > 0):
                            while ($row = $list->fetch_assoc()):
                                $status = strtolower($row['status']);
                                $badgeClass = match ($status) {
                                    'assigned' => 'status-assigned',
                                    'enrolled' => 'status-enrolled',
                                    'completed' => 'status-completed',
                                    'missed' => 'status-missed',
                                    default => 'status-default'
                                };
                        ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($row['title']) ?></strong>
                                        <?php if ($row['is_viewed'] == 0): ?>
                                            <span class="badge status-new" style="background:#8b5cf6; color: white; font-size:9px; padding:1px 5px; margin-left:5px; border-radius:4px; vertical-align: middle;">NEW</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                                </tr>
                            <?php endwhile;
                        else: ?>
                            <tr>
                                <td colspan="2" style="text-align: center; padding: 20px;">No assignments found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <h3 class="profile-title"><i class="fas fa-star"></i> Skill Snapshot</h3>
            <div class="table-responsive">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>Skill</th>
                            <th>Type</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $conn->prepare("SELECT s.skill_name, rs.skill_type FROM resident_skill rs JOIN skills s ON rs.skill_id = s.skill_id WHERE rs.resident_id = ? AND rs.status = 'Active' ORDER BY rs.is_viewed ASC, rs.resident_skill_id DESC LIMIT 5");
                        $stmt->bind_param("i", $resident_id);
                        $stmt->execute();
                        $skills = $stmt->get_result();
                        if ($skills->num_rows > 0):
                            while ($s = $skills->fetch_assoc()):
                                $isKnown = (strtolower($s['skill_type']) == 'known');
                        ?>
                                <tr>
                                    <td><?= htmlspecialchars($s['skill_name']) ?></td>
                                    <td>
                                        <span style="color: <?= $isKnown ? '#10b981' : '#f59e0b' ?>; font-weight: bold;">
                                            <i class="fas <?= $isKnown ? 'fa-check-circle' : 'fa-exclamation-triangle' ?>"></i>
                                            <?= htmlspecialchars($s['skill_type']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile;
                        else: ?>
                            <tr>
                                <td colspan="2" style="text-align: center; padding: 20px;">No skills recorded.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </div>
</div>

<?php renderResidentLayoutEnd(); ?>