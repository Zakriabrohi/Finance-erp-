<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';
require_once '../accounting_core/journal_helper.php';




// ---------------------------
// AUTO GENERATE REFERENCE
// ---------------------------
if (isset($_GET['action']) && $_GET['action'] === 'get_reference') {
    $method = $_GET['method'] ?? '';

    if ($method === 'Cash') {
        $q = $conn->query("SELECT reference_no FROM payment_vouchers WHERE reference_no LIKE 'CASH-%' ORDER BY voucher_id DESC LIMIT 1");
        $n = ($q && $q->num_rows) ? (int)preg_replace('/\D/', '', $q->fetch_assoc()['reference_no']) : 0;
        echo 'CASH-' . str_pad($n + 1, 6, '0', STR_PAD_LEFT);
    }

    if ($method === 'Bank') {
        $q = $conn->query("SELECT reference_no FROM payment_vouchers WHERE reference_no LIKE 'BNK-%' ORDER BY voucher_id DESC LIMIT 1");
        $n = ($q && $q->num_rows) ? (int)preg_replace('/\D/', '', $q->fetch_assoc()['reference_no']) : 0;
        echo 'BNK-' . str_pad($n + 1, 6, '0', STR_PAD_LEFT);
    }
    exit;
}

// ---------------------------
// FETCH OPEN PURCHASE ORDERS
// ---------------------------
$pos = [];
$sql = "
SELECT 
    po.po_id, po.po_number, po.po_date, po.supplier_id,
    s.supplier_name,
    po.total_estimate,
    COALESCE(SUM(pv.amount),0) AS paid,
    (po.total_estimate - COALESCE(SUM(pv.amount),0)) AS remaining
FROM purchase_orders po
JOIN suppliers s ON s.supplier_id = po.supplier_id
LEFT JOIN payment_vouchers pv ON pv.po_id = po.po_id
WHERE po.status='Approved'
GROUP BY po.po_id
HAVING remaining > 0
ORDER BY po.po_date DESC
";
$r = $conn->query($sql);
if ($r) $pos = $r->fetch_all(MYSQLI_ASSOC);

// ---------------------------
// AUTO VOUCHER NUMBER
// ---------------------------
$q = $conn->query("SELECT voucher_number FROM payment_vouchers ORDER BY voucher_id DESC LIMIT 1");
$n = ($q && $q->num_rows) ? (int)str_replace('PV-', '', $q->fetch_assoc()['voucher_number']) : 0;
$voucher_number = 'PV-' . str_pad($n + 1, 5, '0', STR_PAD_LEFT);

// ---------------------------
// FORM SUBMIT
// ---------------------------
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ---------------------------
    // CSRF VALIDATION
    // ---------------------------

    $supplier_id    = intval($_POST['supplier_id'] ?? 0);
    $po_id          = intval($_POST['po_id'] ?? 0);
    $payment_date   = $_POST['payment_date'] ?? '';
    $due_date       = $_POST['due_date'] ?? '';
    $amount         = floatval($_POST['amount'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? '';
    $reference_no   = $_POST['reference_no'] ?? '';
    $bank_name      = $_POST['bank_name'] ?? '';
    $chack_no       = $_POST['chack_no'] ?? '';
    $description    = trim($_POST['description'] ?? '');
    $remark         = trim($_POST['remark'] ?? '');
    $created_by     = $_SESSION['user_id'];

    // VALIDATION
    if (!$supplier_id || !$po_id || !$payment_method || !$reference_no || !$amount || !$description || !$remark) {
        $error = "All required fields must be filled.";
    }
    if ($payment_method === 'Bank' && (!$bank_name || !$chack_no)) {
        $error = "Bank name and cheque number are required for bank payment.";
    }

    if (!$error) {
        // CHECK REMAINING AMOUNT
        $chk = $conn->prepare("
            SELECT (po.total_estimate - COALESCE(SUM(pv.amount),0)) AS rem
            FROM purchase_orders po
            LEFT JOIN payment_vouchers pv ON pv.po_id = po.po_id
            WHERE po.po_id=? GROUP BY po.po_id
        ");
        $chk->bind_param("i", $po_id);
        $chk->execute();
        $rem = $chk->get_result()->fetch_assoc()['rem'] ?? 0;
        $chk->close();

        if ($amount > $rem) $error = "Amount exceeds remaining balance.";
    }

    if (!$error) {
        $remaining = $rem - $amount;
        $status = ($remaining == 0) ? 'Paid' : 'Partial';

        $conn->begin_transaction();
        try {
            // --- INSERT PAYMENT VOUCHER ---
            $ins = $conn->prepare("
                INSERT INTO payment_vouchers
                (voucher_number, supplier_id, po_id, payment_date, due_date,
                 payment_method, reference_no, amount, status,
                 created_by, paid_amount, remaining_amount,
                 description, remark, Bank_name, chack_no)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            $ins->bind_param(
                "siissssdsiddssss",
                $voucher_number,
                $supplier_id,
                $po_id,
                $payment_date,
                $due_date,
                $payment_method,
                $reference_no,
                $amount,
                $status,
                $created_by,
                $amount,
                $remaining,
                $description,
                $remark,
                $bank_name,
                $chack_no
            );
            $ins->execute();
            $voucher_id = $ins->insert_id;
            $ins->close();

            $cash_name = ($payment_method === 'Cash')
                ? getAccountNameByCode($conn, '1000')
                : getAccountNameByCode($conn, '1100');

            $ap_name = getAccountNameByCode($conn, '2000');

            // 1. You have $po_id from the form submission
            $po_id = intval($_POST['po_id'] ?? 0);

            // 2. Fetch PO number for this payment voucher
            $po_number = '';
            if ($po_id > 0) {
                $stmt = $conn->prepare("SELECT po_number FROM purchase_orders WHERE po_id = ? LIMIT 1");
                $stmt->bind_param("i", $po_id);
                $stmt->execute();
                $po_number = $stmt->get_result()->fetch_assoc()['po_number'] ?? '';
                $stmt->close();
            }

            // 3. Define $lines array with PV and PO numbers
            $lines = [
                [
                    'account_name' => $ap_name,
                    'debit'        => $amount,
                    'credit'       => 0,
                    'remark'       => "Payment Voucher - {$voucher_number}"  // PV number
                ],
                [
                    'account_name' => $cash_name,
                    'debit'        => 0,
                    'credit'       => $amount,
                    'remark'       => "PO Payment - {$po_number}"           // PO number
                ]
            ];

            $supplier_name = '';
            if ($supplier_id > 0) {
                $stmt = $conn->prepare("SELECT supplier_name FROM suppliers WHERE supplier_id = ? LIMIT 1");
                $stmt->bind_param("i", $supplier_id);
                $stmt->execute();
                $supplier_name = $stmt->get_result()->fetch_assoc()['supplier_name'] ?? '';
                $stmt->close();
            }

            // 4. Pass $lines to createJournalEntry
            createJournalEntry(
                $conn,
                'Payment Voucher',
                (int)$voucher_id,
                $payment_date,
                "PV {$voucher_number}",
                (int)$created_by,
                $lines,
                $supplier_name
            );


            // Pass to journal


            $conn->commit();
            header("Location: list_vouchers.php?msg=voucher_created");
            exit;
        } catch (Exception $ex) {
            $conn->rollback();
            $error = "Save failed: " . $ex->getMessage();
        }
    }
}

// HEADER & SIDEBAR
require_once '../../includes/header.php';
require_once '../../includes/sidebar_ap.php';
?>

<div class="content-wrapper">
    <div class="card p-4">

        <div class="d-flex justify-content-between align-items-center mb-4">


            <!-- RIGHT: LOGO -->
            <div>
                <img src="../../assets/images/logo.png"
                    alt="Logo"
                    style="height:60px;">
            </div>

            <!-- LEFT: PETTY CASH BUTTON -->
            <div>
                <a href="add_petty_cash_transaction.php" class="btn btn-success">
                    ? Petty Cash
                </a>
            </div>
        </div>
        <h4>Create Payment Voucher</h4>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" class="row g-3">

            <div class="col-md-4">
                <label>Voucher No</label>
                <input class="form-control" value="<?= $voucher_number ?>" readonly>
            </div>

            <div class="col-md-4">
                <label>Reference Number</label>
                <input class="form-control" id="reference_no" name="reference_no" readonly required>
            </div>

            <div class="col-md-4">
                <label>Payment Method *</label>
                <select class="form-select" name="payment_method" id="payment_method" required>
                    <option value="">-- Select --</option>
                    <option value="Cash">Cash</option>
                    <option value="Bank">Bank</option>
                </select>
            </div>

            <div class="col-md-6">
                <label>Supplier</label>
                <input class="form-control" id="supplier_name" readonly>
                <input type="hidden" name="supplier_id" id="supplier_id">
            </div>

            <div class="col-md-6">
                <label>Purchase Order *</label>
                <select class="form-select" name="po_id" id="po_id" required>
                    <option value="">-- Select PO --</option>
                    <?php foreach ($pos as $p): ?>
                        <option
                            value="<?= $p['po_id'] ?>"
                            data-supplier="<?= $p['supplier_id'] ?>"
                            data-name="<?= htmlspecialchars($p['supplier_name']) ?>"
                            data-date="<?= $p['po_date'] ?>"
                            data-rem="<?= $p['remaining'] ?>">
                            <?= $p['po_number'] ?> (Remaining: <?= number_format($p['remaining'], 2) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label>Payment Date</label>
                <input type="date" class="form-control" name="payment_date" id="payment_date" required>
            </div>

            <div class="col-md-4">
                <label>Due Date</label>
                <input type="date" class="form-control" name="due_date" id="due_date" required>
            </div>

            <div class="col-md-4">
                <label>Amount</label>
                <input type="number" step="0.01" class="form-control" name="amount" id="amount" required>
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

            <div class="col-md-6">
                <label>Description</label>
                <input class="form-control" name="description" required>
            </div>

            <div class="col-md-6">
                <label>Remark</label>
                <input class="form-control" name="remark" required>
            </div>

            <div class="col-12">
                <button class="btn btn-primary">Save Voucher</button>
            </div>

        </form>

    </div>
</div>

<script>
    document.getElementById('payment_method').addEventListener('change', function() {

        let method = this.value;
        if (!method) return;

        fetch(`add_voucher.php?action=get_reference&method=${method}`)
            .then(r => r.text())
            .then(ref => document.getElementById('reference_no').value = ref);

        let bank = document.getElementById('bank_name');
        let chk = document.getElementById('chack_no');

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

    document.getElementById('po_id').addEventListener('change', function() {

        let o = this.options[this.selectedIndex];
        if (!o.value) return;

        document.getElementById('supplier_id').value = o.dataset.supplier;
        document.getElementById('supplier_name').value = o.dataset.name;
        document.getElementById('amount').value = o.dataset.rem;

        let d = new Date(o.dataset.date);
        d.setDate(d.getDate() + 30);
        document.getElementById('due_date').value = d.toISOString().slice(0, 10);
    });
</script>