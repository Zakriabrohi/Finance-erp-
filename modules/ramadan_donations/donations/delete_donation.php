<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';

$id = $_GET['id'] ?? 0;

$delete = $conn->prepare("DELETE FROM donations WHERE donation_id = ?");
$delete->bind_param("i", $id);

if ($delete->execute()) {
    header("Location: donation_list.php");
} else {
    echo "Error: " . $conn->error;
}
