<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/finance-erp/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/auth_check.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/finance-erp/modules/accounting_core/journal_helper.php';

// Get data from POST
$expense_name    = trim($_POST['expense_name'] ?? '');
$category_id     = (int)($_POST['category_id'] ?? 0);
$subcategory_id  = (int)($_POST['subcategory_id'] ?? 0);
$account_id      = (int)($_POST['account_id'] ?? 0);
$amount          = (float)($_POST['amount'] ?? 0);
$expense_date    = $_POST['expense_date'] ?? date('Y-m-d');
$created_by      = $_SESSION['user_id'] ?? 1;

// Insert into expenses
$stmt = $conn->prepare("
    INSERT INTO expenses
    (expense_name, expense_date, amount, account_id, subcategory_id, created_by)
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->bind_param("ssdiis", $expense_name, $expense_date, $amount, $account_id, $subcategory_id, $created_by);
$stmt->execute();
$expense_id = $stmt->insert_id;
$stmt->close();

// Create journal entry
try {
    $expense_account_name = getAccountNameById($conn, $account_id);

    $lines = [
        [
            'account_name'  => $expense_account_name,
            'debit'         => $amount,
            'credit'        => 0,
            'remark'        => "Expense - $expense_name",
            'cli_sup_names' => ''
        ],
        [
            'account_name'  => getAccountNameByCode($conn, '1100'), // Bank/Cash
            'debit'         => 0,
            'credit'        => $amount,
            'remark'        => "Expense Payment - $expense_name",
            'cli_sup_names' => ''
        ]
    ];

    createJournalEntry(
        $conn,
        'Expense',
        $expense_id,
        $expense_date,
        $expense_name,
        $created_by,
        $lines
    );

} catch (Exception $e) {
    // Optional: log error
}

// Redirect back to form
header("Location: add_expense.php");
exit();
