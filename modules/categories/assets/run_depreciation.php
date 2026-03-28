<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';
require_once '../accounting_core/journal_helper.php';

if (!in_array($_SESSION['user_role'], ['Admin', 'Accountant'])) {
    die("Access denied");
}

$created_by = $_SESSION['user_id'];
$today = date('Y-m-d');

$conn->begin_transaction();

try {

    // Get accounts
    $depExpenseAcc = getAccountNameByCode($conn, '6100');
    $accumDepAcc   = getAccountNameByCode($conn, '1590');

    if (!$depExpenseAcc || !$accumDepAcc) {
        throw new Exception("Missing depreciation accounts (6100 or 1590)");
    }

    // Fetch active assets
    $assets = $conn->query("
        SELECT asset_id, asset_name, depreciation_rate_amount
        FROM assets
        WHERE status = 'Active'
          AND depreciation_rate_amount > 0
    ");

    while ($a = $assets->fetch_assoc()) {

        $amount = (float)$a['depreciation_rate_amount'];
        if ($amount <= 0) continue;

        // Journal lines
        $lines = [
            [
                'account_name' => $depExpenseAcc,
                'debit'  => $amount,
                'credit' => 0,
                'remark' => 'Monthly Depreciation - ' . $a['asset_name']
            ],
            [
                'account_name' => $accumDepAcc,
                'debit'  => 0,
                'credit' => $amount,
                'remark' => 'Accumulated Depreciation - ' . $a['asset_name']
            ]
        ];

        createJournalEntry(
            $conn,
            'Depreciation',
            (int)$a['asset_id'],
            $today,
            'Depreciation Expense - ' . $a['asset_name'],
            $created_by,
            $lines
        );

        // Update asset balances
        $upd = $conn->prepare("
            UPDATE assets
            SET accumulated_depreciation = accumulated_depreciation + ?,
                net_book_value = net_book_value - ?
            WHERE asset_id = ?
        ");
        $upd->bind_param("ddi", $amount, $amount, $a['asset_id']);
        $upd->execute();
    }

    $conn->commit();
    echo "Depreciation posted successfully";

} catch (Exception $e) {
    $conn->rollback();
    echo "Error: " . $e->getMessage();
}
