<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/profile_errors.log');

$allowed_roles = ['Resident'];
include(__DIR__ . '/../auth/check_session.php');
include '../config/db.php';

// CSRF VALIDATION
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: complete_profile.php");
    exit();
}

if (!validateCsrf($_POST['csrf_token'] ?? '')) {
    $_SESSION['error'] = "Invalid security token. Please refresh and try again.";
    header("Location: complete_profile.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// CHECK IF PROFILE ALREADY EXISTS
$checkStmt = $conn->prepare("SELECT resident_id FROM resident WHERE user_id = ? LIMIT 1");
if (!$checkStmt) {
    error_log("Profile check prepare failed: " . $conn->error);
    die("Database error. Please contact support.");
}

$checkStmt->bind_param("i", $user_id);
$checkStmt->execute();
$existing = $checkStmt->get_result();

if ($existing->num_rows > 0) {
    $_SESSION['info'] = "Your profile is already complete.";
    header("Location: dashboard.php");
    exit();
}
$checkStmt->close();

// SANITIZATION HELPER
function clean($data) {
    if ($data === null || $data === '') return null;
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// VALIDATE REQUIRED FIELDS
$required = [
    'first_name', 'last_name', 'sex', 'birth_date', 
    'civil_status', 'contact_no', 'employment_status', 'education',
    'purok', 'barangay', 'city', 'province', 'region'
];

$errors = [];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        $errors[] = "Missing required field: " . str_replace('_', ' ', $field);
    }
}

if (!empty($errors)) {
    $_SESSION['error'] = implode(', ', $errors);
    header("Location: complete_profile.php");
    exit();
}

// DATA COLLECTION & SANITIZATION
$first_name        = clean($_POST['first_name']);
$middle_name       = clean($_POST['middle_name']);
$last_name         = clean($_POST['last_name']);
$suffix            = clean($_POST['suffix']);
$sex               = clean($_POST['sex']);
$birth_date        = clean($_POST['birth_date']);
$civil_status      = clean($_POST['civil_status']);
$contact_no        = clean($_POST['contact_no']);
$employment_status = clean($_POST['employment_status']);
$education         = clean($_POST['education']);

$house_no          = clean($_POST['house_no']);
$street            = clean($_POST['street']);
$purok             = clean($_POST['purok']);
$barangay          = clean($_POST['barangay']);
$city              = clean($_POST['city']);
$province          = clean($_POST['province']);
$region            = clean($_POST['region']);
$country           = "Philippines";

// ADDITIONAL VALIDATION
// Birth date must be in the past
if (strtotime($birth_date) >= time()) {
    $_SESSION['error'] = "Birth date must be in the past.";
    header("Location: complete_profile.php");
    exit();
}

// Contact number format validation (relaxed - just check it's not empty)
if (strlen($contact_no) < 10) {
    $_SESSION['error'] = "Contact number must be at least 10 digits.";
    header("Location: complete_profile.php");
    exit();
}

// DATABASE TRANSACTION
$conn->begin_transaction();

try {
    // 1. INSERT ADDRESS
    $addr_stmt = $conn->prepare("
        INSERT INTO address (house_no, street, purok, barangay, city, province, region, country)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    if (!$addr_stmt) {
        throw new Exception("Address prepare failed: " . $conn->error);
    }
    
    $addr_stmt->bind_param("ssssssss", 
        $house_no, $street, $purok, $barangay, 
        $city, $province, $region, $country
    );
    
    if (!$addr_stmt->execute()) {
        throw new Exception("Address insert failed: " . $addr_stmt->error);
    }
    
    $address_id = $conn->insert_id;
    $addr_stmt->close();

    if (!$address_id || $address_id == 0) {
        throw new Exception("Failed to get valid address ID: " . $address_id);
    }

    // 2. INSERT RESIDENT
    $res_stmt = $conn->prepare("
        INSERT INTO resident (
            user_id, address_id, first_name, middle_name, last_name, suffix, 
            sex, birth_date, civil_status, contact_no, employment_status, education
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    if (!$res_stmt) {
        throw new Exception("Resident prepare failed: " . $conn->error);
    }
    
    $res_stmt->bind_param(
        "iissssssssss",
        $user_id, $address_id, $first_name, $middle_name, $last_name, $suffix,
        $sex, $birth_date, $civil_status, $contact_no, $employment_status, $education
    );

    if (!$res_stmt->execute()) {
        throw new Exception("Resident insert failed: " . $res_stmt->error);
    }
    
    $resident_id = $conn->insert_id;
    $res_stmt->close();

    if (!$resident_id || $resident_id == 0) {
        throw new Exception("Failed to get valid resident ID: " . $resident_id);
    }

    // COMMIT TRANSACTION
    $conn->commit();

    // SUCCESS - Redirect to dashboard
    $_SESSION['success'] = "Profile completed successfully! Welcome to SkillLink.";
    header("Location: dashboard.php?profile=success");
    exit();

} catch (Exception $e) {
    // ROLLBACK ON ERROR
    $conn->rollback();
    
    // Log detailed error
    error_log("Profile save failed for user_id $user_id: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    // Show generic error to user (don't expose internals)
    $_SESSION['error'] = "Unable to save profile: " . $e->getMessage() . " Please try again or contact support.";
    header("Location: complete_profile.php");
    exit();
}
?>
