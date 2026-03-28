<?php
ob_start();
session_start();

 
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';
require_once '../accounting_core/journal_helper.php';

/* =========================
   ACCESS CONTROL
========================= */
if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], ['Admin', 'Accountant'])) {
    die("Access denied.");
}

$created_by = $_SESSION['user_id'];
$error = "";

/* =========================
   FETCH PETTY CASH BUDGETS
========================= */
$budgets = [];
$budQ = $conn->query("
    SELECT budget_id, period_year, allocated_amount, committed_amount
    FROM budgets
    WHERE category = 'Petty Cash'
    ORDER BY period_year DESC
");
if ($budQ) {
    $budgets = $budQ->fetch_all(MYSQLI_ASSOC);
}

/* =========================
   FORM SUBMIT
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $budget_id        = (int)($_POST['budget_id'] ?? 0);
    $amount           = (float)($_POST['amount'] ?? 0);
    $payment_method   = $_POST['payment_method'] ?? '';
    $transaction_date = $_POST['transaction_date'] ?? '';
    $description      = trim($_POST['description'] ?? '');

    if (
        $budget_id <= 0 ||
        $amount <= 0 ||
        empty($payment_method) ||
        empty($transaction_date) ||
        empty($description)
    ) {
        $error = "All fields are required and amount must be greater than zero.";
    } else {

        /* =========================
           FETCH BUDGET
        ========================= */
        $bStmt = $conn->prepare("
            SELECT allocated_amount, committed_amount
            FROM budgets
            WHERE budget_id = ?
              AND category = 'Petty Cash'
            LIMIT 1
        ");
        $bStmt->bind_param("i", $budget_id);
        $bStmt->execute();
        $budget = $bStmt->get_result()->fetch_assoc();
        $bStmt->close();

        if (!$budget) {
            $error = "Invalid Petty Cash budget.";
        } elseif (($budget['committed_amount'] + $amount) > $budget['allocated_amount']) {
            $error = "Petty Cash budget exceeded.";
        } else {

            /* =========================
               TRANSACTION START
            ========================= */
            $conn->begin_transaction();

            try {

                /* =========================
                   INSERT PETTY CASH
                ========================= */
                $pcStmt = $conn->prepare("
                    INSERT INTO petty_cash_transactions
                    (budget_id, amount, payment_method, transaction_date, created_by, description)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $pcStmt->bind_param(
                    "idssis",
                    $budget_id,
                    $amount,
                    $payment_method,
                    $transaction_date,
                    $created_by,
                    $description
                );

                if (!$pcStmt->execute()) {
                    throw new Exception("Petty cash insert failed");
                }

                $pettyCashId = $pcStmt->insert_id;
                $pcStmt->close();

                /* =========================
                   CREATE JOURNAL ENTRY
                ========================= */
                createJournalEntry(
    $conn,
    'Petty Cash',
    $pettyCashId,
    $transaction_date,
    'Petty Cash Expense - ' . $description,
    $created_by,
    [
        [
            'account_name' => 'Petty Cash Expense',
            'debit'  => $amount,
            'credit' => 0,
            'remark' => 'Petty Cash: ' . $description
        ],
        [
            'account_name' => $payment_method, // Cash / Bank
            'debit'  => 0,
            'credit' => $amount,
            'remark' => 'Petty Cash Payment: ' . $description
        ]
    ]
);

                /* =========================
                   UPDATE BUDGET
                ========================= */
                $updStmt = $conn->prepare("
                    UPDATE budgets
                    SET committed_amount = committed_amount + ?
                    WHERE budget_id = ?
                ");
                $updStmt->bind_param("di", $amount, $budget_id);
                $updStmt->execute();
                $updStmt->close();

                /* =========================
                   COMMIT
                ========================= */
                $conn->commit();

                header("Location: petty_cash_transactions_list.php?added=1");
                exit;

            } catch (Exception $e) {
                $conn->rollback();
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar_ap.php';
?>

<style>
.content-wrapper {
    margin-left: 240px;
    padding: 25px;
}
.card {
    max-width: 800px;
    margin: auto;
    padding: 25px;
}
</style>

<div class="content-wrapper">
<div class="card shadow-sm">

<h4 class="mb-4">Add Petty Cash Transaction</h4>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="post" class="row g-3">

<div class="col-md-6">
<label>Petty Cash Budget (Year) *</label>
<select name="budget_id" class="form-select" required>
<option value="">-- Select Year --</option>
<?php foreach ($budgets as $b): ?>
<option value="<?= $b['budget_id'] ?>">
<?= $b['period_year'] ?> (Allocated: <?= number_format($b['allocated_amount'],2) ?>)
</option>
<?php endforeach; ?>
</select>
</div>

<div class="col-md-6">
<label>Transaction Date *</label>
<input type="date" name="transaction_date" class="form-control" required>
</div>

<div class="col-md-6">
<label>Amount *</label>
<input type="number" step="0.01" name="amount" class="form-control" required>
</div>

<div class="col-md-6">
<label>Payment Method *</label>
<select name="payment_method" class="form-select" required>
<option value="">-- Select --</option>
<option value="Cash">Cash</option>
<option value="Bank">Bank</option>
</select>
</div>

<div class="col-md-12">
<label>Description *</label>
<textarea name="description" class="form-control" rows="3" required></textarea>
</div>

<div class="col-md-12">
<button class="btn btn-primary">Save</button>
<a href="petty_cash_transactions_list.php" class="btn btn-secondary">Back</a>
</div>

</form>

</div>
</div>

<?php
require_once '../../includes/footer.php';
ob_end_flush();
?>
