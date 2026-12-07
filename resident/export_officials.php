<?php
session_start();
include("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Resident') {
    exit("Unauthorized");
}

$sql = "
    SELECT 
        bo.first_name, bo.middle_name, bo.last_name, bo.suffix,
        bo.position, bo.contact_no, bo.term_start, bo.term_end,
        a.barangay, a.city
    FROM barangay_official bo
    LEFT JOIN address a ON bo.address_id = a.address_id
    ORDER BY 
        CASE 
            WHEN bo.position = 'Punong Barangay' THEN 1
            WHEN bo.position = 'Barangay Kagawad' THEN 2
            WHEN bo.position = 'SK Chairperson' THEN 3
            WHEN bo.position = 'Secretary' THEN 4
            WHEN bo.position = 'Treasurer' THEN 5
            ELSE 6
        END, bo.last_name ASC
";

$stmt = $conn->prepare($sql);
$stmt->execute();
$result = $stmt->get_result();

// HEADER FOR CSV DOWNLOAD
$filename = "barangay_officials_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM for Excel

// COLUMN HEADERS
fputcsv($output, ['Full Name', 'Position', 'Contact No', 'Term Start', 'Term End', 'Barangay', 'City']);

// DATA ROWS
while ($row = $result->fetch_assoc()) {
    $mi = !empty($row['middle_name']) ? strtoupper(substr($row['middle_name'], 0, 1)) . '. ' : '';
    $fullName = $row['first_name'] . ' ' . $mi . $row['last_name'] . ($row['suffix'] ? ' ' . $row['suffix'] : '');
    
    fputcsv($output, [
        $fullName,
        $row['position'],
        $row['contact_no'] ?: 'N/A',
        $row['term_start'],
        $row['term_end'],
        $row['barangay'],
        $row['city']
    ]);
}

fclose($output);
exit();
