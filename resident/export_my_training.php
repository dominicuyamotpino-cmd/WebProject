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

// FILTER INPUTS
$search   = $_GET['search'] ?? '';
$provider = $_GET['provider'] ?? '';
$status   = $_GET['status'] ?? '';

$sql = "
    SELECT 
        tp.title,
        tp.schedule,
        tp.location,
        tp.provider,
        ta.status
    FROM training_assignment ta
    JOIN training_program tp ON ta.program_id = tp.program_id
    WHERE ta.resident_id = ?
";

$params = [$resident_id];
$types = "i";

if (!empty($search)) {
    $sql .= " AND (tp.title LIKE ? OR tp.provider LIKE ? OR tp.location LIKE ?)";
    $searchTerm = "%$search%";
    array_push($params, $searchTerm, $searchTerm, $searchTerm);
    $types .= "sss";
}

if (!empty($provider)) {
    $sql .= " AND tp.provider = ?";
    $params[] = $provider;
    $types .= "s";
}

if (!empty($status)) {
    $sql .= " AND ta.status = ?";
    $params[] = $status;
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
$filename = "my_training_tracker_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM for Excel

// COLUMN HEADERS
fputcsv($output, ['Resident Name', 'Training Program', 'Provider', 'Schedule', 'Location', 'Status']);

// DATA ROWS
while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        $full_name,
        $row['title'],
        $row['provider'],
        !empty($row['schedule']) ? date("M d, Y h:i A", strtotime($row['schedule'])) : 'N/A',
        $row['location'],
        ucfirst($row['status'])
    ]);
}

fclose($output);
exit();

