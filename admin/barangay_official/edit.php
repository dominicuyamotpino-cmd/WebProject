<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';

$pageTitle = "Officials";
    include '../../layout/header.php';

// VALIDATE ID
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    die("Invalid official ID");
}

// FETCH OFFICIAL DATA (SAFE)
$stmt = $conn->prepare("
    SELECT * 
    FROM barangay_official 
    WHERE official_id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$official = $stmt->get_result()->fetch_assoc();

if (!$official) {
    die("Official not found");
}

// FETCH ADDRESSES
$addresses = $conn->query("SELECT address_id, barangay, city FROM address");

// UPDATE PROCESS
if (isset($_POST['update'])) {

    $first_name  = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name']);
    $last_name   = trim($_POST['last_name']);
    $suffix      = trim($_POST['suffix']);

    $position    = trim($_POST['position']);
    $contact_no  = trim($_POST['contact_no']);
    $address_id  = (int) $_POST['address_id'];

    // term_start / term_end are nullable DATE columns: an empty form field has
    // to become NULL, because MySQL rejects '' as a date value.
    $term_start = trim((string) ($_POST['term_start'] ?? ''));
    $term_end   = trim((string) ($_POST['term_end'] ?? ''));
    $term_start = $term_start === '' ? null : $term_start;
    $term_end   = $term_end === '' ? null : $term_end;

    if ($first_name === '' || $last_name === '' || $position === '') {
        $_SESSION['error'] = 'First name, last name, and position are required';
    } else {

        $update = $conn->prepare("
            UPDATE barangay_official 
            SET first_name = ?,
                middle_name = ?,
                last_name = ?,
                suffix = ?,
                position = ?,
                contact_no = ?,
                address_id = ?,
                term_start = ?,
                term_end = ?
            WHERE official_id = ?
        ");

        $update->bind_param(
            "ssssssissi",
            $first_name,
            $middle_name,
            $last_name,
            $suffix,
            $position,
            $contact_no,
            $address_id,
            $term_start,
            $term_end,
            $id
        );

        if ($update->execute()) {
            $_SESSION['success'] = 'Official updated successfully';
            header("Location: index.php");
            exit();
        }

        error_log('Official update failed: ' . $update->error);
        $_SESSION['error'] = 'The official could not be updated. Please check the details and try again.';
    }
}

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_barangay_edit_official.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_barangay_edit_official.css') ?>">

<div class="container">

<h2>Edit Barangay Official</h2>

<!-- BACK BUTTON -->
<a href="index.php">
    <button type="button">← Back</button>
</a>

<br><br>

<form method="POST">

    <label>First Name</label><br>
    <input aria-label="First Name" type="text" name="first_name" value="<?= htmlspecialchars($official['first_name']) ?>" required>
    <br><br>

    <label>Middle Name</label><br>
    <input aria-label="Middle Name" type="text" name="middle_name" value="<?= htmlspecialchars($official['middle_name']) ?>">
    <br><br>

    <label>Last Name</label><br>
    <input aria-label="Last Name" type="text" name="last_name" value="<?= htmlspecialchars($official['last_name']) ?>" required>
    <br><br>

    <label>Suffix</label><br>
    <input aria-label="Suffix" type="text" name="suffix" value="<?= htmlspecialchars($official['suffix']) ?>">
    <br><br>

    <label>Position</label><br>
    <input aria-label="Position" type="text" name="position" value="<?= htmlspecialchars($official['position']) ?>" required>
    <br><br>

    <label>Contact Number</label><br>
    <input aria-label="Contact Number" type="text" name="contact_no" value="<?= htmlspecialchars($official['contact_no']) ?>">
    <br><br>

    <label>Address</label><br>
    <select aria-label="Address" name="address_id">
        <?php while($a = $addresses->fetch_assoc()): ?>
            <option value="<?= (int)$a['address_id'] ?>"
                <?= $a['address_id'] == $official['address_id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($a['barangay'] . ', ' . $a['city']) ?>
            </option>
        <?php endwhile; ?>
    </select>

    <br><br>

    <label>Term Start</label><br>
    <input aria-label="Term Start" type="date" name="term_start" value="<?= htmlspecialchars($official['term_start']) ?>">
    <br><br>

    <label>Term End</label><br>
    <input aria-label="Term End" type="date" name="term_end" value="<?= htmlspecialchars($official['term_end']) ?>">
    <br><br>

    <button type="submit" name="update">Update Official</button>

</form>

</div>

<?php renderLayoutEnd(); ?>

