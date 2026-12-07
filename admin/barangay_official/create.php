<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");
include '../../layout/main.php';

$pageTitle = "Officials";
    include '../../layout/header.php';

// LOAD ADDRESSES
$addresses = $conn->query("SELECT address_id, barangay, city FROM address");

// HANDLE SUBMISSION
if (isset($_POST['submit'])) {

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

    // VALIDATION
    if ($first_name === '' || $last_name === '' || $position === '') {
        $_SESSION['error'] = 'First name, last name, and position are required';
    } else {

        // INSERT DATA (SAFE)
        $stmt = $conn->prepare("
            INSERT INTO barangay_official
            (first_name, middle_name, last_name, suffix, position, contact_no, address_id, term_start, term_end)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "ssssssiss",
            $first_name,
            $middle_name,
            $last_name,
            $suffix,
            $position,
            $contact_no,
            $address_id,
            $term_start,
            $term_end
        );

        if ($stmt->execute()) {
            $_SESSION['success'] = 'Official saved successfully';
            header("Location: index.php");
            exit();
        }

        // Report the failure on the form instead of claiming success.
        error_log('Official create failed: ' . $stmt->error);
        $_SESSION['error'] = 'The official could not be saved. Please check the details and try again.';
    }
}

renderLayoutStart();
?>

<link rel="stylesheet" href="../../assets/css/admin_add_barangay_official.css?v=<?= filemtime(__DIR__ . '/../../assets/css/admin_add_barangay_official.css') ?>">

<div class="container">

    <h2>Add Barangay Official</h2>

    <!-- BACK BUTTON -->
    <a href="index.php">
        <button type="button">← Back</button>
    </a>

    <br><br>

    <form method="POST">

        <label>First Name</label>
        <input aria-label="First Name" type="text" name="first_name" placeholder="Enter first name" required>

        <label>Middle Name</label>
        <input aria-label="Middle Name" type="text" name="middle_name" placeholder="Enter middle name">

        <label>Last Name</label>
        <input aria-label="Last Name" type="text" name="last_name" placeholder="Enter last name" required>

        <label>Suffix</label>
        <input aria-label="Suffix" type="text" name="suffix" placeholder="Jr, Sr, etc.">

        <label>Position</label>
        <input aria-label="Position" type="text" name="position" placeholder="Enter position" required>

        <label>Contact Number</label>
        <input aria-label="Contact Number" type="text" name="contact_no" placeholder="Enter contact number">

        <label>Address</label>
        <select aria-label="Address" name="address_id">
            <option value="">-- Select Address --</option>
            <?php while($a = $addresses->fetch_assoc()): ?>
                <option value="<?= (int)$a['address_id'] ?>">
                    <?= htmlspecialchars($a['barangay'] . ', ' . $a['city']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Term Start</label>
        <input aria-label="Term Start" type="date" name="term_start">

        <label>Term End</label>
        <input aria-label="Term End" type="date" name="term_end">

        <button type="submit" name="submit">Save Official</button>

    </form>

</div>

<?php renderLayoutEnd(); ?>

