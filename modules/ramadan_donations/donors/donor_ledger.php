<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar_ar.php';

if (!isset($_GET['id'])) {
    header("Location: donor_list.php");
    exit;
}

$donor_id = intval($_GET['id']);

/* Fetch donor */
$dstmt = $conn->prepare("SELECT * FROM donors WHERE donor_id = ?");
$dstmt->bind_param("i", $donor_id);
$dstmt->execute();
$donor = $dstmt->get_result()->fetch_assoc();

if (!$donor) {
    header("Location: donor_list.php");
    exit;
}

/* Fetch donations */
$sql = "
SELECT 
    d.donation_date,
    d.donation_type,
    d.amount,
    d.item_description,
    d.remarks,
    d.bank_name,
    d.cheque_no,
    coa.account_name
FROM donations d
LEFT JOIN chart_of_accounts coa 
    ON d.receive_account_id = coa.account_id
WHERE d.donor_id = ?
ORDER BY d.donation_date DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $donor_id);
$stmt->execute();
$result = $stmt->get_result();

/* Totals */
$cash_total = 0;
$bank_total = 0;
$inkind_count = 0;

$rows = [];

while ($row = $result->fetch_assoc()) {
    $rows[] = $row;

    if ($row['donation_type'] === 'Cash') {
        $cash_total += $row['amount'];
    } elseif ($row['donation_type'] === 'Bank') {
        $bank_total += $row['amount'];
    } elseif ($row['donation_type'] === 'InKind') {
        $inkind_count++;
    }
}
?>

<div class="content-wrapper">
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold">📒 Donor Ledger</h4>
        <a href="donor_list.php" class="btn btn-secondary btn-sm">Back</a>
    </div>

    <!-- Donor Info -->
    <div class="card mb-3 shadow-sm">
        <div class="card-body">
            <strong><?= htmlspecialchars($donor['donor_name']); ?></strong><br>
            Code: <?= $donor['donor_code']; ?> |
            Type: <?= $donor['donor_type']; ?> |
            Phone: <?= $donor['phone']; ?>
        </div>
    </div>

    <!-- Totals -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card text-center shadow-sm">
                <div class="card-body">
                    <h6>Total Cash</h6>
                    <h4><?= number_format($cash_total,2); ?></h4>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card text-center shadow-sm">
                <div class="card-body">
                    <h6>Total Bank</h6>
                    <h4><?= number_format($bank_total,2); ?></h4>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card text-center shadow-sm">
                <div class="card-body">
                    <h6>In-Kind Items</h6>
                    <h4><?= $inkind_count; ?></h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Ledger Table -->
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table table-bordered mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Bank Name</th>
              
                        <th>Cheque NO</th>
                        <th>Item Description</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($rows): foreach ($rows as $r): ?>
                        <tr>
                            <td><?= $r['donation_date']; ?></td>
                            <td><?= $r['donation_type']; ?></td>
                            <td>
                                <?= $r['donation_type'] === 'InKind' 
                                    ? '-' 
                                    : number_format($r['amount'],2); ?>
                            </td>
                            
                            <td> <?= $r['bank_name'];  ?> </td>
                            <td> <?= $r['cheque_no']; ?> </td>
                              
                            <td><?= htmlspecialchars($r['item_description'] ?? '-'); ?></td>
                            <td><?= htmlspecialchars($r['remarks']); ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                No donations found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
