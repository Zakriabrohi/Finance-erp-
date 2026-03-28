<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

$success = '';
$error = '';

// Fetch all invoices including Paid ones for search
$invoices = [];
$invSql = "SELECT ci.invoice_id, ci.invoice_number, ci.total_amount, c.client_name
           FROM customer_invoices ci
           JOIN clients c ON ci.client_id = c.client_id
           WHERE ci.status IN ('Pending','Approved','Paid')
           ORDER BY ci.invoice_date DESC";
$invRes = $conn->query($invSql);
if ($invRes) {
    while ($row = $invRes->fetch_assoc()) {
        $invoices[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $invoice_id = $_POST['invoice_id'];
    $amount     = (float)$_POST['amount'];
    $note_date  = $_POST['note_date'];
    $remarks    = $_POST['remarks'];

    if ($amount <= 0) {
        $error = "Amount must be greater than zero.";
    } else {

        $conn->begin_transaction();

        try {
            // --- Insert Credit Note ---
            $sql = "INSERT INTO credit_debit_notes 
                    (note_type, reference_module, reference_id, amount, note_date, remarks, used_amount, status) 
                    VALUES ('Credit', 'Customer', ?, ?, ?, ?, 0, 'Open')";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("idss", $invoice_id, $amount, $note_date, $remarks);
            $stmt->execute();
            $credit_note_id = $conn->insert_id;
            $stmt->close();

            // --- Fetch client info ---
            $invQuery = "SELECT ci.client_id, c.client_name 
                         FROM customer_invoices ci 
                         JOIN clients c ON ci.client_id = c.client_id 
                         WHERE ci.invoice_id = ?";
            $invStmt = $conn->prepare($invQuery);
            $invStmt->bind_param("i", $invoice_id);
            $invStmt->execute();
            $invStmt->bind_result($client_id, $client_name);
            $invStmt->fetch();
            $invStmt->close();

            if (empty($client_name)) {
                throw new Exception("Client not found for selected invoice.");
            }

            $description = "Credit Note ID $credit_note_id applied to Invoice ID $invoice_id";
            $transaction_type = "Credit Note";
            $created_by = $_SESSION['user_id'] ?? 0;

            // --- Insert into journal_entries ---
            $journal_sql = "INSERT INTO journal_entries 
                            (transaction_type, reference_id, entry_date, description, created_by) 
                            VALUES (?, ?, ?, ?, ?)";
            $journal_stmt = $conn->prepare($journal_sql);
            $journal_stmt->bind_param("sissi", $transaction_type, $credit_note_id, $note_date, $description, $created_by);
            $journal_stmt->execute();
            $journal_id = $conn->insert_id;
            $journal_stmt->close();

            // --- Insert Debit Line: Sales Return ---
            $line_sql = "INSERT INTO journal_lines 
                         (journal_id, account_name, debit, credit, remark, cli_sup_names) 
                         VALUES (?, ?, ?, ?, ?, ?)";

            $stmtLine = $conn->prepare($line_sql);

            $sales_return_account = "Sales Return"; // must exist in chart_of_accounts
            $debit  = $amount;
            $credit = 0;

            $stmtLine->bind_param(
                "isdsss",
                $journal_id,
                $sales_return_account,
                $debit,
                $credit,
                $description,
                $client_name
            );
            $stmtLine->execute();

            // --- Insert Credit Line: Credit Note Payable ---
           $ar_account = "Credit Note Payable - " . $client_name;
$debit  = 0;
$credit = $amount;
            $stmtLine->bind_param(
                "isdsss",
                $journal_id,
                $ar_account,
                $debit,
                $credit,
                $description,
                $client_name
            );
            $stmtLine->execute();

            $stmtLine->close();

            $conn->commit();
            $success = "Credit Note successfully added and journal entry created correctly!";

        } catch (Exception $e) {
            $conn->rollback();
            $error = "Error: " . $e->getMessage();
        }
    }
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar_ar.php';
?>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<style>
.content-wrapper {
    margin-top: 70px;
    margin-left: 240px;
    padding: 20px;
    min-height: calc(100vh - 70px);
}
</style>

<div class="content-wrapper">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-xl-6 col-lg-7 col-md-9 col-sm-12">

                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white text-center">
                        <h5 class="mb-0">Add Credit Note (Customer)</h5>
                    </div>

                    <div class="card-body">

                        <?php if ($success): ?>
                            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                        <?php endif; ?>

                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <form method="POST">

                            <div class="mb-3">
                                <label class="form-label">Search Invoice</label>
                                <select name="invoice_id" id="invoice_id" class="form-select" required>
                                    <option value="">-- Search Invoice --</option>
                                    <?php foreach ($invoices as $inv): ?>
                                        <option value="<?= $inv['invoice_id'] ?>">
                                            <?= htmlspecialchars($inv['invoice_number']) ?> 
                                            (<?= htmlspecialchars($inv['client_name']) ?>)
                                            - Amount: <?= number_format($inv['total_amount'], 2) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Credit Amount</label>
                                <input type="number" step="0.01" name="amount" class="form-control" placeholder="Enter credit amount" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Credit Note Date</label>
                                <input type="date" name="note_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Remarks (Optional)</label>
                                <textarea name="remarks" class="form-control" rows="3" placeholder="Reason / description"></textarea>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="list_notes.php" class="btn btn-secondary">⬅ Back</a>
                                <button type="submit" class="btn btn-success">💾 Save Credit Note</button>
                            </div>

                        </form>

                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    $('#invoice_id').select2({
        placeholder: "-- Search Invoice --",
        allowClear: true,
        width: '100%'
    });
});
</script>

<?php require_once '../../includes/footer.php'; ?>