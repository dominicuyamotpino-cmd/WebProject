<?php
session_start();
include("../config/db.php");

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header("Location: notifications.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$notif_id = (int)$_GET['id'];

// 1. Get the resident_id associated with this user
$stmt = $conn->prepare("SELECT resident_id FROM resident WHERE user_id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$resident = $stmt->get_result()->fetch_assoc();

if (!$resident) {
    header("Location: notifications.php?status=error");
    exit();
}

$resident_id = $resident['resident_id'];

// 2. Delete only if it belongs to this resident
// This prevents users from deleting notifications by guessing IDs in the URL.
$del = $conn->prepare("DELETE FROM notification WHERE notification_id = ? AND resident_id = ?");
$del->bind_param("ii", $notif_id, $resident_id);

if ($del->execute() && $del->affected_rows > 0) {
    // Redirect back to the PLURAL filename as seen in your structure
    header("Location: notifications.php?status=deleted");
} else {
    header("Location: notifications.php?status=notfound");
}
exit();