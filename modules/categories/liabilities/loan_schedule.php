<?php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/auth_check.php';

/* ROLE CHECK */
$user_role = $_SESSION['user_role'] ?? '';
if (!in_array($user_role, ['Admin','Accountant'])) {
    echo "<h3>Access Denied</h3>";
    exit;
}

/* GET LIABILITY ID */
$liability_id = intval($_GET['id'] ?? 0);
if ($liability_id <= 0) {
    die("Invalid Loan ID");
}

/* FETCH LOAN (ONLY CATEGORY = LOAN) */
$stmt = $conn->prepare("
    SELECT 
        l.liability_id,
        l.liability_name,
        l.amount,
        l.due_date,
        l.status,
        b.bank_name
    FROM liabilities l
    LEFT JOIN bank_accounts b ON l.bank_id = b.bank_id
    WHERE l.liability_id = ? AND l.category = 'Loan'
");
$stmt->bind_param("i", $liability_id);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();

if (!$loan) {
    die("Loan not found or not a Loan type liability");
}

/* DEFAULT VALUES */
$loan_amount   = floatval($loan['amount']);
$interest_rate = floatval($_POST['interest_rate'] ?? 10); // %
$tenure_years  = intval($_POST['tenure_years'] ?? 5);
$method        = $_POST['method'] ?? 'Yearly';

/* BASIC VALIDATION */
if ($interest_rate <= 0) $interest_rate = 10;
if ($tenure_years <= 0)  $tenure_years  = 5;

/* CALCULATIONS (SIMPLE INTEREST) */
$total_interest = ($loan_amount * $interest_rate * $tenure_years) / 100;
$total_payable  = $loan_amount + $total_interest;

$installments = ($method === 'Monthly') ? ($tenure_years * 12) : $tenure_years;

$principal_per_inst = $loan_amount / $installments;
$interest_per_inst  = $total_interest / $installments;
$installment_amount = $principal_per_inst + $interest_per_inst;
?>

<?php require '../../../includes/header.php'; ?>
<?php require '../../../includes/sidebar_ap.php'; ?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<div class="content-wrapper" style="margin-left:240px;padding:25px">

<!-- ================= LOAN INFO ================= -->
<div class="card p-4 mb-4">
<h4>Loan Schedule</h4>

<table class="table table-sm mt-3">
<tr>
    <th>Loan Name</th>
    <td><?= htmlspecialchars($loan['liability_name']) ?></td>
</tr>
<tr>
    <th>Bank</th>
    <td><?= htmlspecialchars($loan['bank_name'] ?? '-') ?></td>
</tr>
<tr>
    <th>Loan Amount</th>
    <td><?= number_format($loan_amount,2) ?></td>
</tr>
<tr>
    <th>Status</th>
    <td><?= $loan['status'] ?></td>
</tr>
</table>
</div>

<!-- ================= PARAMETERS FORM ================= -->
<div class="card p-4 mb-4">
<h5>Loan Parameters</h5>

<form method="post" class="row g-3 mt-2">

    <div class="col-md-3">
        <label class="form-label">Interest Rate (%)</label>
        <input type="number" step="0.01" name="interest_rate"
               class="form-control"
               value="<?= $interest_rate ?>" required>
    </div>

    <div class="col-md-3">
        <label class="form-label">Tenure (Years)</label>
        <input type="number" name="tenure_years"
               class="form-control"
               value="<?= $tenure_years ?>" required>
    </div>

    <div class="col-md-3">
        <label class="form-label">Installment Method</label>
        <select name="method" class="form-select">
            <option value="Yearly" <?= $method==='Yearly'?'selected':'' ?>>Yearly</option>
            <option value="Monthly" <?= $method==='Monthly'?'selected':'' ?>>Monthly</option>
        </select>
    </div>

    <div class="col-md-3 d-flex align-items-end">
        <button class="btn btn-primary w-100">
            Generate Schedule
        </button>
    </div>

</form>
</div>

<!-- ================= INSTALLMENT TABLE ================= -->
<div class="card p-4">
<h5>Installment Breakdown</h5>

<table class="table table-bordered table-hover mt-3 align-middle">
<thead class="table-light">
<tr>
    <th>#</th>
    <th>Installment Date</th>
    <th>Principal</th>
    <th>Interest</th>
    <th>Total Payment</th>
    <th>Remaining Balance</th>
</tr>
</thead>

<tbody>
<?php
$balance = $loan_amount;
$start_date = new DateTime($loan['due_date']);

for ($i = 1; $i <= $installments; $i++) {

    $balance -= $principal_per_inst;

    $pay_date = clone $start_date;
    if ($method === 'Monthly') {
        $pay_date->modify("+$i months");
    } else {
        $pay_date->modify("+$i years");
    }
?>
<tr>
    <td><?= $i ?></td>
    <td><?= $pay_date->format('d-m-Y') ?></td>
    <td><?= number_format($principal_per_inst,2) ?></td>
    <td><?= number_format($interest_per_inst,2) ?></td>
    <td><?= number_format($installment_amount,2) ?></td>
    <td><?= number_format(max($balance,0),2) ?></td>
</tr>
<?php } ?>
</tbody>
</table>
</div>

</div>

<?php require '../../../includes/footer.php'; ?>
