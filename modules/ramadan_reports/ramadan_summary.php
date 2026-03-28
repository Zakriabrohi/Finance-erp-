<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/header.php';
// require_once __DIR__ . '/../../includes/sidebar_ar.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$donors = $conn->query("SELECT COUNT(*) t FROM donors")->fetch_assoc()['t'];
$beneficiaries = $conn->query("SELECT COUNT(*) t FROM beneficiaries")->fetch_assoc()['t'];

$cashIn = $conn->query("SELECT SUM(amount) t FROM donations WHERE donation_type='Cash'")->fetch_assoc()['t'] ?? 0;
$bankIn = $conn->query("SELECT SUM(amount) t FROM donations WHERE donation_type='Bank'")->fetch_assoc()['t'] ?? 0;
$inkindIn = $conn->query("SELECT COUNT(*) t FROM donations WHERE donation_type='InKind'")->fetch_assoc()['t'];

$cashOut = $conn->query("SELECT SUM(amount) t FROM distributions WHERE distribution_type='Cash'")->fetch_assoc()['t'] ?? 0;
$bankOut = $conn->query("SELECT SUM(amount) t FROM distributions WHERE distribution_type='Bank'")->fetch_assoc()['t'] ?? 0;
$inkindOut = $conn->query("SELECT COUNT(*) t FROM distributions WHERE distribution_type='InKind'")->fetch_assoc()['t'];

$totalReceived = $cashIn + $bankIn;
$totalDistributed = $cashOut + $bankOut;
$totalBalance = $totalReceived - $totalDistributed;
$inkindBalance = $inkindIn - $inkindOut;
include '../../includes/context_sidebar.php';

?>

<div class="content-wrapper">
<div class="container-fluid">

<h3 class="mb-4">🌙 Ramadan Summary</h3>

<div class="row g-3">

    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <h6 class="text-muted">Total Donors</h6>
                <h2 class="text-primary"><?= $donors ?></h2>
                <small class="text-muted">People who donated</small>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <h6 class="text-muted">Total Beneficiaries</h6>
                <h2 class="text-primary"><?= $beneficiaries ?></h2>
                <small class="text-muted">People helped</small>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <h6 class="text-muted">Total Received</h6>
                <h2 class="text-success">PKR <?= number_format($totalReceived,2) ?></h2>
                <small class="text-muted">Cash + Bank</small>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <h6 class="text-muted">Total Distributed</h6>
                <h2 class="text-danger">PKR <?= number_format($totalDistributed,2) ?></h2>
                <small class="text-muted">Cash + Bank</small>
            </div>
        </div>
    </div>

</div>

<br>

<div class="card">
<div class="card-body">

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="alert alert-warning text-center mb-0">
            <h5 class="mb-0">Balance: <strong>PKR <?= number_format($totalBalance,2) ?></strong></h5>
        </div>
    </div>

    <div class="col-md-6">
        <div class="alert alert-info text-center mb-0">
            <h5 class="mb-0">In-Kind Balance: <strong><?= $inkindBalance ?></strong></h5>
        </div>
    </div>
</div>

<table class="table table-bordered table-hover">
<thead class="table-dark">
<tr>
    <th>Type</th>
    <th>Received</th>
    <th>Distributed</th>
    <th>Remaining</th>
</tr>
</thead>
<tbody>
<tr>
    <th>Cash + Bank</th>
    <td>PKR <?= number_format($totalReceived,2) ?></td>
    <td>PKR <?= number_format($totalDistributed,2) ?></td>
    <td>PKR <?= number_format($totalBalance,2) ?></td>
</tr>
<tr>
    <th>In-Kind</th>
    <td><?= $inkindIn ?></td>
    <td><?= $inkindOut ?></td>
    <td><?= $inkindBalance ?></td>
</tr>
</tbody>
</table>

</div>
</div>

</div>
</div>
