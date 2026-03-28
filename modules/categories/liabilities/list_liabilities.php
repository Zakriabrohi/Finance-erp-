<?php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/auth_check.php';

// ROLE CHECK
$user_role = $_SESSION['user_role'] ?? '';
if (!in_array($user_role, ['Admin','Accountant','Auditor'])) {
    echo "<h3>Access Denied</h3>";
    exit;
}

// FETCH LIABILITIES WITH RELATIONS
$sql = "
SELECT 
    l.liability_id,
    l.liability_name,
    l.category,
    l.amount,
    l.paid_amount,
    (l.amount - l.paid_amount) AS balance,
    l.due_date,
    l.status,
    s.supplier_name,
    b.bank_name,
    c.account_name
FROM liabilities l
LEFT JOIN suppliers s ON l.supplier_id = s.supplier_id
LEFT JOIN bank_accounts b ON l.bank_id = b.bank_id
LEFT JOIN chart_of_accounts c ON l.account_id = c.account_id
ORDER BY l.due_date ASC
";

$result = $conn->query($sql);
?>

<?php require '../../../includes/header.php'; ?>
<?php require '../../../includes/sidebar_ap.php'; ?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<div class="content-wrapper" style="margin-left:240px;padding:25px">
<div class="card p-4">

<h4>Liabilities List</h4>

<div class="table-responsive mt-3">
<table class="table table-bordered table-hover align-middle">
<thead class="table-light">
<tr>
    <th>#</th>
    <th>Liability Name</th>
    <th>Category</th>
    <th>Party</th>
    <th>Ledger</th>
    <th>Total Amount</th>
    <th>Paid</th>
    <th>Balance</th>
    <th>Due Date</th>
    <th>Status</th>
    <th>Action</th>
</tr>
</thead>

<tbody>
<?php if($result && $result->num_rows > 0): ?>
<?php $i=1; while($row = $result->fetch_assoc()): ?>
<tr>
    <td><?= $i++ ?></td>

    <td><?= htmlspecialchars($row['liability_name']) ?></td>

    <td>
        <span class="badge bg-secondary">
            <?= $row['category'] ?>
        </span>
    </td>

    <td>
        <?= htmlspecialchars($row['supplier_name'] 
            ?: $row['bank_name'] 
            ?: '-') ?>
    </td>

    <td><?= htmlspecialchars($row['account_name'] ?: '-') ?></td>

    <td><?= number_format($row['amount'],2) ?></td>

    <td><?= number_format($row['paid_amount'],2) ?></td>

    <td>
        <strong><?= number_format($row['balance'],2) ?></strong>
    </td>

    <td><?= date('d-m-Y', strtotime($row['due_date'])) ?></td>

    <td>
        <?php
        $statusClass = match($row['status']) {
            'Open'    => 'warning',
            'Partial' => 'info',
            'Closed'  => 'success',
            default   => 'secondary'
        };
        ?>
        <span class="badge bg-<?= $statusClass ?>">
            <?= $row['status'] ?>
        </span>
    </td>

    <td>
        <?php if($row['category'] === 'Loan'): ?>
            <a href="loan_schedule.php?id=<?= $row['liability_id'] ?>"
               class="btn btn-sm btn-outline-primary">
               Loan Schedule
            </a>
        <?php else: ?>
            —
        <?php endif; ?>
    </td>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr>
    <td colspan="11" class="text-center text-muted">
        No liabilities found
    </td>
</tr>
<?php endif; ?>
</tbody>

</table>
</div>

</div>
</div>

<?php require '../../../includes/footer.php'; ?>
