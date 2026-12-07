<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");

// SEARCH INPUT
$search = trim($_GET['search'] ?? '');

// BASE QUERY
$sql = "
    SELECT 
        bo.official_id,
        bo.first_name,
        bo.middle_name,
        bo.last_name,
        bo.suffix,
        bo.position,
        bo.contact_no,
        bo.term_start,
        bo.term_end,
        a.barangay,
        a.city,
        a.province
    FROM barangay_official bo
    LEFT JOIN address a ON bo.address_id = a.address_id
    WHERE 1=1
";

$params = [];
$types = "";

if ($search !== '') {
    $sql .= " AND (
        bo.first_name LIKE ? OR
        bo.middle_name LIKE ? OR
        bo.last_name LIKE ? OR
        bo.position LIKE ? OR
        a.barangay LIKE ? OR
        a.city LIKE ?
    )";
    $like = "%$search%";
    for ($i = 0; $i < 6; $i++) {
        $params[] = $like;
        $types .= "s";
    }
}

$sql .= " ORDER BY bo.official_id DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// HEADER FOR CSV DOWNLOAD
$filename = "barangay_officials_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM for Excel

// COLUMN HEADERS
fputcsv($output, ['Full Name', 'Position', 'Contact No', 'Barangay', 'City', 'Province', 'Term Start', 'Term End']);

// DATA ROWS
while ($row = $result->fetch_assoc()) {
    $full_name = trim(implode(' ', array_filter([$row['first_name'], $row['middle_name'], $row['last_name'], $row['suffix']])));
    
    fputcsv($output, [
        $full_name,
        $row['position'],
        $row['contact_no'],
        $row['barangay'],
        $row['city'],
        $row['province'],
        !empty($row['term_start']) ? date("M d, Y", strtotime($row['term_start'])) : 'N/A',
        !empty($row['term_end']) ? date("M d, Y", strtotime($row['term_end'])) : 'N/A'
    ]);
}

fclose($output);
exit();

