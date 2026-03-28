<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../accounting_core/journal_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die('Invalid Request');
}

$invoice_id = (int)($_POST['invoice_id'] ?? 0);
if ($invoice_id <= 0) {
    die('Invalid Invoice ID');
}

/* =========================
   FETCH INVOICE + CLIENT
========================= */
$check = mysqli_query($conn, "
    SELECT invoice_id, client_id, status 
    FROM customer_invoices 
    WHERE invoice_id = $invoice_id
");

if (mysqli_num_rows($check) === 0) {
    die('Invoice does not exist');
}

$invoice_data = mysqli_fetch_assoc($check);

/* 🔹 Calculate remaining amount */
$sql = "
SELECT
    ci.invoice_id,
    ci.client_id,
    ci.total_amount,
    IFNULL(p.total_paid,0) AS total_paid,
    (ci.total_amount - IFNULL(p.total_paid,0)) AS remaining_amount
FROM customer_invoices ci
LEFT JOIN (
    SELECT invoice_id, SUM(amount) total_paid
    FROM customer_payments
    GROUP BY invoice_id
) p ON p.invoice_id = ci.invoice_id
WHERE ci.invoice_id = $invoice_id
";

$res = mysqli_query($conn, $sql);
$invoice_data = mysqli_fetch_assoc($res);

if (!$invoice_data || $invoice_data['remaining_amount'] <= 0) {
    die('Nothing to mark as bad debt');
}

$client_id = (int)$invoice_data['client_id'];
$amount    = (float)$invoice_data['remaining_amount'];

/* =========================
   FETCH CLIENT NAME
========================= */
$stmt = $conn->prepare("SELECT client_name FROM clients WHERE client_id = ?");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$client_name = $row['client_name'] ?? 'Client ID: ' . $client_id;

/* =========================
   START TRANSACTION
========================= */
mysqli_begin_transaction($conn);

try {
    $created_by = $_SESSION['user_id'] ?? 0;

    /* 🔹 Update invoice status */
    $update = mysqli_query($conn, "
        UPDATE customer_invoices 
        SET status = 'BadDebt' 
        WHERE invoice_id = $invoice_id
    ");
    if (!$update) throw new Exception(mysqli_error($conn));

    /* 🔹 Insert into bad_debts table */
    $status = 'Marked';

$insert = mysqli_query($conn, "
    INSERT INTO bad_debts (invoice_id, amount, status, date_marked)
    VALUES (
        $invoice_id,
        $amount,
        '$status',
        CURDATE()
    )
");

    if (!$insert) throw new Exception(mysqli_error($conn));

    /* 🔹 Get account names from chart_of_accounts */
    $badDebtAccount = getAccountNameByCode($conn, '5400'); // Bad Debt Expense
    $arAccount      = getAccountNameByCode($conn, '1200'); // Accounts Receivable

    if (!$badDebtAccount || !$arAccount) {
        throw new Exception("Account name missing in chart_of_accounts");
    }

    /* 🔹 Prepare Journal Lines */
    $journal_lines = [
        [
            'account_name'  => $badDebtAccount,   // “Bad Debt Expense”
            'debit'         => $amount,
            'credit'        => 0,
            'remark'        => 'Bad Debt Expense',
            'cli_sup_names' => ''                 // client name not needed here
        ],
        [
            'account_name'  => $arAccount . '-' . $client_name, // “Accounts Receivable-Umer”
            'debit'         => 0,
            'credit'        => $amount,
            'remark'        => 'Accounts Receivable - ' . $client_name,
            'cli_sup_names' => ''   // empty, name included in account_name
        ]
    ];

    /* 🔹 Create Journal Entry */
    createJournalEntry(
        $conn,
        'BadDebt',                       // transaction_type
        $invoice_id,                     // reference_id
        date('Y-m-d'),                   // entry_date
        'Bad debt written off against Invoice #' . $invoice_id, // description
        $created_by,
        $journal_lines,
        '' // global cli_sup_name not needed
    );

    /* 🔹 Commit Transaction */
    mysqli_commit($conn);

    header("Location: list_bad_debts.php?success=1");
    exit;

} catch (Exception $e) {
    mysqli_rollback($conn);
    die("Bad Debt Failed: " . $e->getMessage());
}
