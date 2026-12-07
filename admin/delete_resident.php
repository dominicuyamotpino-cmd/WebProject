<?php
$allowed_roles = ['Admin'];
include '../auth/check_session.php';
include '../config/db.php';

// CSRF VALIDATION
if (!isset($_GET['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string) $_GET['csrf_token'])) {
    die("Invalid CSRF token.");
}

// VALIDATE ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid request.");
}

$id = (int) $_GET['id'];

$conn->begin_transaction();

try {
    $stmt = $conn->prepare("SELECT resident_id, address_id FROM resident WHERE user_id = ? LIMIT 1");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        throw new RuntimeException("Resident not found.");
    }

    $resident_id = (int) $row['resident_id'];
    $address_id  = (int) $row['address_id'];

    // Child rows must be removed first: foreign keys would otherwise abort the
    // resident delete and leave the account half-deleted while reporting success.
    $childDeletes = [
        "DELETE FROM evaluation_skill WHERE evaluation_id IN (SELECT evaluation_id FROM evaluation WHERE resident_id = ?)",
        "DELETE FROM evaluation WHERE resident_id = ?",
        "DELETE FROM resident_skill WHERE resident_id = ?",
        "DELETE FROM training_assignment WHERE resident_id = ?",
        "DELETE FROM notification WHERE resident_id = ?",
    ];

    foreach ($childDeletes as $sql) {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException($conn->error);
        }
        $stmt->bind_param("i", $resident_id);
        if (!$stmt->execute()) {
            throw new RuntimeException($stmt->error);
        }
        $stmt->close();
    }

    foreach ([["DELETE FROM resident WHERE user_id = ?", $id], ["DELETE FROM address WHERE address_id = ?", $address_id], ["DELETE FROM user WHERE user_id = ?", $id]] as [$sql, $param]) {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException($conn->error);
        }
        $stmt->bind_param("i", $param);
        if (!$stmt->execute()) {
            throw new RuntimeException($stmt->error);
        }
        $stmt->close();
    }

    $conn->commit();

    header("Location: residents.php?success=deleted");
    exit();
} catch (Throwable $e) {
    $conn->rollback();
    error_log("Delete resident failed for user_id $id: " . $e->getMessage());
    $_SESSION['error'] = "Unable to delete this resident right now.";
    header("Location: residents.php");
    exit();
}
