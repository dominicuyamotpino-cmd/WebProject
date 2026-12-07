<?php
$allowed_roles = ['Admin'];
include(__DIR__ . '/../../auth/check_session.php');
include("../../config/db.php");

// CSRF VALIDATION (the delete links in index.php already pass the token)
if (!isset($_GET['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string) $_GET['csrf_token'])) {
    die("Invalid CSRF token.");
}

$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int) $_GET['id'] : null;

if ($id) {
    $stmt = $conn->prepare("DELETE FROM skill_category WHERE category_id = ?");
    $stmt->bind_param("i", $id);

    if (!$stmt->execute()) {
        // Most likely a foreign key still points at this category.
        error_log("Skill category delete failed for id $id: " . $stmt->error);
        $_SESSION['error'] = "This category is still used by skills or training programs, so it cannot be deleted.";
        header("Location: index.php");
        exit();
    }

    $stmt->close();
}

header("Location: index.php?success=deleted");
exit();