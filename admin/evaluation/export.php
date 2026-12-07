<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");

// GET FILTERS (Same as index.php)
$search      = trim($_GET['search'] ?? '');
$date        = $_GET['date'] ?? '';
$resident_id = isset($_GET['resident_id']) ? (int)$_GET['resident_id'] : 0;

// BASE QUERY - Joining skills to get a full report
$sql = "
SELECT 
    CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name, r.suffix) AS full_name,
    r.contact_no,
    a.barangay,
    e.date_evaluated,
    e.notes,
    sc.category_name,
    es.skill_name,
    es.status
FROM evaluation e
INNER JOIN resident r ON e.resident_id = r.resident_id
LEFT JOIN address a ON r.address_id = a.address_id
LEFT JOIN evaluation_skill es ON e.evaluation_id = es.evaluation_id
LEFT JOIN skill_category sc ON es.category_id = sc.category_id
WHERE 1=1
";

$params = [];
$types  = "";

if ($resident_id > 0) {
    $sql .= " AND e.resident_id = ?";
    $params[] = $resident_id;
    $types .= "i";
}

if (!empty($search)) {
    $sql .= " AND (r.first_name LIKE ? OR r.last_name LIKE ?)";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}

if (!empty($date)) {
    $sql .= " AND e.date_evaluated = ?";
    $params[] = $date;
    $types .= "s";
}

$sql .= " ORDER BY e.date_evaluated DESC, full_name ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// HEADER FOR CSV DOWNLOAD
$filename = "evaluation_records_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

// CREATE FILE POINTER
$output = fopen('php://output', 'w');

// BOM for Excel UTF-8 support
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// COLUMN HEADERS
fputcsv($output, ['Resident Name', 'Contact No', 'Barangay', 'Date Evaluated', 'Category', 'Skill', 'Status', 'Notes']);

// DATA ROWS
$last_name  = '';
$last_date  = '';
$last_notes = '';

while ($row = $result->fetch_assoc()) {
    $current_name  = $row['full_name'];
    $current_date  = !empty($row['date_evaluated']) ? date("M d, Y h:i A", strtotime($row['date_evaluated'])) : 'N/A';
    $current_notes = $row['notes'];

    // Determine what to show to avoid redundancy
    if ($current_name === $last_name) {
        $show_name    = '';
        $show_contact = '';
        $show_brgy    = '';
    } else {
        $show_name    = $current_name;
        $show_contact = $row['contact_no'];
        $show_brgy    = $row['barangay'];
    }
    
    // Only show date and notes if it's a NEW resident OR a different date for the same resident
    if ($current_name === $last_name && $current_date === $last_date) {
        $show_date  = '';
        $show_notes = '';
    } else {
        $show_date  = $current_date;
        $show_notes = $current_notes;
    }

    fputcsv($output, [
        $show_name,
        $show_contact,
        $show_brgy,
        $show_date,
        $row['category_name'] ?? 'N/A',
        $row['skill_name'] ?? 'N/A',
        $row['status'] ?? 'N/A',
        $show_notes
    ]);

    // Update trackers
    $last_name  = $current_name;
    $last_date  = $current_date;
    $last_notes = $current_notes;
}

fclose($output);
exit();

