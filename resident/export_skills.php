<?php
session_start();
include("../config/db.php");

if (!isset($_SESSION['user_id'])) {
    exit("Unauthorized");
}

$user_id = $_SESSION['user_id'];

// GET RESIDENT ID & NAME
$stmt = $conn->prepare("SELECT resident_id, first_name, last_name FROM resident WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();

if (!$res) {
    exit("Resident profile not found.");
}

$resident_id = $res['resident_id'];
$full_name = $res['first_name'] . ' ' . $res['last_name'];

$sql = "
    SELECT 
        s.skill_name,
        rs.skill_type,
        sc.category_name
    FROM resident_skill rs
    LEFT JOIN skill_category sc ON rs.category_id = sc.category_id
    LEFT JOIN skills s ON rs.skill_id = s.skill_id
    WHERE rs.resident_id = ?
    AND rs.status = 'Active'
    AND rs.skill_type IN ('Known', 'Lacking')
    ORDER BY rs.skill_type ASC, s.skill_name ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $resident_id);
$stmt->execute();
$result = $stmt->get_result();

// HEADER FOR CSV DOWNLOAD
$filename = "my_skills_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM for Excel

// COLUMN HEADERS
fputcsv($output, ['Resident Name', 'Skill Name', 'Category', 'Status']);

// DATA ROWS
while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        $full_name,
        $row['skill_name'],
        $row['category_name'] ?? 'Uncategorized',
        $row['skill_type']
    ]);
}

fclose($output);
exit();
