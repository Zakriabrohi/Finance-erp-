<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar_ap.php';

$id = $_GET['id'] ?? 0;

if ($id == 0) {
    header("Location: beneficiary_list.php");
    exit;
}

/* ===============================
   Beneficiary Info
================================ */
$stmt = $conn->prepare("SELECT * FROM beneficiaries WHERE beneficiary_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$beneficiary = $stmt->get_result()->fetch_assoc();

if (!$beneficiary) {
    echo "<div class='alert alert-danger'>Beneficiary not found</div>";
    exit;
}

/* ===============================
   Ledger Records
================================ */
$ledger = $conn->prepare("
    SELECT *
    FROM distributions
    WHERE beneficiary_id = ?
    ORDER BY distribution_date DESC
");
$ledger->bind_param("i", $id);
$ledger->execute();
$result = $ledger->get_result();

/* ===============================
   Totals
================================ */
/* ===============================
   Totals
================================ */
$totals = [
    'Cash' => 0,
    'Bank' => 0,
    'In-Kind' => 0
];

$tmp = $conn->prepare("
    SELECT 
        distribution_type,
        SUM(amount) AS total_amount,
        COUNT(*) AS total_count
    FROM distributions
    WHERE beneficiary_id=?
    GROUP BY distribution_type
");
$tmp->bind_param("i", $id);
$tmp->execute();
$resTotal = $tmp->get_result();

while ($r = $resTotal->fetch_assoc()) {
    if ($r['distribution_type'] == 'In-Kind') {
        $totals['In-Kind'] = $r['total_count'];  // count of in-kind items
    } else {
        $totals[$r['distribution_type']] = $r['total_amount']; // sum for cash/bank
    }
}

?>
<div class="content-wrapper">

<div class="container-fluid">

    <h4 class="mb-2">📒 Beneficiary Ledger</h4>
    <p>
        <strong><?= $beneficiary['beneficiary_name']; ?></strong><br>
        Code: <?= $beneficiary['beneficiary_code']; ?>
    </p>

    <!-- SUMMARY -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="alert alert-success">
                <strong>Cash Given</strong><br>
                <?= number_format($totals['Cash'],2); ?>
            </div>
        </div>
        <div class="col-md-4">
            <div class="alert alert-primary">
                <strong>Bank Given</strong><br>
                <?= number_format($totals['Bank'],2); ?>
            </div>
        </div>
        <div class="col-md-4">
            <div class="alert alert-warning">
                <strong>In-Kind Given</strong><br>
                <b> <?= number_format($totals['In-Kind']); ?></b>
            </div>
        </div>
    </div>

    <!-- LEDGER TABLE -->
    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Amount</th>
                <th>Bank</th>
                <th>Cheque / Ref</th>
                <th>Item Description</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['distribution_date']; ?></td>
                    <td><?= $row['distribution_type']; ?></td>
                    <td><?= number_format($row['amount'],2); ?></td>
                    <td><?= $row['bank_name'] ?? '-'; ?></td>
                    <td><?= $row['cheque_no'] ?? '-'; ?></td>
                    <td><?= $row['item_description'] ?? '-'; ?></td>
                    <td><?= $row['remarks']; ?></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="7" class="text-center">No records found</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>

    <a href="beneficiary_list.php" class="btn btn-secondary">← Back</a>

</div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
