<?php
session_start();
include '../config/db.php';
include '../auth/check_session.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Resident') {
    exit("Unauthorized");
}

$user_id = (int) $_SESSION['user_id'];

// FETCH RESIDENT PROFILE
$stmt = $conn->prepare("
    SELECT 
        CONCAT(r.first_name, ' ', IFNULL(CONCAT(r.middle_name, ' '), ''), r.last_name, IFNULL(CONCAT(' ', r.suffix), '')) AS full_name,
        r.sex,
        r.birth_date,
        r.civil_status,
        r.contact_no,
        r.employment_status,
        r.education,
        a.house_no,
        a.street,
        a.purok,
        a.barangay,
        a.city,
        a.province,
        a.region
    FROM resident r
    LEFT JOIN address a ON r.address_id = a.address_id
    WHERE r.user_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    exit("Profile not found.");
}

// HEADER FOR CSV DOWNLOAD
$filename = "my_profile_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM for Excel

// COLUMN HEADERS
fputcsv($output, ['Full Name', 'Sex', 'Birth Date', 'Civil Status', 'Contact No', 'Employment Status', 'Education', 'House No', 'Street', 'Purok', 'Barangay', 'City', 'Province', 'Region']);

// DATA ROW
fputcsv($output, [
    $data['full_name'],
    $data['sex'],
    $data['birth_date'],
    $data['civil_status'],
    $data['contact_no'],
    $data['employment_status'],
    $data['education'],
    $data['house_no'],
    $data['street'],
    $data['purok'],
    $data['barangay'],
    $data['city'],
    $data['province'],
    $data['region']
]);

fclose($output);
exit();
