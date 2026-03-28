<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
include_once __DIR__ . '/../../includes/header.php';

$type = $_GET['type'] ?? '';
$id   = intval($_GET['id']);

if (!$type || !$id) {
    die("Invalid request");
}
?>

<div class="content-wrapper">
<section class="content-header">
    <h1>Sub Ledger Details</h1>
</section>

<section class="content">

<?php if ($type === 'client'): ?>

<?php
$client = $conn->query("SELECT * FROM clients WHERE client_id = $id")->fetch_assoc();

$invoices = $conn->query("
    SELECT *,
    DATEDIFF(CURDATE(), due_date) AS days_overdue
    FROM customer_invoices
    WHERE client_id = $id
    ORDER BY invoice_date DESC
");

$total_amount = 0;
?>

<div class="card card-primary">
<div class="card-header">
    <h3 class="card-title">Client Invoice Ledger</h3>
</div>

<div class="card-body">

<p>
<b>Client Name:</b> <?= htmlspecialchars($client['client_name']) ?><br>
<b>Phone:</b> <?= htmlspecialchars($client['contact_number']) ?>
</p>

<table class="table table-bordered table-striped">
<thead>
<tr>
    <th>Invoice #</th>
    <th>Invoice Date</th>
    <th>Due Date</th>
    <th>Total Amount</th>
    <th>Status</th>
   
</tr>
</thead>
<tbody>

<?php while ($row = $invoices->fetch_assoc()): 
    $total_amount += $row['total_amount'];
?>
<tr>
    <td><?= $row['invoice_number'] ?></td>
    <td><?= $row['invoice_date'] ?></td>
    <td><?= $row['due_date'] ?></td>
    <td><?= number_format($row['total_amount'],2) ?></td>
    <td><?= $row['status'] ?></td>
 
</tr>
<?php endwhile; ?>

</tbody>
<tfoot>
<tr>
    <th colspan="3" class="text-right">TOTAL</th>
    <th><?= number_format($total_amount,2) ?></th>
    <th colspan="2"></th>
</tr>
</tfoot>
</table>

<a href="sub_ledger_list.php?type=client" class="btn btn-secondary">
    Back
</a>

</div>
</div>

<?php endif; ?>



<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
include_once __DIR__ . '/../../includes/header.php';

$type = $_GET['type'] ?? '';
$id   = intval($_GET['id']);

if (!$type || !$id) {
    die("Invalid request");
}
?>

<div class="content-wrapper">
<section class="content-header">
    <h1>Sub Ledger Details</h1>
</section>

<section class="content">

<?php if ($type === 'client'): ?>

<?php
$client = $conn->query("SELECT * FROM clients WHERE client_id = $id")->fetch_assoc();

$invoices = $conn->query("
    SELECT *,
    DATEDIFF(CURDATE(), due_date) AS days_overdue
    FROM customer_invoices
    WHERE client_id = $id
    ORDER BY invoice_date DESC
");

$total_amount = 0;
?>

<div class="card card-primary">
<div class="card-header">
    <h3 class="card-title">Client Invoice Ledger</h3>
</div>

<div class="card-body">

<p>
<b>Client Name:</b> <?= htmlspecialchars($client['client_name']) ?><br>
<b>Phone:</b> <?= htmlspecialchars($client['contact_number']) ?>
</p>

<table class="table table-bordered table-striped">
<thead>
<tr>
    <th>Invoice #</th>
    <th>Invoice Date</th>
    <th>Due Date</th>
    <th>Total Amount</th>
    <th>Status</th>
   
</tr>
</thead>
<tbody>

<?php while ($row = $invoices->fetch_assoc()): 
    $total_amount += $row['total_amount'];
?>
<tr>
    <td><?= $row['invoice_number'] ?></td>
    <td><?= $row['invoice_date'] ?></td>
    <td><?= $row['due_date'] ?></td>
    <td><?= number_format($row['total_amount'],2) ?></td>
    <td><?= $row['status'] ?></td>
 
</tr>
<?php endwhile; ?>

</tbody>
<tfoot>
<tr>
    <th colspan="3" class="text-right">TOTAL</th>
    <th><?= number_format($total_amount,2) ?></th>
    <th colspan="2"></th>
</tr>
</tfoot>
</table>

<a href="sub_ledger_list.php?type=client" class="btn btn-secondary">
    Back
</a>

</div>
</div>

<?php endif; ?>



<?php if ($type === 'supplier'): ?>

<?php
$supplier = $conn->query("SELECT * FROM suppliers WHERE supplier_id = $id")->fetch_assoc();

/* PURCHASE ORDERS */
$pos = $conn->query("
    SELECT *
    FROM purchase_orders
    WHERE supplier_id = $id
    ORDER BY po_date DESC
");

$po_total = 0;

/* PAYMENT VOUCHERS */
$vouchers = $conn->query("
    SELECT *
    FROM payment_vouchers
    WHERE supplier_id = $id
    ORDER BY payment_date DESC
");

$voucher_total = 0;
?>

<div class="card card-warning">
<div class="card-header">
    <h3 class="card-title">Supplier Sub Ledger</h3>
</div>

<div class="card-body">

<p>
<b>Supplier Name:</b> <?= htmlspecialchars($supplier['supplier_name']) ?><br>
<b>Company:</b> <?= htmlspecialchars($supplier['company_name']) ?>
</p>

<hr>

<!-- ================= PURCHASE ORDERS ================= -->
<h5><b>Purchase Orders</b></h5>

<table class="table table-bordered table-striped">
<thead>
<tr>
    <th>PO #</th>
    <th>PO Date</th>
    <th>Category</th>
    <th>Total Estimate</th>
    <th>Status</th>
</tr>
</thead>
<tbody>

<?php while ($row = $pos->fetch_assoc()):
    $po_total += $row['total_estimate'];
?>
<?php while ($subrow = $vouchers->fetch_assoc()):
    // $voucher_total += $subrow['amount'];
?>
<tr>
    <td><?= $row['po_number'] ?></td>
    <td><?= $row['po_date'] ?></td>
    <td><?= $row['category'] ?></td>
    <td><?= number_format($row['total_estimate'],2) ?></td>
    <td><?= $row['status'] ?>/ <?=  $subrow['status']  ?> </td>
</tr>
<?php endwhile; ?>
<?php endwhile; ?>
 
</tbody>
<tfoot>
<tr>
    <th colspan="3" class="text-right">TOTAL PO</th>
    <th><?= number_format($po_total,2) ?></th>
    <th></th>
</tr>
</tfoot>
</table>

<hr>

<!-- ================= PAYMENT VOUCHERS ================= -->
 
<a href="sub_ledger_list.php?type=supplier" class="btn btn-secondary mt-3">
    Back
</a>

</div>
</div>
<?php endif; ?>

 
