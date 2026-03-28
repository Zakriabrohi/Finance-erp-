<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/header.php';
// require_once __DIR__ . '/../../includes/sidebar_ar.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$type = $_GET['type'] ?? 'donor';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$search = $_GET['search'] ?? '';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;
include '../../includes/context_sidebar.php';

?>

<div class="content-wrapper">
<div class="container-fluid">

<h4 class="mb-4">Donor / Beneficiary Wise Report</h4>

<!-- FILTER DROPDOWN + DATE RANGE -->
<form method="get" class="mb-3">
    <div class="row g-3">
        <div class="col-md-3">
            <label class="form-label">Select Report Type</label>
            <select name="type" class="form-select" onchange="this.form.submit()">
                <option value="donor" <?= $type=='donor'?'selected':'' ?>>Donor Wise</option>
                <option value="beneficiary" <?= $type=='beneficiary'?'selected':'' ?>>Beneficiary Wise</option>
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">From Date</label>
            <input type="date" name="from" value="<?= $from ?>" class="form-control">
        </div>

        <div class="col-md-3">
            <label class="form-label">To Date</label>
            <input type="date" name="to" value="<?= $to ?>" class="form-control">
        </div>

        <div class="col-md-3">
            <label class="form-label">Search</label>
            <input type="text" name="search" value="<?= $search ?>" class="form-control" placeholder="Search Donor/Beneficiary">
        </div>
    </div>

    <div class="mt-3">
        <button class="btn btn-primary" type="submit">Apply Filter</button>
        <a href="?type=<?= $type ?>" class="btn btn-secondary">Reset</a>
    </div>
</form>

<div class="card">
<div class="card-body">

<!-- Export Buttons -->
 

<?php if($type == 'donor'): ?>

<h5 class="mt-4">Donor Wise Report</h5>

<table class="table table-bordered table-striped table-responsive" id="reportTable">
<thead class="table-dark">
<tr>
    <th>Donor</th>
    <th>Cash (PKR)</th>
    <th>Bank (PKR)</th>
    <th>In-Kind Count</th>
</tr>
</thead>
<tbody>

<?php
// Date Filter
$date_filter = "";
if($from && $to){
    $date_filter = "AND dn.created_at BETWEEN '$from' AND '$to'";
}

// Search Filter
$search_filter = "";
if($search){
    $search_filter = "AND d.donor_name LIKE '%$search%'";
}

$donors = $conn->query("
    SELECT d.donor_name,
    SUM(CASE WHEN dn.donation_type='Cash' THEN dn.amount ELSE 0 END) AS cash_total,
    SUM(CASE WHEN dn.donation_type='Bank' THEN dn.amount ELSE 0 END) AS bank_total,
    COUNT(CASE WHEN dn.donation_type='InKind' THEN 1 END) AS inkind_total
    FROM donors d
    LEFT JOIN donations dn ON d.donor_id = dn.donor_id $date_filter
    WHERE 1=1 $search_filter
    GROUP BY d.donor_id
    LIMIT $limit OFFSET $offset
");

// SUM VARIABLES
$sum_cash = 0;
$sum_bank = 0;
$sum_inkind = 0;

while($row = $donors->fetch_assoc()):
    $sum_cash += $row['cash_total'];
    $sum_bank += $row['bank_total'];
    $sum_inkind += $row['inkind_total'];
?>

<tr>
    <td><?= htmlspecialchars($row['donor_name']) ?></td>
    <td><?= number_format($row['cash_total'],2) ?></td>
    <td><?= number_format($row['bank_total'],2) ?></td>
    <td><?= $row['inkind_total'] ?></td>
</tr>

<?php endwhile; ?>

<tr class="table-dark">
    <th>Total</th>
    <th><?= number_format($sum_cash,2) ?></th>
    <th><?= number_format($sum_bank,2) ?></th>
    <th><?= $sum_inkind ?></th>
</tr>

</tbody>
</table>

<?php else: ?>

<h5 class="mt-4">Beneficiary Wise Report</h5>

<table class="table table-bordered table-striped table-responsive" id="reportTable">
<thead class="table-dark">
<tr>
    <th>Beneficiary</th>
    <th>Cash (PKR)</th>
    <th>Bank (PKR)</th>
    <th>In-Kind Count</th>
</tr>
</thead>
<tbody>

<?php
$date_filter = "";
if($from && $to){
    $date_filter = "AND d.created_at BETWEEN '$from' AND '$to'";
}

$search_filter = "";
if($search){
    $search_filter = "AND b.beneficiary_name LIKE '%$search%'";
}

$beneficiaries = $conn->query("
    SELECT b.beneficiary_name,
    SUM(CASE WHEN d.distribution_type='Cash' THEN d.amount ELSE 0 END) AS cash_given,
    SUM(CASE WHEN d.distribution_type='Bank' THEN d.amount ELSE 0 END) AS bank_given,
    COUNT(CASE WHEN d.distribution_type='InKind' THEN 1 END) AS inkind_given
    FROM beneficiaries b
    LEFT JOIN distributions d ON b.beneficiary_id = d.beneficiary_id $date_filter
    WHERE 1=1 $search_filter
    GROUP BY b.beneficiary_id
    LIMIT $limit OFFSET $offset
");

$sum_cash = 0;
$sum_bank = 0;
$sum_inkind = 0;

while($row = $beneficiaries->fetch_assoc()):
    $sum_cash += $row['cash_given'];
    $sum_bank += $row['bank_given'];
    $sum_inkind += $row['inkind_given'];
?>

<tr>
    <td><?= htmlspecialchars($row['beneficiary_name']) ?></td>
    <td><?= number_format($row['cash_given'],2) ?></td>
    <td><?= number_format($row['bank_given'],2) ?></td>
    <td><?= $row['inkind_given'] ?></td>
</tr>

<?php endwhile; ?>

<tr class="table-dark">
    <th>Total</th>
    <th><?= number_format($sum_cash,2) ?></th>
    <th><?= number_format($sum_bank,2) ?></th>
    <th><?= $sum_inkind ?></th>
</tr>

</tbody>
</table>

<?php endif; ?>

</div>
</div>
</div>
</div>
 