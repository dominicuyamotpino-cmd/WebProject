<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';

$pageTitle = "Evaluation";
    include '../../layout/header.php';

// VALIDATE ID
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    die("Invalid evaluation ID");
}

// FETCH EVALUATION DATA (SAFE + FIXED SCHEMA)
$stmt = $conn->prepare("
    SELECT 
        e.evaluation_id,
        e.date_evaluated,
        e.notes,

        r.resident_id,
        CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name, r.suffix) AS full_name

    FROM evaluation e
    INNER JOIN resident r 
        ON e.resident_id = r.resident_id

    WHERE e.evaluation_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $id);
$stmt->execute();
$evalResult = $stmt->get_result();

if ($evalResult->num_rows === 0) {
    die("Evaluation not found");
}

$eval = $evalResult->fetch_assoc();

// FETCH SKILLS (SAFE)
$stmt2 = $conn->prepare("
    SELECT 
        es.eval_skill_id,
        es.skill_name,
        es.status,
        sc.category_name

    FROM evaluation_skill es
    LEFT JOIN skill_category sc 
        ON es.category_id = sc.category_id

    WHERE es.evaluation_id = ?
");

$stmt2->bind_param("i", $id);
$stmt2->execute();
$skillsQuery = $stmt2->get_result();

// RENDER UI
renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_view_evaluation.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_view_evaluation.css') ?>">

<div class="container">

    <h2>Evaluation of <?= htmlspecialchars($eval['full_name']) ?></h2>

    <!-- BACK BUTTON -->
    <a href="index.php">
        <button type="button">← Back</button>
    </a>

    <!-- BASIC INFO -->
    <div class="glass-card">
        <div style="display: flex; justify-content: space-between; align-items: start;">
            <div>
                <p><strong>Date Evaluated:</strong> <?= htmlspecialchars($eval['date_evaluated'] ?? 'N/A') ?></p>
                <p><strong>Notes:</strong> <?= nl2br(htmlspecialchars($eval['notes'] ?? '')) ?></p>
            </div>
            <a href="export.php?resident_id=<?= (int)$eval['resident_id'] ?>&date=<?= urlencode($eval['date_evaluated']) ?>" class="btn-csv">
                <i class="fas fa-file-csv"></i> Download CSV
            </a>
        </div>
    </div>

    <!-- ADD SKILL BUTTON -->
    <div style="margin-top:15px;">
        <a href="add_skill.php?evaluation_id=<?= (int)$id ?>">
            <button type="button">+ Add Skill Assessment</button>
        </a>
    </div>

    <!-- SKILLS TABLE -->
    <h3>Skills Assessment</h3>

    <table>
        <thead>
            <tr>
                <th>Category</th>
                <th>Skill</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>

        <?php if ($skillsQuery->num_rows > 0): ?>
            <?php while ($s = $skillsQuery->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($s['category_name'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($s['skill_name']) ?></td>
                    <td><?= htmlspecialchars($s['status']) ?></td>
                    <td>

                        <a href="edit_skill.php?id=<?= (int)$s['eval_skill_id'] ?>">
                            <button type="button">Edit</button>
                        </a>

                        <a href="delete_skill.php?id=<?= (int)$s['eval_skill_id'] ?>&evaluation_id=<?= (int)$id ?>&csrf_token=<?= $_SESSION['csrf_token'] ?>"
                           onclick="return confirm('Are you sure you want to delete this skill?')">
                            <button type="button">Delete</button>
                        </a>

                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="4">No skill assessments added yet</td>
            </tr>
        <?php endif; ?>

        </tbody>
    </table>

</div>

<?php renderLayoutEnd(); ?>

