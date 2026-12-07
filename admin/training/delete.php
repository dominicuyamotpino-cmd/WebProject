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

$stmt = $conn->prepare("DELETE FROM training_program WHERE program_id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    header("Location: index.php?status=deleted");
    exit();
}

// Foreign keys (training_assignment) still reference this program.
error_log("Training program delete failed for id $id: " . $stmt->error);
$_SESSION['error'] = "This program still has residents assigned to it, so it cannot be deleted.";
header("Location: index.php");
exit();