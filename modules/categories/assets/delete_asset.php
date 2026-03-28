<?php
// delete_asset.php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/auth_check.php';

// Role check
$user_role = $_SESSION['user_role'] ?? '';
if (!in_array($user_role, ['Admin', 'Accountant'])) {
    die("Access Denied");
}

// Get asset ID
$asset_id = intval($_GET['id'] ?? 0);
if ($asset_id <= 0) {
    die("Invalid asset ID");
}

// Delete asset
$stmt = $conn->prepare("DELETE FROM assets WHERE asset_id=?");
$stmt->bind_param("i", $asset_id);
if ($stmt->execute()) {
    header("Location: list_assets.php?msg=asset_deleted");
    exit;
} else {
    die("Delete failed: ".$stmt->error);
}
