<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
include_once __DIR__ . '/../../includes/sidebar_ar.php';
include_once __DIR__ . '/../../includes/header.php';

/* ===== FETCH ACTIVE BAD DEBTS WITH REMAINING AMOUNT ===== */
$sql = "
SELECT 
    bd.bad_debt_id,
    ci.invoice_number,
    c.client_name,
    (ci.total_amount - COALESCE(p.total_paid,0)) AS remaining_amount,
    bd.date_marked AS marked_date
FROM bad_debts bd
JOIN customer_invoices ci ON ci.invoice_id = bd.invoice_id
JOIN clients c ON c.client_id = ci.client_id
LEFT JOIN (
    SELECT invoice_id, SUM(amount) AS total_paid
    FROM customer_payments
    GROUP BY invoice_id
) p ON p.invoice_id = ci.invoice_id
WHERE bd.status='Marked' 
  AND (ci.total_amount - COALESCE(p.total_paid,0)) > 0  -- Only unpaid amounts
ORDER BY bd.date_marked DESC
";

$res = mysqli_query($conn, $sql);
if (!$res) {
    die("SQL Error: " . mysqli_error($conn));
}
?>

<div class="content-wrapper">
    <div class="container-fluid px-4">
        <h1 class="mt-4">Bad Debts List</h1>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">Invoice marked as Bad Debt successfully</div>
        <?php endif; ?>

        <div class="card mt-3">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead class="table-dark text-center">
                            <tr>
                                <th>Invoice No</th>
                                <th>Customer</th>
                                <th>Remaining Bad Debt</th>
                                <th>Marked Date</th>
                            </tr>
                        </thead>
                        <tbody class="text-center">
                        <?php if(mysqli_num_rows($res) > 0): ?>
                            <?php while ($r = mysqli_fetch_assoc($res)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['invoice_number']) ?></td>
                                    <td><?= htmlspecialchars($r['client_name']) ?></td>
                                    <td class="text-end"><?= number_format($r['remaining_amount'], 2) ?></td>
                                    <td><?= htmlspecialchars($r['marked_date']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center text-muted">No active bad debts found.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
