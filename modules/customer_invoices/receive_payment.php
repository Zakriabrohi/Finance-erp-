<?php
session_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/finance-erp/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/auth_check.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/finance-erp/modules/accounting_core/journal_helper.php';

/* =========================
   AUTO REFERENCE (AJAX)
========================= */
if (isset($_GET['action']) && $_GET['action'] === 'get_reference') {
    $method = $_GET['method'] ?? '';

    

    if ($method === 'Cash') {
        $q = $conn->query("SELECT reference_no FROM customer_payments WHERE reference_no LIKE 'ARC-%' ORDER BY payment_id DESC LIMIT 1");
        $last = ($q && $q->num_rows) ? $q->fetch_assoc()['reference_no'] : 'ARC-000000';
        $num  = (int)preg_replace('/\D/', '', $last) + 1;
        echo 'ARC-' . str_pad($num, 6, '0', STR_PAD_LEFT);
        exit;
    }

    if ($method === 'Bank') {
        $q = $conn->query("SELECT reference_no FROM customer_payments WHERE reference_no LIKE 'ARB-%' ORDER BY payment_id DESC LIMIT 1");
        $last = ($q && $q->num_rows) ? $q->fetch_assoc()['reference_no'] : 'ARB-000000';
        $num  = (int)preg_replace('/\D/', '', $last) + 1;
        echo 'ARB-' . str_pad($num, 6, '0', STR_PAD_LEFT);
        exit;
    }
    exit;
}

/* =========================
   FETCH INVOICE
========================= */
$invoice_id = (int)($_GET['id'] ?? 0);
if (!$invoice_id) die("Invalid Invoice");

$stmt = $conn->prepare("SELECT * FROM customer_invoices WHERE invoice_id=?");
$stmt->bind_param("i", $invoice_id);
$stmt->execute();
$invoice = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$invoice) die("Invoice Not Found");

/* =========================
   TOTAL PAID
========================= */
$stmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) AS paid FROM customer_payments WHERE invoice_id=?");
$stmt->bind_param("i", $invoice_id);
$stmt->execute();
$total_paid = $stmt->get_result()->fetch_assoc()['paid'];
$stmt->close();

$remaining = (float)$invoice['total_amount'] - (float)$total_paid;

/* =========================
   🔥 FETCH CREDIT NOTES FOR THIS CLIENT (NEW)
========================= */
$credit_notes = [];
$client_id = (int)$invoice['client_id'];

$cnSql = "
SELECT note_id, amount, used_amount, (amount - used_amount) AS remaining_amount
FROM credit_debit_notes
WHERE note_type='Credit'
  AND reference_module='Customer'
  AND status IN ('Open','Partially Used')
  AND (amount - used_amount) > 0
  AND reference_id IN (
        SELECT invoice_id FROM customer_invoices WHERE client_id = ?
  )
";
$stmt = $conn->prepare($cnSql);
$stmt->bind_param("i", $client_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $credit_notes[] = $row;
}
$stmt->close();

/* =========================
   GENERATE PAYMENT NUMBER
========================= */
$q = $conn->query("
    SELECT payment_number 
    FROM customer_payments 
    WHERE payment_number REGEXP '^RP-[0-9]+$'
    ORDER BY payment_id DESC 
    LIMIT 1
");
$last_payment = ($q && $q->num_rows) ? $q->fetch_assoc()['payment_number'] : 'RP-000';
$num = (int)str_replace('RP-', '', $last_payment) + 1;
$payment_number_auto = 'RP-' . str_pad($num, 3, '0', STR_PAD_LEFT);

/* =========================
   FORM SUBMIT
========================= */
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $amount         = (float)($_POST['amount'] ?? 0);
    $payment_date   = $_POST['payment_date'] ?? '';
    $payment_method = $_POST['payment_method'] ?? '';
    $reference_no   = $_POST['reference_no'] ?? '';
    $bank_name      = $_POST['bank_name'] ?? '';
    $chack_no       = $_POST['chack_no'] ?? '';
    $remark         = trim($_POST['remark'] ?? '');
    $created_by     = (int)($_SESSION['user_id'] ?? 0);

    // 🔥 Credit note inputs (NEW)
    $credit_note_id = (int)($_POST['credit_note_id'] ?? 0);
    $credit_amount  = (float)($_POST['credit_amount'] ?? 0);

    if ($amount < 0 || $amount > $remaining) {
        $error = "Invalid payment amount.";
    } elseif (!$payment_date) {
        $error = "Payment date is required.";
    } elseif ($amount > 0 && (!$payment_method || !$reference_no)) {
        $error = "Payment method and reference are required.";
    } elseif ($payment_method === 'Bank' && $amount > 0 && (!$bank_name || !$chack_no)) {
        $error = "Bank name and cheque number are required.";
    } elseif ($amount <= 0 && $credit_amount <= 0) {
        $error = "Enter cash/bank amount or credit note amount.";
    }

    if (!$error) {
        $conn->begin_transaction();
        try {

            $total_received = $amount;

            /* =========================
               APPLY CREDIT NOTE (NEW)
            ========================== */
            if ($credit_note_id && $credit_amount > 0) {

                $stmt = $conn->prepare("SELECT amount, used_amount FROM credit_debit_notes WHERE note_id=? FOR UPDATE");
                $stmt->bind_param("i", $credit_note_id);
                $stmt->execute();
                $cn = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                $cn_remaining = $cn['amount'] - $cn['used_amount'];

                if ($credit_amount > $cn_remaining) {
                    throw new Exception("Credit amount exceeds available credit note.");
                }

                $new_used = $cn['used_amount'] + $credit_amount;
                $cn_status = ($new_used >= $cn['amount']) ? 'Closed' : 'Partially Used';

                $stmt = $conn->prepare("UPDATE credit_debit_notes SET used_amount=?, status=? WHERE note_id=?");
                $stmt->bind_param("dsi", $new_used, $cn_status, $credit_note_id);
                $stmt->execute();
                $stmt->close();

                $total_received += $credit_amount;

/* 🔥 INSERT CREDIT NOTE AS PAYMENT */
$stmt = $conn->prepare("
    INSERT INTO customer_payments
    (payment_number, invoice_id, amount, payment_date, payment_method, reference_no, bank_name, chack_no)
    VALUES (?, ?, ?, ?, ?, ?, '', '')
");

$credit_payment_number = 'RP-CN-' . str_pad($credit_note_id, 3, '0', STR_PAD_LEFT);
$credit_method = 'Credit Note';
$credit_reference = 'CN-' . $credit_note_id;

$stmt->bind_param(
    "sidsss",
    $credit_payment_number,
    $invoice_id,
    $credit_amount,
    $payment_date,
    $credit_method,
    $credit_reference
);

$stmt->execute();
$stmt->close();
            }

            /* =========================
               INSERT PAYMENT (UNCHANGED)
            ========================== */
            if ($amount > 0) {
                $stmt = $conn->prepare("
                    INSERT INTO customer_payments
                    (payment_number, invoice_id, amount, payment_date, payment_method, reference_no, bank_name, chack_no)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->bind_param(
                    "sidsssss",
                    $payment_number_auto,
                    $invoice_id,
                    $amount,
                    $payment_date,
                    $payment_method,
                    $reference_no,
                    $bank_name,
                    $chack_no
                );
                $stmt->execute();
                $payment_id = $stmt->insert_id;
                $stmt->close();
            } else {
                $payment_id = 0;
            }

            /* =========================
               UPDATE INVOICE STATUS & HANDLE BAD DEBT (UNCHANGED)
            ========================== */
            $new_remaining = $remaining - $total_received;
            $current_status = $invoice['status'];

            if ($current_status === 'BadDebt') {
                if ($new_remaining <= 0) {
                    $status = 'Paid';
                    mysqli_query($conn, "
                        UPDATE bad_debts
                        SET status='Recovered', date_recovered=CURDATE()
                        WHERE invoice_id={$invoice_id} AND status='Marked'
                    ");
                } else {
                    $status = 'BadDebt';
                }
            } else {
                $status = ($new_remaining <= 0) ? 'Paid' : 'Partial';
            }

            $stmt = $conn->prepare("UPDATE customer_invoices SET status=? WHERE invoice_id=?");
            $stmt->bind_param("si", $status, $invoice_id);
            $stmt->execute();
            $stmt->close();

            /* =========================
               JOURNAL ENTRY (UNCHANGED)
            ========================== */
            if ($amount > 0) {
                $cash_account = ($payment_method === 'Cash') ? 'Cash' : 'Bank';

                $journal_lines = [
                    [
                        'account_name' => $cash_account,
                        'debit'        => $amount,
                        'credit'       => 0,
                        'remark'       => "Customer Payment {$invoice['invoice_number']} ({$payment_number_auto})"
                    ],
                    [
                        'account_name'  => 'Accounts Receivable',
                        'debit'         => 0,
                        'credit'        => $amount,
                        'remark'        => "Invoice {$invoice['invoice_number']} ({$payment_number_auto})"
                    ]
                ];

                createJournalEntry(
                    $conn,
                    'Customer Payment',
                    $payment_id,
                    $payment_date,
                    "Payment for Invoice {$invoice['invoice_number']} ({$payment_number_auto})",
                    $created_by,
                    $journal_lines,
                    ''
                );
            }

            $conn->commit();
            header("Location:list_invoices.php?id=" . $invoice_id);
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            $error = "Payment save failed: " . $e->getMessage();
        }
    }
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar_ar.php';
?>

<div class="content-wrapper" style="margin-left:240px;padding:25px;">
    <div class="card p-4 shadow-sm">

        <h4>Receive Payment</h4>
        <p><strong>Invoice #:</strong> <?= htmlspecialchars($invoice['invoice_number']) ?></p>

        <div class="alert alert-info">
        Total: <?= number_format($invoice['total_amount'], 2) ?> |
        Paid: <span id="paid_amount"><?= number_format($total_paid, 2) ?></span> |
        Remaining: <span id="remaining_amount"><?= number_format($remaining, 2) ?></span>
    </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" class="row g-3">

            <div class="col-md-3">
                <label>Amount (Cash/Bank)</label>
                <input type="number" step="0.01" max="<?= $remaining ?>" name="amount" class="form-control">
            </div>

            <div class="col-md-3">
                <label>Payment Date *</label>
                <input type="date" name="payment_date" value="<?= date('Y-m-d') ?>" class="form-control" required>
            </div>

            <div class="col-md-3">
                <label>Payment Method</label>
                <select name="payment_method" id="payment_method" class="form-select">
                    <option value="">-- Select --</option>
                    <option value="Cash">Cash</option>
                    <option value="Bank">Bank</option>
                </select>
            </div>

            <div class="col-md-3">
                <label>Reference No</label>
                <input class="form-control" id="reference_no" name="reference_no" readonly>
            </div>

            <div class="col-md-6">
                <label>Apply Credit Note</label>
                <select name="credit_note_id" class="form-select">
                    <option value="">-- Select Credit Note --</option>
                    <?php foreach ($credit_notes as $cn): ?>
                        <option value="<?= $cn['note_id'] ?>">
                            CN-<?= $cn['note_id'] ?> | Remaining: <?= number_format($cn['remaining_amount'], 2) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label>Credit Amount</label>
                <input type="number" step="0.01" name="credit_amount" class="form-control">
            </div>

            <div class="col-md-6">
                <label>Bank Name</label>
                <select class="form-select" name="bank_name" id="bank_name" disabled>
                    <option value="">-- Select Bank --</option>
                    <option>National Bank of Pakistan (NBP)</option>
                    <option>Allied Bank Limited (ABL)</option>
                    <option>Askari Bank Limited</option>
                    <option>Bank Alfalah Limited</option>
                    <option>Bank Al-Habib Limited</option>
                    <option>Faysal Bank Limited</option>
                    <option>Habib Bank Limited (HBL)</option>
                    <option>Meezan Bank Limited</option>
                    <option>Standard Chartered Bank (Pakistan)</option>
                    <option>United Bank Limited (UBL)</option>
                    <option>BankIslami Pakistan Limited</option>
                    <option>MCB Islamic Bank Limited</option>
                </select>
            </div>

            <div class="col-md-6">
                <label>Cheque No</label>
                <input class="form-control" name="chack_no" id="chack_no" disabled>
            </div>

            <div class="col-12">
                <button class="btn btn-primary">Save Payment</button>
                <a href="view_invoice.php?id=<?= $invoice_id ?>" class="btn btn-secondary ms-2">Cancel</a>
            </div>

        </form>
    </div>
</div>

<script>
    const methodSelect = document.getElementById('payment_method');
    const refInput = document.getElementById('reference_no');
    const bank = document.getElementById('bank_name');
    const chk = document.getElementById('chack_no');

    methodSelect.addEventListener('change', function() {
        const method = this.value;
        if (!method) {
            refInput.value = '';
            return;
        }

        fetch('/finance-erp/modules/customer_invoices/receive_payment.php?action=get_reference&method=' + method)
            .then(r => r.text())
            .then(ref => refInput.value = ref);

        if (method === 'Bank') {
            bank.disabled = false;
            chk.disabled = false;
        } else {
            bank.disabled = true;
            chk.disabled = true;
            bank.value = '';
            chk.value = '';
        } 
    });
</script>

<script>
const creditSelect = document.querySelector('select[name="credit_note_id"]');
const creditInput  = document.querySelector('input[name="credit_amount"]');

const totalInvoice = <?= $invoice['total_amount'] ?>;
const cashPaid = <?= $total_paid ?>;

function updateTotals() {
    let creditValue = parseFloat(creditInput.value) || 0;
    let paid = cashPaid + creditValue;
    let remaining = totalInvoice - paid;

    document.getElementById('paid_amount').textContent = paid.toFixed(2);
    document.getElementById('remaining_amount').textContent = remaining.toFixed(2);

    // prevent credit amount exceeding remaining
    if (creditValue > (totalInvoice - cashPaid)) {
        creditInput.value = (totalInvoice - cashPaid).toFixed(2);
        updateTotals();
    }
}

// Reset credit amount on selection change
creditSelect.addEventListener('change', function() {
    creditInput.value = 0;
    updateTotals();
});

// Update totals when typing credit amount
creditInput.addEventListener('input', updateTotals);
</script>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/footer.php'; ?>