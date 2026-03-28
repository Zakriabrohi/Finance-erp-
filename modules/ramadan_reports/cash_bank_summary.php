<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/header.php';
// require_once __DIR__ . '/../../includes/sidebar_ar.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$cashIn  = $conn->query("SELECT SUM(amount) total FROM donations WHERE donation_type='Cash'")->fetch_assoc()['total'] ?? 0;
$bankIn  = $conn->query("SELECT SUM(amount) total FROM donations WHERE donation_type='Bank'")->fetch_assoc()['total'] ?? 0;
$kindIN  = $conn->query("SELECT COUNT(donation_type='InKind') kind FROM donations WHERE donation_type='InKind'")->fetch_assoc()['kind'] ?? 0;
 
$cashOut = $conn->query("SELECT SUM(amount) total FROM distributions WHERE distribution_type='Cash'")->fetch_assoc()['total'] ?? 0;
$bankOut = $conn->query("SELECT SUM(amount) total FROM distributions WHERE distribution_type='Bank'")->fetch_assoc()['total'] ?? 0;
$kindout  = $conn->query("SELECT COUNT(donation_type='InKind') distributions FROM donations WHERE donation_type='InKind'")->fetch_assoc()['kind'] ?? 0;


$received = $cashIn + $bankIn;
$given    = $cashOut + $bankOut;
$balance  = $received - $given;

include '../../includes/context_sidebar.php';
?>

<div class="content-wrapper">
<div class="container-fluid">

<h4 class="mb-4">Cash & Bank Summary</h4>

<div class="row g-3">

    <!-- RECEIVED -->
    <div class="col-md-4">
        <div class="card shadow-sm border-0">
            <div class="card-body text-center">
                <h6 class="text-muted">Received</h6>
                <h3 class="text-success"><?= number_format($received,2) ?></h3>
                <small class="text-muted">Total cash + bank received</small>
            </div>
        </div>
    </div>

    <!-- DISTRIBUTED -->
    <div class="col-md-4">
        <div class="card shadow-sm border-0">
            <div class="card-body text-center">
                <h6 class="text-muted">Distributed</h6>
                <h3 class="text-danger"><?= number_format($given,2) ?></h3>
                <small class="text-muted">Total cash + bank distributed</small>
            </div>
        </div>
    </div>

    <!-- BALANCE -->
    <div class="col-md-4">
        <div class="card shadow-sm border-0">
            <div class="card-body text-center">
                <h6 class="text-muted">Balance</h6>
                <h3 class="text-warning"><?= number_format($balance,2) ?></h3>
                <small class="text-muted">Remaining cash + bank</small>
            </div>
        </div>
    </div>

</div>

<br>

<div class="card">
<div class="card-body">

<table class="table table-bordered table-hover">
<thead class="table-dark">
<tr>
    <th></th>
    <th>Received</th>
    <th>Distributed</th>
    <th>Balance</th>
</tr>
</thead>
<tbody>
<tr>
    <th>Cash</th>
    <td><?= number_format($cashIn,2) ?></td>
    <td><?= number_format($cashOut,2) ?></td>
    <td><?= number_format($cashIn-$cashOut,2) ?></td>
</tr>
<tr>
    <th>Bank</th>
    <td><?= number_format($bankIn,2) ?></td>
    <td><?= number_format($bankOut,2) ?></td>
    <td><?= number_format($bankIn-$bankOut,2) ?></td>
</tr>
<tr>
    <th>In-Kind</th>
    <td><?= number_format($kindIN) ?></td>
    <td><?= number_format($kindout) ?></td>
    <td><?= number_format($kindIN-$kindout) ?></td>
</tr>
</tbody>
</table>

</div>
</div>

</div>
</div>
