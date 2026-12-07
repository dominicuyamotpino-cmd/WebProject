<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");

// FILTER INPUTS
$search  = $_GET['search'] ?? '';
$status  = $_GET['status'] ?? '';
$program = $_GET['program'] ?? '';

// BASE QUERY
$sql = "
SELECT 
    ta.assignment_id,
    ta.status,
    ta.date_assigned,
    CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name, r.suffix) AS full_name,
    r.birth_date,
    r.sex,
    r.contact_no,
    a.purok,
    a.barangay,
    tp.title AS program_title,
    tp.location
FROM training_assignment ta
INNER JOIN resident r ON ta.resident_id = r.resident_id
LEFT JOIN address a ON r.address_id = a.address_id
INNER JOIN training_program tp ON ta.program_id = tp.program_id
WHERE 1=1
";

$params = [];
$types  = "";

if (!empty($search)) {
    $sql .= " AND (r.first_name LIKE ? OR r.last_name LIKE ? OR tp.title LIKE ?)";
    $like = "%$search%";
    $params = [$like, $like, $like];
    $types .= "sss";
}

if (!empty($status)) {
    $sql .= " AND ta.status = ?";
    $params[] = $status;
    $types .= "s";
}

if (!empty($program)) {
    $sql .= " AND tp.program_id = ?";
    $params[] = $program;
    $types .= "i";
}

$sql .= " ORDER BY full_name ASC, ta.date_assigned DESC";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// HEADER FOR CSV DOWNLOAD
$filename = "training_assignments_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM for Excel

// COLUMN HEADERS
fputcsv($output, ['Resident Name', 'Sex', 'Age', 'Contact No', 'Barangay', 'Purok', 'Training Program', 'Location', 'Status', 'Date Assigned']);

// DATA ROWS
$last_resident = '';

while ($row = $result->fetch_assoc()) {
    $current_resident = $row['full_name'];
    $age = date_diff(date_create($row['birth_date']), date_create('today'))->y;
    
    // Determine what to show to avoid redundancy
    if ($current_resident === $last_resident) {
        $show_name    = '';
        $show_sex     = '';
        $show_age     = '';
        $show_contact = '';
        $show_brgy    = '';
        $show_purok   = '';
    } else {
        $show_name    = $current_resident;
        $show_sex     = $row['sex'];
        $show_age     = $age;
        $show_contact = $row['contact_no'];
        $show_brgy    = $row['barangay'];
        $show_purok   = $row['purok'];
    }

    fputcsv($output, [
        $show_name,
        $show_sex,
        $show_age,
        $show_contact,
        $show_brgy,
        $show_purok,
        $row['program_title'],
        $row['location'],
        $row['status'],
        !empty($row['date_assigned']) ? date("M d, Y h:i A", strtotime($row['date_assigned'])) : 'N/A'
    ]);

    $last_resident = $current_resident;
}

fclose($output);
exit();

