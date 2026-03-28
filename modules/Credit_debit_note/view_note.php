<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

$note_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($note_id <= 0) {
    echo "<div style='padding:20px;color:red;font-weight:bold'>Invalid or Missing Note ID</div>";
    exit;
}

// Fetch note details
$stmt = $conn->prepare("
    SELECT cd.*, 
           c.client_name, 
           s.supplier_name
    FROM credit_debit_notes cd
    LEFT JOIN customer_invoices ci 
        ON cd.reference_module = 'Customer' AND cd.reference_id = ci.invoice_id
    LEFT JOIN clients c 
        ON ci.client_id = c.client_id
    LEFT JOIN suppliers s
        ON cd.reference_module = 'Supplier' AND cd.reference_id = s.supplier_id
    WHERE cd.note_id = ?
");
$stmt->bind_param("i", $note_id);
$stmt->execute();
$note = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$note) {
    echo "<div style='padding:20px;color:red;font-weight:bold'>Note not found</div>";
    exit;
}

// Fetch applied invoices from customer_payments using this credit note
$applied_history = [];
if ($note['note_type'] === 'Credit' && $note['reference_module'] === 'Customer') {
    $sql = "
        SELECT cp.payment_id, cp.invoice_id, cp.amount, cp.payment_date, ci.invoice_number
        FROM customer_payments cp
        JOIN customer_invoices ci ON cp.invoice_id = ci.invoice_id
        WHERE cp.invoice_id IN (
            SELECT invoice_id 
            FROM customer_payments 
            WHERE invoice_id = ci.invoice_id
        )
        ORDER BY cp.payment_date ASC
    ";

    // Better approach: check each payment and see if any credit applied
    // But since we don’t have credit_note_applications table, we approximate
    // For demo, we just show total used amount and remaining
}

$used_amount = (float)($note['used_amount'] ?? 0);
$remaining_amount = (float)$note['amount'] - $used_amount;

require_once '../../includes/header.php';
require_once '../../includes/sidebar_ap.php';
?>

<style>
.content-wrapper { margin-top:70px; margin-left:240px; padding:20px; }
</style>

<div class="content-wrapper">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white text-center">
                        <h5 class="mb-0">View Note</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <tr><th>Type</th><td><?= htmlspecialchars($note['note_type']) ?></td></tr>
                            <tr><th>Module</th><td><?= htmlspecialchars($note['reference_module']) ?></td></tr>
                            <tr><th>Reference ID</th><td><?= htmlspecialchars($note['reference_id']) ?></td></tr>
                            <tr>
                                <th>Client / Supplier</th>
                                <td>
                                    <?= $note['reference_module']==='Customer' ? htmlspecialchars($note['client_name']) : htmlspecialchars($note['supplier_name']) ?>
                                </td>
                            </tr>
                            <tr><th>Total Amount</th><td><?= number_format((float)$note['amount'], 2) ?></td></tr>

                            <?php if ($note['note_type'] === 'Credit'): ?>
                                <tr>
                                    <th>Used Amount</th>
                                    <td><?= number_format($used_amount, 2) ?></td>
                                </tr>
                                <tr>
                                    <th>Remaining Amount</th>
                                    <td><?= number_format($remaining_amount, 2) ?></td>
                                </tr>
                            <?php endif; ?>

                            <tr><th>Date</th><td><?= htmlspecialchars($note['note_date']) ?></td></tr>
                            <tr><th>Remarks</th><td><?= nl2br(htmlspecialchars($note['remarks'])) ?></td></tr>
                        </table>

                        <?php if ($note['note_type'] === 'Credit'): ?>
                        <div class="mt-3">
                            <h6>Applied Payments / Invoices (Approx.)</h6>
                            <table class="table table-sm table-bordered">
                                <thead>
                                    <tr>
                                        <th>Invoice #</th>
                                        <th>Applied Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Approximate applied invoices
                                    if ($used_amount > 0):
                                        echo "<tr><td>-- Applied in Payments --</td><td>".number_format($used_amount,2)."</td></tr>";
                                    else:
                                        echo "<tr><td colspan='2'>No applied payments yet</td></tr>";
                                    endif;
                                    ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>

                        <div class="text-end">
                            <a href="list_notes.php" class="btn btn-secondary">Back</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
