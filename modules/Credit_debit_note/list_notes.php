<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

require_once '../../includes/header.php';
require_once '../../includes/sidebar_ap.php';

/* =========================
   FETCH CREDIT & DEBIT NOTES
========================= */
$sql = "
SELECT 
    cd.note_id, 
    cd.note_type, 
    cd.reference_module, 
    cd.reference_id, 
    cd.amount, 
    cd.used_amount, 
    cd.note_date,
    cd.status,

    /* Customer */
    c.client_name,

    /* Purchase Order + Supplier */
    po.po_number,
    s.supplier_name

FROM credit_debit_notes cd

/* ===== CUSTOMER SIDE ===== */
LEFT JOIN customer_invoices ci 
    ON cd.reference_module = 'Customer' 
    AND cd.reference_id = ci.invoice_id

LEFT JOIN clients c 
    ON ci.client_id = c.client_id

/* ===== PURCHASE ORDER SIDE ===== */
LEFT JOIN purchase_orders po
    ON cd.reference_module = 'PurchaseOrder'
    AND cd.reference_id = po.po_id

LEFT JOIN suppliers s 
    ON po.supplier_id = s.supplier_id

ORDER BY cd.note_id DESC
";

$result = $conn->query($sql);
?>

<style>
.content-wrapper {
    margin-top: 70px;
    margin-left: 240px;
    padding: 20px;
    min-height: calc(100vh - 70px);
}
.table td, .table th {
    vertical-align: middle;
}
.amount-col, .remaining-col {
    text-align: right;
    font-weight: 600;
}
</style>

<div class="content-wrapper">
    <div class="container-fluid">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0">Credit & Debit Notes</h4>
            <div class="d-flex gap-2">
                <a href="add_credit_note.php" class="btn btn-success btn-sm">
                    + Add Credit Note
                </a>
                <a href="add_debit_note.php" class="btn btn-warning btn-sm">
                    + Add Debit Note
                </a>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th width="50">#</th>
                                <th>Type</th>
                                <th>Module</th>
                                <th>Reference</th>
                                <th>Client / Supplier</th>
                                <th class="text-end">Amount</th>
                                <th class="text-end">Remaining</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th width="120">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && $result->num_rows > 0): ?>
                                <?php $i = 1; while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $i++ ?></td>

                                        <!-- TYPE -->
                                        <td>
                                            <?php if ($row['note_type'] === 'Credit'): ?>
                                                <span class="badge bg-success">Credit</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Debit</span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- MODULE -->
                                        <td><?= htmlspecialchars($row['reference_module']) ?></td>

                                        <!-- REFERENCE -->
                                        <td>
                                            <?php 
                                                if ($row['reference_module'] === 'Customer') {
                                                    echo "Invoice #" . htmlspecialchars($row['reference_id']);
                                                } elseif ($row['reference_module'] === 'PurchaseOrder') {
                                                    echo "PO #" . htmlspecialchars($row['po_number']);
                                                } else {
                                                    echo htmlspecialchars($row['reference_id']);
                                                }
                                            ?>
                                        </td>

                                        <!-- CLIENT / SUPPLIER -->
                                        <td>
                                            <?php 
                                                if ($row['reference_module'] === 'Customer') {
                                                    echo htmlspecialchars($row['client_name'] ?? '-');
                                                } elseif ($row['reference_module'] === 'PurchaseOrder') {
                                                    echo htmlspecialchars($row['supplier_name'] ?? '-');
                                                } else {
                                                    echo '-';
                                                }
                                            ?>
                                        </td>

                                        <!-- AMOUNT -->
                                        <td class="amount-col">
                                            <?= number_format($row['amount'], 2) ?>
                                        </td>

                                        <!-- REMAINING -->
                                        <td class="remaining-col">
                                            <?php
                                                if ($row['note_type'] === 'Credit') {
                                                    echo number_format($row['amount'] - $row['used_amount'], 2);
                                                } else {
                                                    echo '-';
                                                }
                                            ?>
                                        </td>

                                        <!-- STATUS -->
                                        <td>
                                            <?php if ($row['status'] === 'Open'): ?>
                                                <span class="badge bg-primary">Open</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary"><?= htmlspecialchars($row['status']) ?></span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- DATE -->
                                        <td><?= date('d M Y', strtotime($row['note_date'])) ?></td>

                                        <!-- ACTION -->
                                        <td>
                                            <a href="view_note.php?id=<?= $row['note_id'] ?>" 
                                               class="btn btn-info btn-sm">
                                                View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="text-center text-muted py-4">
                                        No credit/debit notes found
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>

    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>