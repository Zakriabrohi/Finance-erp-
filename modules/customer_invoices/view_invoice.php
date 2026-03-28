<?php
session_start();
include('../../config/config.php');
include('../../includes/header.php');
include('../../includes/sidebar_ar.php');

$user_id   = $_SESSION['user_id'] ?? 0;
$user_role = $_SESSION['user_role'] ?? '';

$invoice_id = intval($_GET['id'] ?? 0);
if ($invoice_id <= 0) {
    echo "<div class='content-wrapper'><h3>Invalid Invoice ID.</h3></div>";
    include('../../includes/footer.php');
    exit;
}

// FETCH INVOICE (Clients + Institutes)
$stmt = $conn->prepare("
    SELECT ci.*, 
           c.client_name, c.email AS client_email, c.contact_number AS client_contact, c.address AS client_address, c.user_id AS client_user_id,
           i.institute_name, i.email AS inst_email, i.contact_number AS inst_contact, i.address AS inst_address
    FROM customer_invoices ci
    LEFT JOIN clients c ON ci.client_id = c.client_id
    LEFT JOIN institutes i ON ci.institute_id = i.institute_id
    WHERE ci.invoice_id = ?
");
$stmt->bind_param("i", $invoice_id);
$stmt->execute();
$result = $stmt->get_result();
$invoice = $result->fetch_assoc();
$stmt->close();

if (!$invoice) {
    echo "<div class='content-wrapper'><h3>Invoice not found.</h3></div>";
    include('../../includes/footer.php');
    exit;
}

// Determine which entity to show
$entity_name    = $invoice['client_name'] ?? $invoice['institute_name'];
$entity_email   = $invoice['client_email'] ?? $invoice['inst_email'];
$entity_contact = $invoice['client_contact'] ?? $invoice['inst_contact'];
$entity_address = $invoice['client_address'] ?? $invoice['inst_address'];

// ROLE ACCESS
if ($user_role == 'Client' && $invoice['client_user_id'] != $user_id) {
    echo "<div class='content-wrapper'><h2>Access Denied</h2></div>";
    include('../../includes/footer.php');
    exit;
} elseif (!in_array($user_role, ['Admin','Accountant','Client'])) {
    echo "<div class='content-wrapper'><h2>Access Denied</h2></div>";
    include('../../includes/footer.php');
    exit;
}

// ITEMS
$stmt_items = $conn->prepare("SELECT * FROM customer_invoice_items WHERE invoice_id = ?");
$stmt_items->bind_param("i", $invoice_id);
$stmt_items->execute();
$items_res = $stmt_items->get_result();
$stmt_items->close();

// PAYMENTS (Updated to fetch credit_applied)
$stmt_pay = $conn->prepare("SELECT * FROM customer_payments WHERE invoice_id = ? ORDER BY payment_date ASC");
$stmt_pay->bind_param("i", $invoice_id);
$stmt_pay->execute();
$payments_res = $stmt_pay->get_result();
$stmt_pay->close();

$total_paid = 0;
$payment_list = [];
if ($payments_res->num_rows > 0) {
    while ($p = $payments_res->fetch_assoc()) {
        $total_paid += $p['amount'];
        $payment_list[] = $p;
    }
}

$due_amount = $invoice['total_amount'] - $total_paid;
?>

<style>
.invoice-wrapper {
    background: #fff;
    border-radius: 12px;
    padding: 30px;
    max-width: 1100px;
    margin: auto;
    box-shadow: 0 4px 20px rgba(0,0,0,0.05);
}

.invoice-header { 
    border-bottom: 2px solid #007bff; 
    padding-bottom: 15px; 
    margin-bottom: 25px; 
    display:flex; 
    justify-content:space-between;
}

.status-badge { 
    padding: 6px 12px; 
    border-radius: 8px; 
    font-weight: 600; 
}
.status-Paid { background: #d1f7d1; color: #107c10; }
.status-Pending { background: #fff3cd; color: #856404; }
.status-Partial { background: #fff5e6; color: #a77c00; }
.status-BadDebt { background: #f8d7da; color: #721c24; }

.total-box {
    background: #f1f3f6;
    padding: 10px;
    border-radius: 8px;
    font-weight: 600;
}

.print-btn {
    background:#007bff; color:white; border:none;
    padding:8px 20px; border-radius:6px;
}

.btn-back {
    background:#6c757d; color:white;
    padding:6px 15px; border-radius:5px;
    text-decoration:none;
}

@media print {
    .sidebar, .top-header, .footer, .print-btn, .btn-back {
        display:none !important;
    }
    body { background:#fff; }
    .invoice-wrapper { box-shadow:none; margin:0; padding:0; }
}
</style>

<div class="content-wrapper">
    <div class="invoice-wrapper">
        <div style="display:flex; justify-content:space-between; margin-bottom: 20px;">
            <a href="list_invoices.php" class="btn-back">← Back</a>
            <button class="print-btn" onclick="window.print()">🖨 Print</button>
        </div>

        <div class="invoice-header">
            <h2>INVOICE</h2>
            <span class="status-badge status-<?php echo $invoice['status']; ?>">
                <?php echo $invoice['status']; ?>
            </span>
        </div>

        <div style="display:flex; justify-content:space-between;">
            <div>
                <h5>Your Company</h5>
                <p>Address Line<br>email@company.com<br>+92 300 0000000</p>
            </div>

            <div style="text-align:right;">
                <strong>Invoice #:</strong> <?= $invoice['invoice_number']; ?><br>
                <strong>Date:</strong> <?= $invoice['invoice_date']; ?><br>
                <strong>Due:</strong> <?= $invoice['due_date']; ?><br>
                <strong class="text-danger">Due Amount:</strong> <?= number_format($due_amount,2); ?>
            </div>
        </div>

        <h5 style="margin-top:20px; border-bottom:1px solid #ddd;">Bill To</h5>
        <p>
            <strong><?= htmlspecialchars($entity_name); ?></strong><br>
            <?= htmlspecialchars($entity_email); ?><br>
            <?= htmlspecialchars($entity_contact); ?><br>
            <?= nl2br(htmlspecialchars($entity_address)); ?><br>
        </p>

        <h5 style="border-bottom:1px solid #ddd; margin-top:20px;">Items</h5>
        <table class="table table-bordered">
            <thead class="bg-light">
                <tr><th>Description</th><th>Qty</th><th>Rate</th><th>Amount</th></tr>
            </thead>
            <tbody>
                <?php while($item = $items_res->fetch_assoc()): ?>
                <tr>
                    <td><?= $item['description']; ?></td>
                    <td><?= number_format($item['quantity'],2); ?></td>
                    <td><?= number_format($item['rate'],2); ?></td>
                    <td><?= number_format($item['amount'],2); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div style="display:flex; justify-content:flex-end;">
            <table class="table" style="max-width:350px;">
                <tr><th>Subtotal:</th><td><?= number_format($invoice['subtotal'],2); ?></td></tr>
                <tr><th>Tax:</th><td><?= number_format($invoice['tax_amount'],2); ?></td></tr>
                <tr class="total-box"><th>Grand Total:</th><td><?= number_format($invoice['total_amount'],2); ?></td></tr>
                <tr class="total-box text-success"><th>Total Settled:</th><td><?= number_format($total_paid,2); ?></td></tr>
                <tr class="total-box text-danger"><th>Remaining Balance:</th><td><?= number_format($due_amount,2); ?></td></tr>
            </table>
        </div>

        <h5 style="border-bottom:1px solid #ddd; margin-top:30px;">Payment History</h5>
        <?php if (count($payment_list) > 0): ?>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Payment #</th>
                        <th>Date</th>
                        <th>Cash/Bank</th>
                        <th>Credit Applied</th>
                        <th>Total</th>
                        <th>Method</th>
                        <th>Reference</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach($payment_list as $p): 
                    $p_total = $p['amount'];
                ?>
                    <tr> 
                        <td><?= htmlspecialchars($p['payment_number']); ?></td>
                        <td><?= $p['payment_date']; ?></td>
                        <td>
    <?= $p['payment_method'] !== 'Credit Note' 
        ? number_format($p['amount'],2) 
        : '0.00'; ?>
</td>

<td class="text-primary">
    <?= $p['payment_method'] === 'Credit Note' 
        ? number_format($p['amount'],2) 
        : '0.00'; ?>
</td>
                        <td class="fw-bold"><?= number_format($p_total,2); ?></td>
                        <td><?= $p['payment_method']; ?></td>
                        <td>
                            <?= $p['reference_no']; ?>
                            <?php if(!empty($p['Bank_name'])) echo "<br><small>".$p['Bank_name']." (".$p['chack_no'].")</small>"; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="color:#888;">No payments recorded for this invoice.</p>
        <?php endif; ?>

    </div>
</div>

<?php include('../../includes/footer.php'); ?>