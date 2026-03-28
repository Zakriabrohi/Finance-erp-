<?php
ob_start();
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

// Fetch vouchers with supplier and PO linked
$q = $conn->query("
    SELECT v.*, s.supplier_name, p.po_number
    FROM payment_vouchers v
    LEFT JOIN suppliers s ON v.supplier_id = s.supplier_id
    LEFT JOIN purchase_orders p ON v.po_id = p.po_id
    ORDER BY v.voucher_id DESC
");
$vouchers = $q ? $q->fetch_all(MYSQLI_ASSOC) : [];

require_once '../../includes/header.php';
require_once '../../includes/sidebar_ap.php';
?>

<style>
.content-wrapper {
    margin-left: 240px; /* Sidebar width */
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
        <h2>💰 Payment Vouchers</h2>
        <a href="add_voucher.php" class="btn btn-primary">➕ Add New Voucher</a>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-primary text-center">
                    <tr>
                        <th>Voucher No</th>
                        <th>Supplier</th>
                        <th>PO No</th>
                        <th>Payment Date</th>
                        <th>Due Date</th>
                        <!-- <th>Amount</th> -->
                        <th>Method</th>
                        <th>Status</th>
                        <th>Paid</th>
                        <th>Remaining</th>
                        <th>description</th>
                        <th>remark</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($vouchers)): ?>
                        <?php foreach ($vouchers as $v): ?>
                            <tr class="text-center">
                                <td><?= htmlspecialchars($v['voucher_number']) ?></td>
                                <td><?= htmlspecialchars($v['supplier_name']) ?></td>
                                <td><?= htmlspecialchars($v['po_number']) ?></td>
                                <td><?= $v['payment_date'] ?></td>
                                <td><?= $v['due_date'] ?></td>
                                <!-- <td class="text-end"><?= number_format($v['amount'], 2) ?></td> -->
                                <td><?= htmlspecialchars($v['payment_method']) ?></td>
                                <td><?= htmlspecialchars($v['status']) ?></td>
                                <td class="text-end"><?= number_format($v['paid_amount'] ?? 0, 2) ?></td>
                                <td class="text-end"><?= number_format($v['remaining_amount'] ?? $v['amount'], 2) ?></td>
                                <td><?= htmlspecialchars($v['description']) ?></td>
                                <td><?= htmlspecialchars($v['remark']) ?></td>

                                <td> 
                                    <a class="btn btn-sm btn-warning" href="view_voucher.php?id=<?= $v['voucher_id'] ?>">View</a>
                                    <!-- <a class="btn btn-sm btn-warning" href="edit_voucher.php?id=<?= $v['voucher_id'] ?>">Edit</a> -->
                                    
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="12" class="text-center">No records found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
ob_end_flush();
?>
