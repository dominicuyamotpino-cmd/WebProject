<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';

$pageTitle = "Evaluation";
    include '../../layout/header.php';

// VALIDATE EVALUATION ID
$evaluation_id = isset($_GET['evaluation_id']) ? (int) $_GET['evaluation_id'] : 0;

if ($evaluation_id <= 0) {
    die("Invalid evaluation ID");
}

// FETCH DATA
$categories = $conn->query("SELECT * FROM skill_category");
// Fetch skills including category_id for dynamic filtering
$skills_query = $conn->query("SELECT skill_id, category_id, skill_name FROM skills WHERE is_deleted = 0");
$skills_list = [];
while ($s = $skills_query->fetch_assoc()) {
    $skills_list[] = $s;
}

// GET RESIDENT FROM EVALUATION
$evalStmt = $conn->prepare("SELECT resident_id FROM evaluation WHERE evaluation_id = ?");
$evalStmt->bind_param("i", $evaluation_id);
$evalStmt->execute();
$evalResult = $evalStmt->get_result();
$evalData = $evalResult->fetch_assoc();

if (!$evalData) {
    die("Evaluation not found");
}

$resident_id = (int) $evalData['resident_id'];

// ADD SKILL ASSESSMENT
if (isset($_POST['add'])) {

    $category_id = (int) ($_POST['category_id'] ?? 0);
    $skill_id = (int) ($_POST['skill_id'] ?? 0);
    $status = trim($_POST['status'] ?? '');

    if ($category_id <= 0 || $skill_id <= 0 || empty($status)) {
        $_SESSION['error'] = 'All fields are required';
    } else {

        /* GET SKILL NAME */
        $skillStmt = $conn->prepare("SELECT skill_name FROM skills WHERE skill_id = ?");
        $skillStmt->bind_param("i", $skill_id);
        $skillStmt->execute();
        $skillData = $skillStmt->get_result()->fetch_assoc();

        if (!$skillData) {
            $_SESSION['error'] = 'Invalid skill selected';
        } else {

            $skill_name = $skillData['skill_name'];

            // CHECK FOR DUPLICATES
            $checkDuplicate = $conn->prepare("
                SELECT COUNT(*) as count FROM evaluation_skill 
                WHERE evaluation_id = ? AND category_id = ? AND skill_id = ?
            ");

            $checkDuplicate->bind_param(
                "iii",
                $evaluation_id,
                $category_id,
                $skill_id
            );

            $checkDuplicate->execute();
            $duplicateResult = $checkDuplicate->get_result();
            $duplicateData = $duplicateResult->fetch_assoc();

            if ($duplicateData['count'] > 0) {
                $_SESSION['error'] = 'This skill in this category has already been added to this evaluation.';
            } else {

                // INSERT EVALUATION SKILL
                $insert = $conn->prepare("
                    INSERT INTO evaluation_skill 
                    (evaluation_id, category_id, skill_id, skill_name, status)
                    VALUES (?, ?, ?, ?, ?)
                ");

                $insert->bind_param(
                    "iiiss",
                    $evaluation_id,
                    $category_id,
                    $skill_id,
                    $skill_name,
                    $status
                );

                $insert->execute();

                // SYNC RESIDENT SKILL
                // Normalize status for resident_skill enum ('Known','Lacking')
                $normalized_type = ($status === 'KNOWN') ? 'Known' : 'Lacking';

                // resident_skill_id is NOT auto-increment in this schema, so the
                // row is looked up first and updated, or inserted with an
                // explicit id. Otherwise the insert fails and the resident's
                // skill snapshot stays empty.
                $existingStmt = $conn->prepare("
                    SELECT resident_skill_id 
                    FROM resident_skill 
                    WHERE resident_id = ? AND skill_id = ?
                    LIMIT 1
                ");
                $existingStmt->bind_param("ii", $resident_id, $skill_id);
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
                        $resident_id,
                        $category_id,
                        $skill_id,
                        $normalized_type
                    );
                }

                $sync->execute();

                $_SESSION['success'] = 'Skill assessment added successfully';
                header("Location: view.php?id=$evaluation_id");
                exit();
            }
        }
    }
}

renderLayoutStart();
?>
<link rel="stylesheet" href="../../assets/css/admin_add_skill_assessment.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_add_skill_assessment.css') ?>">

<div class="container">

    <h2>Add Skill Assessment</h2>

    <!-- BACK BUTTON -->
    <a href="view.php?id=<?= $evaluation_id ?>">
        <button type="button">← Back</button>
    </a>

    <!-- FORM -->
    <form method="POST">

        <label for="category_select">Category</label>
        <select name="category_id" id="category_select" required onchange="filterSkills()">
            <option value="">Select Category</option>
            <?php while ($c = $categories->fetch_assoc()): ?>
                <option value="<?= (int)$c['category_id'] ?>">
                    <?= htmlspecialchars($c['category_name']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label for="skill_select">Skill Name</label>
        <select name="skill_id" id="skill_select" required disabled>
            <option value="">Select Category First</option>
            <?php foreach ($skills_list as $s): ?>
                <option value="<?= (int)$s['skill_id'] ?>" data-category="<?= (int)$s['category_id'] ?>">
                    <?= htmlspecialchars($s['skill_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="status">Status</label>
        <select name="status" id="status" required>
            <option value="KNOWN">KNOWN</option>
            <option value="LACKING">LACKING</option>
        </select>

        <button type="submit" name="add">Add Skill</button>

    </form>

</div>

<script>
/**
 * Dynamic Skill Filtering
 * Filters the skill dropdown based on the selected category
 */
function filterSkills() {
    const categoryId = document.getElementById('category_select').value;
    const skillSelect = document.getElementById('skill_select');
    const options = skillSelect.querySelectorAll('option');
    
    // Reset skill select
    skillSelect.value = "";
    
    if (categoryId === "") {
        skillSelect.disabled = true;
        options[0].textContent = "Select Category First";
        return;
    }

    skillSelect.disabled = false;
    options[0].textContent = "Select Skill";
    
    let hasMatchingSkill = false;
    options.forEach((option, index) => {
        if (index === 0) return; // Skip placeholder
        
        const skillCategory = option.getAttribute('data-category');
        if (skillCategory === categoryId) {
            option.style.display = 'block';
            hasMatchingSkill = true;
        } else {
            option.style.display = 'none';
        }
    });

    if (!hasMatchingSkill) {
        options[0].textContent = "No skills found in this category";
        skillSelect.disabled = true;
    }
}
</script>

<?php renderLayoutEnd(); ?>

