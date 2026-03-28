<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/header.php';
require_once '../../includes/sidebar_ar.php';
require_once __DIR__ . '/../../includes/context_sidebar.php';

$success = $error = "";

/* ======================
   FETCH PURCHASE ORDERS
====================== */
$pos = [];
$poSql = "SELECT po_id, po_number, total_estimate, supplier_id FROM purchase_orders ORDER BY po_id DESC";
$poRes = $conn->query($poSql);
while ($row = $poRes->fetch_assoc()) {
    $pos[] = $row;
}

/* ======================
   HANDLE FORM SUBMIT
====================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $po_id     = intval($_POST['po_id'] ?? 0);
    $amount    = floatval($_POST['amount'] ?? 0);
    $note_date = $_POST['note_date'] ?? null;
    $remarks   = trim($_POST['remarks'] ?? '');

    if (!$po_id) {
        $error = "Please select Purchase Order.";
    } elseif ($amount <= 0) {
        $error = "Amount must be greater than zero.";
    } elseif (!$note_date) {
        $error = "Please select date.";
    } else {

        // Get total_estimate for the selected PO
        $stmtTotal = $conn->prepare("SELECT total_estimate, supplier_id FROM purchase_orders WHERE po_id = ?");
        $stmtTotal->bind_param("i", $po_id);
        $stmtTotal->execute();
        $stmtTotal->bind_result($po_total, $supplier_id);
        $stmtTotal->fetch();
        $stmtTotal->close();

        // Already used debit notes for this PO
        $stmtUsed = $conn->prepare("
            SELECT IFNULL(SUM(amount), 0)
            FROM credit_debit_notes
            WHERE reference_module = 'PurchaseOrder'
              AND reference_id = ?
              AND note_type = 'Debit'
        ");
        $stmtUsed->bind_param("i", $po_id);
        $stmtUsed->execute();
        $stmtUsed->bind_result($already_used);
        $stmtUsed->fetch();
        $stmtUsed->close();

        $remaining = $po_total - $already_used;

        if ($amount > $remaining) {
            $error = "❌ Debit Note PO limit se zyada hai. Remaining: " . number_format($remaining, 2);
        } else {
            // Insert Debit Note
            $sql = "INSERT INTO credit_debit_notes 
                    (note_type, reference_module, reference_id, amount, note_date, remarks, used_amount, status) 
                    VALUES ('Debit', 'PurchaseOrder', ?, ?, ?, ?, 0, 'Open')";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("idss", $po_id, $amount, $note_date, $remarks);

            if ($stmt->execute()) {
                $success = "✅ Debit Note successfully created.";

                // ===============================
                // CREATE JOURNAL ENTRY (Updated)
                // ===============================
                $stmtSupplier = $conn->prepare("SELECT supplier_name FROM suppliers WHERE supplier_id = ?");
                $stmtSupplier->bind_param("i", $supplier_id);
                $stmtSupplier->execute();
                $stmtSupplier->bind_result($supplier_name);
                $stmtSupplier->fetch();
                $stmtSupplier->close();

                $remarks_journal = "Debit Note for PO #" . $po_id . " | " . $remarks;
                $created_by = $_SESSION['user_id'] ?? null; // ensure session has user_id

                $stmtJournal = $conn->prepare("
                    INSERT INTO journal_entries
                        (transaction_type, reference_id, entry_date, description, created_by, remark)
                    VALUES
                        (?, ?, ?, ?, ?, ?)
                ");
                $transaction_type = "Debit Note";
                $stmtJournal->bind_param("sissis", $transaction_type, $po_id, $note_date, $remarks_journal, $created_by, $remarks);
                $stmtJournal->execute();
                $stmtJournal->close();

            } else {
                $error = "DB Error: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}
?>

<div class="content-wrapper">
    <section class="content-header">
        <h1>Add Debit Note</h1>
    </section>

    <section class="content">
        <div class="card">
            <div class="card-body">

                <?php if ($success): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label>Purchase Order</label>
                        <select name="po_id" class="form-control" required>
                            <option value="">-- Select Purchase Order --</option>
                            <?php foreach ($pos as $po): ?>
                                <option value="<?= $po['po_id'] ?>">
                                    <?= htmlspecialchars($po['po_number']) ?> (Total: <?= number_format($po['total_estimate'], 2) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Debit Note Amount</label>
                        <input type="number" step="0.01" name="amount" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label>Note Date</label>
                        <input type="date" name="note_date" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label>Remarks</label>
                        <input type="text" name="remarks" class="form-control">
                    </div>

                    <button type="submit" class="btn btn-primary">Create Debit Note</button>
                </form>

            </div>
        </div>
    </section>
</div>