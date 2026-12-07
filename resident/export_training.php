<?php
session_start();
include("../config/db.php");

if (!isset($_SESSION['user_id'])) {
    exit("Unauthorized");
}

// FILTER LOGIC
$search   = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$provider = $_GET['provider'] ?? '';
$location = $_GET['location'] ?? '';

$sql = "SELECT tp.*, sc.category_name FROM training_program tp 
        LEFT JOIN skill_category sc ON tp.category_id = sc.category_id WHERE 1=1";

$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (tp.title LIKE ? OR tp.provider LIKE ? OR tp.location LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "sss";
}
if (!empty($category)) {
    $sql .= " AND tp.category_id = ?";
    $params[] = $category;
    $types .= "i";
}
if (!empty($provider)) {
    $sql .= " AND tp.provider = ?";
    $params[] = $provider;
    $types .= "s";
}
if (!empty($location)) {
    $sql .= " AND tp.location = ?";
    $params[] = $location;
    $types .= "s";
}

$sql .= " ORDER BY tp.schedule DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// HEADER FOR CSV DOWNLOAD
$filename = "available_training_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM for Excel

// COLUMN HEADERS
fputcsv($output, ['Program Title', 'Category', 'Provider', 'Schedule', 'Location', 'Slots Available', 'Description']);

// DATA ROWS
while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        $row['title'],
        $row['category_name'] ?? 'General',
        $row['provider'],
        !empty($row['schedule']) ? date("M d, Y h:i A", strtotime($row['schedule'])) : 'N/A',
        $row['location'],
        $row['slots'],
        $row['description']
    ]);
}

fclose($output);
exit();
