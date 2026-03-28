<?php
require_once '../../includes/auth_check.php';
// require_admin();
require_once '../../config/config.php';

$po_id = $_GET['id'] ?? 0;
$stmt = $conn->prepare("UPDATE purchase_orders SET status='Approved' WHERE po_id=?");
$stmt->bind_param("i", $po_id);
$stmt->execute();
$_SESSION['flash_success'] = "PO approved successfully.";
header("Location: list_po.php");
exit;
