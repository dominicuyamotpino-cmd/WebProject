<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");

// CSRF VALIDATION (the delete links in index.php already pass the token)
if (!isset($_GET['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string) $_GET['csrf_token'])) {
    die("Invalid CSRF token.");
}

// VALIDATE ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid request.");
}

$id = (int) $_GET['id'];

$stmt = $conn->prepare("DELETE FROM barangay_official WHERE official_id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    header("Location: index.php?status=deleted");
    exit();
}

error_log("Barangay official delete failed for id $id: " . $stmt->error);
$_SESSION['error'] = "Unable to delete this official right now.";
header("Location: index.php");
exit();