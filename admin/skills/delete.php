<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");

// CSRF VALIDATION (this is a state-changing request)
if (!isset($_GET['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string) $_GET['csrf_token'])) {
    die("Invalid CSRF token.");
}

// VALIDATE ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid request.");
}

$id = (int) $_GET['id'];

// Soft delete: the skills table carries an `is_deleted` flag because
// resident_skill / evaluation_skill rows still reference this skill.
$stmt = $conn->prepare("UPDATE skills SET is_deleted = 1 WHERE skill_id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    header("Location: index.php?status=deleted");
    exit();
}

error_log("Skill delete failed for id $id: " . $stmt->error);
$_SESSION['error'] = "Unable to delete this skill right now.";
header("Location: index.php");
exit();