<?php
ob_start();
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

// Only Admin/Accountant can view
if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], ['Admin','Accountant'])) {
    die("Access denied.");
}

// Fetch rejected POs with rejection history using LEFT JOINs
$sql = "
SELECT 
    r.id AS rejection_id,
    po.po_number,
    po.category,
    po.total_estimate,
    po.po_date,
    r.rejected_at,
    u.username AS rejected_by,
    r.rejected_by_role,
    r.comment
FROM po_rejection_history r
LEFT JOIN purchase_orders po ON po.po_id = r.po_id
LEFT JOIN users u ON u.user_id = r.rejected_by
ORDER BY r.rejected_at DESC
";

$res = $conn->query($sql);

if (!$res) {
    die("Database query failed: " . $conn->error);
}

$rejected_pos = $res->fetch_all(MYSQLI_ASSOC);

require_once '../../includes/header.php';
require_once '../../includes/sidebar_ap.php';
?>

<div class="content-wrapper" style="margin-left:240px; padding:25px; font-family:Arial, sans-serif;">
    <h2>❌ Rejected Purchase Orders</h2>

    <div class="table-responsive table-card shadow-sm p-3 mt-3">
        <table class="table table-bordered table-hover">
            <thead class="table-dark text-center">
                <tr>
                    <th>PO Number</th>
                    <th>Category</th>
                    <th>Total Amount</th>
                    <th>PO Date</th>
                    <th>Rejected By</th>
                    <th>Role</th>
                    <th>Rejected At</th>
                    <th>Comment</th>
                </tr>
            </thead>
            <tbody class="text-center">
                <?php if (count($rejected_pos) > 0): ?>
                    <?php foreach ($rejected_pos as $po): ?>
                    <tr>
                        <td><?= htmlspecialchars($po['po_number'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($po['category'] ?? 'N/A') ?></td>
                        <td class="text-end"><?= isset($po['total_estimate']) ? number_format($po['total_estimate'], 2) : '0.00' ?></td>
                        <td><?= htmlspecialchars($po['po_date'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($po['rejected_by'] ?? 'Unknown') ?></td>
                        <td><?= htmlspecialchars($po['rejected_by_role'] ?? 'Unknown') ?></td>
                        <td><?= htmlspecialchars($po['rejected_at'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($po['comment'] ?? '-') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8">No rejected purchase orders found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.table-card { background:#fff; border-radius:10px; margin-bottom:20px; }
@media(max-width:991px){ 
    .content-wrapper { margin-left:0!important; padding:15px!important; } 
}
</style>

<?php
require_once '../../includes/footer.php';
ob_end_flush();
?>
