<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
include_once __DIR__ . '/../../includes/sidebar_ar.php';
include_once __DIR__ . '/../../includes/header.php';

$TABLE_AR_INVOICES = 'customer_invoices';
$TABLE_AR_PAYMENTS = 'customer_payments';
$TABLE_CUSTOMERS   = 'clients';

/* ===== AGING BUCKETS ===== */
$AGING_BUCKETS = [
    'Current (0-30)' => [0, 30],
    '31-60'         => [31, 60],
    '61-90'         => [61, 90],
    '90+'           => [91, 10000]
];

$reference_date = date('Y-m-d');

/* ===== FETCH AR DATA ===== */
$sql = "
SELECT 
    ci.invoice_id,
    ci.invoice_number,
    ci.client_id,
    c.client_name,
    ci.invoice_date,
    ci.due_date,
    ci.total_amount,
    IFNULL(p.total_paid, 0) AS total_paid,
    (ci.total_amount - IFNULL(p.total_paid, 0)) AS remaining_amount,
    DATEDIFF('{$reference_date}', ci.invoice_date) AS aging_days,
    DATEDIFF('{$reference_date}', ci.due_date) AS days_past_due,
    ci.status,
    bd.status AS bd_status
FROM {$TABLE_AR_INVOICES} ci
LEFT JOIN {$TABLE_CUSTOMERS} c ON c.client_id = ci.client_id
LEFT JOIN (
    SELECT invoice_id, SUM(amount) AS total_paid
    FROM {$TABLE_AR_PAYMENTS}
    GROUP BY invoice_id
) p ON p.invoice_id = ci.invoice_id
LEFT JOIN bad_debts bd 
ON bd.invoice_id = ci.invoice_id
ORDER BY aging_days DESC
";

$res = mysqli_query($conn, $sql);
if (!$res) {
    die("SQL Error: " . mysqli_error($conn));
}

$rows = [];

while ($r = mysqli_fetch_assoc($res)) {

    // ❌ Skip fully paid invoices (normal or recovered bad debt)
    if ($r['remaining_amount'] <= 0) {
        continue;
    }

    /* ===== AGING BUCKET ===== */
    $ad = (int)$r['aging_days'];
    if ($ad < 0) {
        $bucket = 'Not yet due';
    } else {
        $bucket = 'Unknown';
        foreach ($AGING_BUCKETS as $name => $range) {
            if ($ad >= $range[0] && $ad <= $range[1]) {
                $bucket = $name;
                break;
            }
        }
    }
    $r['bucket'] = $bucket;

    /* ===== OVERDUE LOGIC ===== */
    $days_due   = (int)$r['days_past_due'];
    $remaining  = (float)$r['remaining_amount'];

    if ($days_due > 0 && $remaining > 0) {
        $r['is_overdue'] = true;
        $r['due_alert'] = "⚠️ Overdue by {$days_due} day(s)";
    } else {
        $r['is_overdue'] = false;
        $r['due_alert'] = '';
    }

    // 🔹 Display status
    if ($r['status'] === 'BadDebt' && $remaining <= 0) {
        $r['display_status'] = 'Paid'; // recovered
    } else {
        $r['display_status'] = $r['status'];
    }

    $rows[] = $r;
}
?>

<div class="content-wrapper">
    <div class="container-fluid px-4">
        <div class="d-flex justify-content-end mb-3">
    <a href="list_invoices.php" class="btn btn-secondary">
        ⬅️ Back to Invoices
    </a>
</div>

        <h1 class="mt-4">Accounts Receivable Aging</h1>
        
        <div class="card mt-3">
            <div class="card-header bg-primary text-white">
                AR Aging Report
            </div>
            
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead class="table-dark text-center">
                            <tr>
                                <th>Invoice No</th>
                                <th>Customer</th>
                                <th>Invoice Date</th>
                                <th>Due Date</th>
                                <th>Total Amount</th>
                                <th>Paid Amount</th>
                                <th>Remaining Amount</th>
                                <th>Aging Days</th>
                                <th>Bucket</th>
                                <th>Due Alert</th>
                                <th>Action</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody class="text-center">
                        <?php foreach ($rows as $r): ?>
                            <tr class="<?= $r['is_overdue'] ? 'table-danger' : '' ?>">
                                <td><?= htmlspecialchars($r['invoice_number']) ?></td>
                                <td><?= htmlspecialchars($r['client_name']) ?></td>
                                <td><?= htmlspecialchars($r['invoice_date']) ?></td>
                                <td><?= htmlspecialchars($r['due_date']) ?></td>
                                <td class="text-end"><?= number_format($r['total_amount'], 2) ?></td>
                                <td class="text-end"><?= number_format($r['total_paid'], 2) ?></td>
                                <td class="text-end"><?= number_format($r['remaining_amount'], 2) ?></td>
                                <td><?= $r['aging_days'] ?></td>
                                <td><?= $r['bucket'] ?></td>
                                <td><?= $r['due_alert'] ?></td>
                                
                                <!-- 🔹 MARK BAD DEBT BUTTON -->
                                <td>
                                <?php 
                                if ($r['is_overdue'] && $r['remaining_amount'] > 0 && $r['display_status'] != 'Paid' && $r['display_status'] != 'BadDebt'): ?>
                                    <form method="post" action="../bad_debts/mark_bad_debt_action.php">
                                        <input type="hidden" name="invoice_id" value="<?= $r['invoice_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Mark as Bad Debt</button>
                                    </form>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                                </td>

                                <!-- 🔹 STATUS -->
                                <td>
                                    <span class="badge <?= $r['display_status'] === 'Paid' ? 'bg-success' : ($r['display_status']==='BadDebt' ? 'bg-danger' : 'bg-warning') ?>">
                                        <?= htmlspecialchars($r['display_status']) ?>
                                    </span>
                                </td>

                            </tr>
                        <?php endforeach; ?>
                        </tbody>

                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
