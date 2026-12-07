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
    die("Invalid skill ID");
}

// FETCH SKILL DATA
$stmt = $conn->prepare("
    SELECT 
        es.*,
        e.resident_id
    FROM evaluation_skill es
    INNER JOIN evaluation e ON es.evaluation_id = e.evaluation_id
    WHERE es.eval_skill_id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$skill = $result->fetch_assoc();

if (!$skill) {
    die("Skill not found");
}

// FETCH CATEGORIES
$categories = $conn->query("SELECT * FROM skill_category");
// FETCH MASTER SKILLS (for dynamic category filtering)
$skills_query = $conn->query("SELECT skill_id, category_id, skill_name FROM skills WHERE is_deleted = 0");
$skills_list = [];
while ($s = $skills_query->fetch_assoc()) {
    $skills_list[] = $s;
}

// UPDATE LOGIC
if (isset($_POST['update'])) {

    $category_id = (int) ($_POST['category_id'] ?? 0);
    $skill_id    = (int) ($_POST['skill_id'] ?? 0);
    $status      = trim($_POST['status'] ?? '');

    if ($category_id <= 0 || $skill_id <= 0 || empty($status)) {
        $_SESSION['error'] = 'All fields are required';
    } else {
        // Ensure selected skill exists and capture canonical name
        $skillStmt = $conn->prepare("SELECT skill_name FROM skills WHERE skill_id = ? AND is_deleted = 0");
        $skillStmt->bind_param("i", $skill_id);
        $skillStmt->execute();
        $skillData = $skillStmt->get_result()->fetch_assoc();

        if (!$skillData) {
            $_SESSION['error'] = 'Invalid skill selected';
        } else {
            $skill_name = $skillData['skill_name'];

            // Prevent duplicate row in same evaluation (same category + skill)
            $checkDuplicate = $conn->prepare("
                SELECT COUNT(*) AS count 
                FROM evaluation_skill
                WHERE evaluation_id = ? 
                  AND category_id = ? 
                  AND skill_id = ?
                  AND eval_skill_id <> ?
            ");
            $checkDuplicate->bind_param(
                "iiii",
                $skill['evaluation_id'],
                $category_id,
                $skill_id,
                $id
            );
            $checkDuplicate->execute();
            $duplicateData = $checkDuplicate->get_result()->fetch_assoc();

            if ((int) $duplicateData['count'] > 0) {
                $_SESSION['error'] = 'This skill in this category has already been added to this evaluation.';
            } else {
                $old_category_id = (int) $skill['category_id'];
                $old_skill_name = $skill['skill_name'];
                $old_skill_id = (int) $skill['skill_id'];

                $update = $conn->prepare("
                    UPDATE evaluation_skill 
                    SET category_id = ?, skill_id = ?, skill_name = ?, status = ?
                    WHERE eval_skill_id = ?
                ");

                $update->bind_param(
                    "iissi",
                    $category_id,
                    $skill_id,
                    $skill_name,
                    $status,
                    $id
                );

                $update->execute();

                // Sync resident_skill based on edited evaluation skill
                $normalized_type = ($status === 'KNOWN') ? 'Known' : 'Lacking';

                // resident_skill_id is NOT auto-increment in this schema, so the
                // row is looked up first and updated, or inserted with an
                // explicit id. A plain INSERT without that column either fails
                // in strict mode or collides on the existing id 0 row, which is
                // why the resident's skill snapshot stayed empty.
                $existingStmt = $conn->prepare("
                    SELECT resident_skill_id 
                    FROM resident_skill 
                    WHERE resident_id = ? AND skill_id = ?
                    LIMIT 1
                ");
                $existingStmt->bind_param("ii", $skill['resident_id'], $skill_id);
                $existingStmt->execute();
                $existingRow = $existingStmt->get_result()->fetch_assoc();

                if ($existingRow) {
                    $sync = $conn->prepare("
                        UPDATE resident_skill
                        SET category_id = ?, skill_type = ?, status = 'Active', is_viewed = 0
                        WHERE resident_skill_id = ?
                    ");
                    $existingId = (int) $existingRow['resident_skill_id'];
                    $sync->bind_param(
                        "isi",
                        $category_id,
                        $normalized_type,
                        $existingId
                    );
                } else {
                    $sync = $conn->prepare("
                        INSERT INTO resident_skill
                            (resident_skill_id, resident_id, category_id, skill_id, skill_type, status, is_viewed)
                        SELECT COALESCE(MAX(resident_skill_id), 0) + 1, ?, ?, ?, ?, 'Active', 0
                        FROM resident_skill
                        ON DUPLICATE KEY UPDATE
                            category_id = VALUES(category_id),
                            skill_type = VALUES(skill_type),
                            status = 'Active',
                            is_viewed = 0
                    ");
                    $sync->bind_param(
                        "iiis",
                        $skill['resident_id'],
                        $category_id,
                        $skill_id,
                        $normalized_type
                    );
                }

                $sync->execute();

                // If the skill identity changed, mark previous resident_skill as inactive
                if ($old_category_id !== $category_id || $old_skill_id !== $skill_id) {
                    $deactivateOld = $conn->prepare("
                        UPDATE resident_skill
                        SET status = 'Inactive'
                        WHERE resident_id = ?
                          AND category_id = ?
                          AND skill_id = ?
                    ");
                    $deactivateOld->bind_param(
                        "iii",
                        $skill['resident_id'],
                        $old_category_id,
                        $old_skill_id
                    );
                    $deactivateOld->execute();
                }

                $_SESSION['success'] = 'Skill updated successfully';
                header("Location: view.php?id=" . $skill['evaluation_id']);
                exit();
            }
        }
    }
}

renderLayoutStart();
?>
<link rel="stylesheet" href="../../assets/css/admin_edit_evaluation_skill.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_edit_evaluation_skill.css') ?>">

<div class="container">

    <h2>Edit Skill</h2>

    <form method="POST">

        <label>Category</label>
        <select aria-label="Category" name="category_id" required>
            <?php while ($c = $categories->fetch_assoc()): ?>
                <option value="<?= (int)$c['category_id'] ?>"
                    <?= ($c['category_id'] == $skill['category_id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['category_name']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label for="skill_select">Skill Name</label>
        <select name="skill_id" id="skill_select" required>
            <option value="">Select Skill</option>
            <?php foreach ($skills_list as $s): ?>
                <option 
                    value="<?= (int)$s['skill_id'] ?>" 
                    data-category="<?= (int)$s['category_id'] ?>"
                    <?= ((int)$s['skill_id'] === (int)$skill['skill_id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s['skill_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Status</label>
        <select aria-label="Status" name="status" required>
            <option value="KNOWN" <?= $skill['status'] === 'KNOWN' ? 'selected' : '' ?>>
                KNOWN
            </option>
            <option value="LACKING" <?= $skill['status'] === 'LACKING' ? 'selected' : '' ?>>
                LACKING
            </option>
        </select>

        <button type="submit" name="update">Update Skill</button>

    </form>

</div>

<script>
function filterSkills() {
    const categoryId = document.querySelector('select[name="category_id"]').value;
    const skillSelect = document.getElementById('skill_select');
    const options = skillSelect.querySelectorAll('option');
    let hasVisibleSkill = false;

    options.forEach((option, index) => {
        if (index === 0) return; // placeholder
        const skillCategory = option.getAttribute('data-category');
        const isVisible = skillCategory === categoryId;
        option.style.display = isVisible ? 'block' : 'none';
        if (isVisible) hasVisibleSkill = true;
    });

    if (!hasVisibleSkill) {
        skillSelect.value = "";
        options[0].textContent = "No skills found in this category";
    } else if (!skillSelect.value || skillSelect.selectedOptions[0]?.style.display === 'none') {
        skillSelect.value = "";
        options[0].textContent = "Select Skill";
    } else {
        options[0].textContent = "Select Skill";
    }
}

document.querySelector('select[name="category_id"]').addEventListener('change', filterSkills);
document.addEventListener('DOMContentLoaded', filterSkills);
</script>

<?php renderLayoutEnd(); ?>

