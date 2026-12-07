<?php
$allowed_roles = ['Admin'];
include '../auth/check_session.php';
include '../config/db.php';
include '../layout/main.php';

$pageTitle = "Edit Residents";
    include '../layout/header.php';

if ($_SESSION['role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

// VALIDATE ID
if (!isset($_GET['id'])) {
    die("Invalid request.");
}

$id = intval($_GET['id']);

// FETCH RESIDENT + ADDRESS
$stmt = $conn->prepare("
    SELECT r.*, a.*
    FROM resident r
    INNER JOIN address a ON r.address_id = a.address_id
    WHERE r.user_id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    die("Resident not found.");
}

renderLayoutStart();
?>

<link rel="stylesheet" href="../assets/css/admin_edit_resident.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin_edit_resident.css') ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
<div class="container">

    <div class="card">
        <h2><i class="fas fa-user-edit"></i> Edit Resident</h2>

        <form method="POST" action="update_resident.php">

            <!-- hidden ids -->
            <input type="hidden" name="user_id" value="<?= $data['user_id'] ?>">
            <input type="hidden" name="address_id" value="<?= $data['address_id'] ?>">

            <!-- =========================
                 PERSONAL INFO
            ========================== -->
            <div class="section-title">Personal Information</div>

            <div class="form-grid">

                <div class="form-group">
                    <label>First Name</label>
                    <input aria-label="First Name" type="text" name="first_name"
                        value="<?= htmlspecialchars($data['first_name']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Middle Name</label>
                    <input aria-label="Middle Name" type="text" name="middle_name"
                        value="<?= htmlspecialchars($data['middle_name']) ?>">
                </div>

                <div class="form-group">
                    <label>Last Name</label>
                    <input aria-label="Last Name" type="text" name="last_name"
                        value="<?= htmlspecialchars($data['last_name']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Suffix</label>
                    <input aria-label="Suffix" type="text" name="suffix"
                        value="<?= htmlspecialchars($data['suffix']) ?>">
                </div>

                <div class="form-group">
                    <label>Sex</label>
                    <select aria-label="Sex" name="sex" required>
                        <option value="Male" <?= $data['sex'] == 'Male' ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= $data['sex'] == 'Female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Birth Date</label>
                    <input aria-label="Birth Date" type="date" name="birth_date"
                        value="<?= $data['birth_date'] ?>" required>
                </div>

                <div class="form-group">
                    <label>Contact No</label>
                    <input aria-label="Contact No" type="text" name="contact_no"
                        value="<?= htmlspecialchars($data['contact_no']) ?>">
                </div>

                <div class="form-group full-width">
                    <label>Employment Status</label>
                    <select aria-label="Employment Status" name="employment_status">
                        <option value="Employed" <?= $data['employment_status'] == 'Employed' ? 'selected' : '' ?>>Employed</option>
                        <option value="Unemployed" <?= $data['employment_status'] == 'Unemployed' ? 'selected' : '' ?>>Unemployed</option>
                        <option value="Self-employed" <?= $data['employment_status'] == 'Self-employed' ? 'selected' : '' ?>>Self-employed</option>
                    </select>
                </div>

            </div>

            <!-- =========================
                 ADDRESS INFO
            ========================== -->
            <div class="section-title">Address Information</div>

            <div class="form-grid">

                <div class="form-group">
                    <label>House No</label>
                    <input aria-label="House No" type="text" name="house_no"
                        value="<?= htmlspecialchars($data['house_no']) ?>">
                </div>

                <div class="form-group">
                    <label>Street</label>
                    <input aria-label="Street" type="text" name="street"
                        value="<?= htmlspecialchars($data['street']) ?>">
                </div>

                <div class="form-group">
                    <label>Purok</label>
                    <input aria-label="Purok" type="text" name="purok"
                        value="<?= htmlspecialchars($data['purok']) ?>">
                </div>

                <div class="form-group">
                    <label>Barangay</label>
                    <input aria-label="Barangay" type="text" name="barangay"
                        value="<?= htmlspecialchars($data['barangay']) ?>">
                </div>

                <div class="form-group">
                    <label>City</label>
                    <input aria-label="City" type="text" name="city"
                        value="<?= htmlspecialchars($data['city']) ?>">
                </div>

                <div class="form-group">
                    <label>Province</label>
                    <input aria-label="Province" type="text" name="province"
                        value="<?= htmlspecialchars($data['province']) ?>">
                </div>

                <div class="form-group full-width">
                    <label>Country</label>
                    <input aria-label="Country" type="text" name="country"
                        value="<?= htmlspecialchars($data['country']) ?>">
                </div>

            </div>

            <!-- =========================
                 ACTION BUTTONS
            ========================== -->
            <div class="button-group">

                <button type="submit" class="btn-save">
                    <i class="fas fa-save"></i> Save Changes
                </button>

                <a href="residents.php" class="btn-cancel">
                    Cancel
                </a>

            </div>

        </form>
    </div>
</div>

<?php renderLayoutEnd(); ?>

