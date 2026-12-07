<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");

// CSRF VALIDATION (the delete links in view.php already pass the token)
if (!isset($_GET['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string) $_GET['csrf_token'])) {
    die("Invalid CSRF token.");
}

// VALIDATE IDs
if (!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_GET['evaluation_id']) || !is_numeric($_GET['evaluation_id'])) {
    die("Invalid request.");
}

$id = (int)$_GET['id'];
$evaluation_id = (int)$_GET['evaluation_id'];

// PREPARED STATEMENT
$stmt = $conn->prepare("DELETE FROM evaluation_skill WHERE eval_skill_id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    header("Location: view.php?id=$evaluation_id&success=deleted");
} else {
    die("Error deleting record: " . $conn->error);
}

$stmt->close();
$conn->close();
exit();
?>