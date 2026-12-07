<?php
$allowed_roles = ['Admin'];
include '../auth/check_session.php';
include '../config/db.php';

// NOTE: this file only redirects, so it must not emit any HTML before the
// Location header (doing so broke the redirect after saving a resident).

if ($_SESSION['role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

// VALIDATE INPUT
if (!isset($_POST['user_id'], $_POST['address_id'])) {
    die("Invalid request.");
}

$user_id    = intval($_POST['user_id']);
$address_id = intval($_POST['address_id']);

// HELPER (SANITIZE)
function clean($v) {
    return trim($v ?? '');
}

// RESIDENT DATA (NORMALIZED)
$first_name        = clean($_POST['first_name']);
$middle_name       = clean($_POST['middle_name']) ?: null; // allow NULL
$last_name         = clean($_POST['last_name']);
$suffix            = clean($_POST['suffix']) ?: null;

$sex               = clean($_POST['sex']);
$birth_date        = clean($_POST['birth_date']);
$contact_no        = clean($_POST['contact_no']);
$employment_status = clean($_POST['employment_status']);

/* Basic validation */
if ($first_name === '' || $last_name === '' || $sex === '' || $birth_date === '') {
    die("Required fields are missing.");
}

// ADDRESS DATA
$house_no = clean($_POST['house_no']) ?: null;
$street   = clean($_POST['street']) ?: null;
$purok    = clean($_POST['purok']) ?: null;
$barangay = clean($_POST['barangay']);
$city     = clean($_POST['city']) ?: null;
$province = clean($_POST['province']) ?: null;
$country  = clean($_POST['country']) ?: null;

// TRANSACTION (ATOMIC)
$conn->begin_transaction();

try {
    /* -------------------------
       UPDATE RESIDENT
    ------------------------- */
    $stmt = $conn->prepare("
        UPDATE resident SET
            first_name = ?,
            middle_name = ?,
            last_name = ?,
            suffix = ?,
            sex = ?,
            birth_date = ?,
            contact_no = ?,
            employment_status = ?
        WHERE user_id = ?
    ");

    $stmt->bind_param(
        "ssssssssi",
        $first_name,
        $middle_name,
        $last_name,
        $suffix,
        $sex,
        $birth_date,
        $contact_no,
        $employment_status,
        $user_id
    );

    if (!$stmt->execute()) {
        throw new Exception("Failed to update resident.");
    }

    /* -------------------------
       UPDATE ADDRESS
    ------------------------- */
    $stmt = $conn->prepare("
        UPDATE address SET
            house_no = ?,
            street = ?,
            purok = ?,
            barangay = ?,
            city = ?,
            province = ?,
            country = ?
        WHERE address_id = ?
    ");

    $stmt->bind_param(
        "sssssssi",
        $house_no,
        $street,
        $purok,
        $barangay,
        $city,
        $province,
        $country,
        $address_id
    );

    if (!$stmt->execute()) {
        throw new Exception("Failed to update address.");
    }

    /* -------------------------
       COMMIT
    ------------------------- */
    $conn->commit();

    header("Location: residents.php?updated=1");
    exit();

} catch (Exception $e) {
    $conn->rollback();
    die("Update failed: " . $e->getMessage());
}