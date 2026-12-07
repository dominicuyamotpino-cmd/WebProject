<?php
session_start();
include("../config/db.php");
include("layout.php");

$pageTitle = "Skills";
include '../layout/header.php';

// SESSION VALIDATION
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// GET RESIDENT ID
$stmt = $conn->prepare("
    SELECT resident_id 
    FROM resident 
    WHERE user_id = ?
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();

if (!$res) {
    die("Resident profile not found.");
}

$resident_id = $res['resident_id'];

$sql = "
    SELECT 
        s.skill_name,
        rs.skill_type,
        rs.is_viewed,
        sc.category_name
    FROM resident_skill rs
    LEFT JOIN skill_category sc 
        ON rs.category_id = sc.category_id
    LEFT JOIN skills s
        ON rs.skill_id = s.skill_id
    WHERE rs.resident_id = ?
    AND rs.status = 'Active'
    AND rs.skill_type IN ('Known', 'Lacking')
    ORDER BY 
        CASE 
            WHEN rs.skill_type = 'Known' THEN 1
            WHEN rs.skill_type = 'Lacking' THEN 2
        END,
        s.skill_name ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $resident_id);
$stmt->execute();
$skills = $stmt->get_result();

// MARK AS VIEWED
$updateStmt = $conn->prepare("UPDATE resident_skill SET is_viewed = 1 WHERE resident_id = ? AND is_viewed = 0");
$updateStmt->bind_param("i", $resident_id);
$updateStmt->execute();

// START LAYOUT
renderResidentLayoutStart();
?>

<link rel="stylesheet" href="../assets/css/resident_viewskill.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<script>
    document.body.classList.add('dashboard-body');
</script>

<div class="container">

    <div class="export-container">
        <button onclick="window.history.back()" class="back-btn">← Back</button>
        <a href="export_skills.php" class="btn-csv">
            <i class="fas fa-file-csv"></i> Download CSV
        </a>
    </div>

    <div class="card">

        <h3 class="profile-title">
            <i class="fas fa-star"></i> My Skills & Competencies
        </h3>

        <div class="table-responsive">
            <table class="skill-table">

                <thead>
                    <tr>
                        <th>Skill Name</th>
                        <th>Category</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($skills->num_rows > 0): ?>

                        <?php while ($row = $skills->fetch_assoc()):
                            $type = strtolower($row['skill_type']);
                            $badgeClass = ($type === 'known') ? 'status-known' : 'status-lacking';
                            $icon = ($type === 'known') ? 'fa-check-circle' : 'fa-exclamation-triangle';
                        ?>

                            <tr>
                                <td class="skill-name">
                                    <?= htmlspecialchars($row['skill_name']) ?>
                                    <?php if ($row['is_viewed'] == 0): ?>
                                        <span class="badge status-new" style="background:#8b5cf6; color: white; font-size:9px; padding:1px 5px; margin-left:5px; border-radius:4px; vertical-align: middle;">NEW</span>
                                    <?php endif; ?>
                                </td>

                                <td class="skill-category">
                                    <?= htmlspecialchars($row['category_name'] ?? 'Uncategorized') ?>
                                </td>

                                <td>
                                    <span class="badge <?= $badgeClass ?>">
                                        <i class="fas <?= $icon ?>"></i>
                                        <?= htmlspecialchars($row['skill_type']) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="empty-state">
                                <i class="fas fa-inbox"></i>
                                No skills recorded yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>
        </div>

    </div>

</div>

<?php renderResidentLayoutEnd(); ?>