<?php
ob_start(); // Output buffering
require_once '../../includes/auth_check.php';
require_once '../../config/config.php';


// Get PO ID
$po_id = (int)($_GET['id'] ?? 0);
if ($po_id <= 0) {
    die("<div class='alert alert-danger'>Invalid Purchase Order ID.</div>");
}

// Fetch PO with supplier name
$stmt = $conn->prepare("
    SELECT po.*, s.supplier_name 
    FROM purchase_orders po
    LEFT JOIN suppliers s ON po.supplier_id = s.supplier_id
    WHERE po.po_id = ?
");
if ($stmt === false) die("Prepare failed: " . $conn->error);

$stmt->bind_param("i", $po_id);
$stmt->execute();
$result = $stmt->get_result();
$po = $result->fetch_assoc();
$stmt->close();

// Include header and sidebar
require_once '../../includes/header.php';
require_once '../../includes/sidebar_ap.php';
?>

<style>
.content-wrapper {
    margin-left: 240px; /* Matches sidebar width */
    padding: 25px;
    font-family: Arial, sans-serif;
    min-height: 100vh;
    transition: all 0.3s ease;
}
.sidebar-collapsed .content-wrapper {
    margin-left: 0;
    padding: 15px;
}
.card {
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.06);
    padding: 20px;
    margin-bottom: 20px;
}
.table th, .table td { vertical-align: middle; }
@media (max-width: 991px) {
    .content-wrapper {
        margin-left: 0 !important;
        padding: 15px !important;
    }
}
</style>

<div class="content-wrapper">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>📄 View Purchase Order: <?= htmlspecialchars($po['po_number'] ?? '') ?></h2>
        <a href="list_po.php" class="btn btn-secondary">Back to List</a>
    </div>

    <div class="card shadow-sm">
        <table class="table table-bordered table-striped mb-0">
            <tr><th>PO Number</th><td><?= htmlspecialchars($po['po_number'] ?? '') ?></td></tr>
            <tr><th>Supplier</th><td><?= htmlspecialchars($po['supplier_name'] ?? '') ?></td></tr>
            <tr><th>Date</th><td><?= htmlspecialchars($po['po_date'] ?? '') ?></td></tr>
            <tr><th>Category</th><td><?= htmlspecialchars($po['category'] ?? '') ?></td></tr>
            <tr><th>Total Estimate</th><td class="text-end"><?= number_format($po['total_estimate'] ?? 0, 2) ?></td></tr>
            <tr><th>Status</th><td><?= htmlspecialchars($po['status'] ?? '') ?></td></tr>
            <tr><th>Created By</th><td><?= htmlspecialchars($po['created_by'] ?? '') ?></td></tr>
        </table>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
ob_end_flush();
?>
