<?php
/**
 * journal_helper.php
 * FINAL COMBINED VERSION
 * Supports:
 * - Invoice
 * - Purchase Order (PO)
 * - Payment Voucher (PV)
 * - Received Payment
 * - Expense
 * - Asset
 * - Client / Supplier / Institute
 */

/**
 * ======================================================
 * CREATE JOURNAL ENTRY
 * ======================================================
 */
function createJournalEntry(
    mysqli $conn,
    string $transaction_type,   // Invoice, PO, PV, Payment, Expense
    int $reference_id,           // MUST be valid ID
    string $entry_date,          // Y-m-d
    string $description,
    int $created_by,
    array $lines,
    string $cli_sup_name = ''    // Client / Supplier / Institute
) {
    /* ================= VALIDATION ================= */

    if ($reference_id <= 0) {
        throw new Exception("Invalid reference_id for journal entry");
    }

    if (empty($lines)) {
        throw new Exception("Journal lines cannot be empty");
    }

    $totalDebit  = 0;
    $totalCredit = 0;

    foreach ($lines as $line) {
        $totalDebit  += (float)($line['debit'] ?? 0);
        $totalCredit += (float)($line['credit'] ?? 0);
    }

    if (round($totalDebit, 2) !== round($totalCredit, 2)) {
        throw new Exception(
            "Journal not balanced. Debit: {$totalDebit}, Credit: {$totalCredit}"
        );
    }

    /* ================= INSERT JOURNAL ENTRY ================= */

    $stmt = $conn->prepare("
        INSERT INTO journal_entries
        (transaction_type, reference_id, entry_date, description, created_by)
        VALUES (?, ?, ?, ?, ?)
    ");

    if (!$stmt) {
        throw new Exception("Journal Entry Prepare Failed: " . $conn->error);
    }

    $stmt->bind_param(
        "sisss",
        $transaction_type,
        $reference_id,
        $entry_date,
        $description,
        $created_by
    );

    if (!$stmt->execute()) {
        throw new Exception("Journal Entry Execute Failed: " . $stmt->error);
    }

    $journal_id = $stmt->insert_id;
    $stmt->close();

    /* ================= INSERT JOURNAL LINES ================= */

    $stmtLine = $conn->prepare("
        INSERT INTO journal_lines
        (journal_id, account_name, debit, credit, remark, cli_sup_names)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    if (!$stmtLine) {
        throw new Exception("Journal Lines Prepare Failed: " . $conn->error);
    }

    foreach ($lines as $line) {

        $account_name  = trim($line['account_name'] ?? '');
        $debit         = (float)($line['debit'] ?? 0);
        $credit        = (float)($line['credit'] ?? 0);
        $remark        = trim($line['remark'] ?? '');
        $line_party    = trim($line['cli_sup_names'] ?? '');

        if ($account_name === '') {
            throw new Exception("Account name missing in journal line");
        }

        // Priority: line-level party → global party
        $final_party = $line_party !== '' ? $line_party : $cli_sup_name;

        $stmtLine->bind_param(
            "isddss",
            $journal_id,
            $account_name,
            $debit,
            $credit,
            $remark,
            $final_party
        );

        if (!$stmtLine->execute()) {
            throw new Exception("Journal Line Insert Failed: " . $stmtLine->error);
        }
    }

    $stmtLine->close();

    return $journal_id; // useful for PO/PV linking
}

/* ======================================================
 * ACCOUNT HELPERS
 * ====================================================== */

function getAccountNameById(mysqli $conn, int $account_id): string
{
    if ($account_id <= 0) return '';

    $stmt = $conn->prepare("
        SELECT account_name
        FROM chart_of_accounts
        WHERE account_id = ?
        LIMIT 1
    ");

    if (!$stmt) {
        throw new Exception("Account lookup failed: " . $conn->error);
    }

    $stmt->bind_param("i", $account_id);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row['account_name'] ?? '';
}

function getAccountNameByCode(mysqli $conn, string $account_code): string
{
    if ($account_code === '') return '';

    $stmt = $conn->prepare("
        SELECT account_name
        FROM chart_of_accounts
        WHERE account_code = ?
        LIMIT 1
    ");

    if (!$stmt) {
        throw new Exception("Account code lookup failed: " . $conn->error);
    }

    $stmt->bind_param("s", $account_code);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row['account_name'] ?? '';
}
