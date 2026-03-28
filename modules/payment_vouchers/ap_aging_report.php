<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
include_once __DIR__ . '/../../includes/sidebar_ap.php';
include_once __DIR__ . '/../../includes/header.php';

$TABLE_AP_BILLS = 'payment_vouchers';
$TABLE_SUPPLIERS = 'suppliers';

/* ===== AGING BUCKETS ===== */
$AGING_BUCKETS = [
    'Current (0-30)' => [0,30],
    '31-60' => [31,60],
    '61-90' => [61,90],
    '90+'   => [91, 10000]
];

$reference_date = date('Y-m-d');

/* ===== FETCH AP DATA ===== */
$sql = "
SELECT 
    pv.voucher_id,
    pv.voucher_number,
    pv.supplier_id,
    s.supplier_name,
    pv.payment_date,
    pv.due_date,
    pv.amount AS total_amount,
    pv.paid_amount,
    pv.remaining_amount AS remaining_amount,
    DATEDIFF('{$reference_date}', pv.payment_date) AS aging_days,
    DATEDIFF('{$reference_date}', pv.due_date) AS days_past_due,
    pv.status
FROM {$TABLE_AP_BILLS} pv
LEFT JOIN {$TABLE_SUPPLIERS} s 
    ON s.supplier_id = pv.supplier_id
ORDER BY aging_days DESC
";

$res = mysqli_query($conn, $sql);
if (!$res) {
    die("SQL Error: " . mysqli_error($conn));
}

$rows = [];
while ($r = mysqli_fetch_assoc($res)) {

    /* ===== AGING BUCKET ===== */
    $ad = (int)$r['aging_days'];
    if ($ad < 0) {
        $bucket = "Not yet due";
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

    /* ===== OVERDUE LOGIC (FIXED) ===== */
    $days_due        = (int)$r['days_past_due'];
    $remaining       = (float)$r['remaining_amount'];
    $status          = trim($r['status']);

    if ($days_due > 0 && $remaining > 0 && $status !== 'Paid') {
        $r['is_overdue'] = true;
        $r['due_alert'] = "⚠️ Overdue by {$days_due} day(s)";
    } else {
        $r['is_overdue'] = false;
        $r['due_alert'] = '';
    }

    $rows[] = $r;
}
?>

<div class="content-wrapper">
    <div class="container-fluid px-4">
        <h1 class="mt-4">Accounts Payable Aging</h1>

        <div class="card mt-3">
            <div class="card-header bg-primary text-white">
                AP Aging Report
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead class="table-dark text-center">
                            <tr>
                                <th>Voucher No</th>
                                <th>Supplier</th>
                                <th>Payment Date</th>
                                <th>Due Date</th>
                                <th>Total Amount</th>
                                <th>Paid Amount</th>
                                <th>Remaining Amount</th>
                                <th>Aging Days</th>
                                <th>Bucket</th>
                                <th>Due Alert</th>
                            </tr>
                        </thead>

                        <tbody class="text-center">
                        <?php foreach ($rows as $r): ?>
                            <tr class="<?= $r['is_overdue'] ? 'table-danger' : '' ?>">
                                <td><?= htmlspecialchars($r['voucher_number']) ?></td>
                                <td><?= htmlspecialchars($r['supplier_name']) ?></td>
                                <td><?= htmlspecialchars($r['payment_date']) ?></td>
                                <td><?= htmlspecialchars($r['due_date']) ?></td>
                                <td class="text-end"><?= number_format($r['total_amount'], 2) ?></td>
                                <td class="text-end"><?= number_format($r['paid_amount'], 2) ?></td>
                                <td class="text-end"><?= number_format($r['remaining_amount'], 2) ?></td>
                                <td><?= $r['aging_days'] ?></td>
                                <td><?= $r['bucket'] ?></td>
                                <td><?= $r['due_alert'] ?></td>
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
