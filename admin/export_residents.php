<?php
$allowed_roles = ['Admin'];
include '../auth/check_session.php';
include '../config/db.php';

function clean($data) {
    return trim($data);
}

// INPUTS
$search     = clean($_GET['search'] ?? '');
$barangay   = clean($_GET['barangay'] ?? '');
$purok      = clean($_GET['purok'] ?? '');
$city       = clean($_GET['city'] ?? '');
$employment = clean($_GET['employment'] ?? '');
$age        = clean($_GET['age'] ?? '');

$filterSql = "";
$params = [];
$types = "";

// FILTERS (Logic same as residents.php)
if ($search) {
    $filterSql .= " AND (CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name, r.suffix) LIKE ? OR r.contact_no LIKE ?)";
    $s = "%$search%";
    $params[] = $s; $params[] = $s; $types .= "ss";
}
if ($barangay) {
    $filterSql .= " AND a.barangay LIKE ?";
    $params[] = "%$barangay%"; $types .= "s";
}
if ($purok) {
    $filterSql .= " AND a.purok LIKE ?";
    $params[] = "%$purok%"; $types .= "s";
}
if ($city) {
    $filterSql .= " AND a.city LIKE ?";
    $params[] = "%$city%"; $types .= "s";
}
if ($employment) {
    $filterSql .= " AND r.employment_status LIKE ?";
    $params[] = "%$employment%"; $types .= "s";
}
if ($age) {
    $filterSql .= " AND TIMESTAMPDIFF(YEAR, r.birth_date, CURDATE()) = ?";
    $params[] = (int)$age; $types .= "i";
}

// MAIN QUERY
$sql = "SELECT 
        r.user_id,
        CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name, r.suffix) AS full_name,
        r.sex,
        TIMESTAMPDIFF(YEAR, r.birth_date, CURDATE()) AS age,
        r.contact_no,
        r.employment_status,
        r.civil_status,
        r.education,
        a.house_no,
        a.street,
        a.purok,
        a.barangay,
        a.city,
        a.province
        FROM resident r
        JOIN address a ON r.address_id = a.address_id
        WHERE 1=1 $filterSql
        ORDER BY r.last_name ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// HEADER FOR CSV DOWNLOAD
$filename = "residents_list_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM for Excel

// COLUMN HEADERS
fputcsv($output, ['ID', 'Full Name', 'Sex', 'Age', 'Contact No', 'Employment Status', 'Civil Status', 'Education', 'House No', 'Street', 'Purok', 'Barangay', 'City', 'Province']);

// DATA ROWS
while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        $row['user_id'],
        $row['full_name'],
        $row['sex'],
        $row['age'],
        $row['contact_no'],
        $row['employment_status'],
        $row['civil_status'],
        $row['education'],
        $row['house_no'],
        $row['street'],
        $row['purok'],
        $row['barangay'],
        $row['city'],
        $row['province']
    ]);
}

fclose($output);
exit();
