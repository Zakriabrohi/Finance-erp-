<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/header.php';

$type = $_GET['type'] ?? 'client';
if (!in_array($type, ['client', 'supplier', 'institute'])) $type = 'client';

/* ===============================
   FETCH LEDGER SUMMARY
================================ */
if ($type === 'client') {
    $account_name = 'Accounts Receivable';
    $whereExtra   = "jl.cli_sup_names LIKE 'CNI:%'";
    $label        = 'Client Name';
    require_once __DIR__ . '/../../includes/sidebar_ar.php';
} elseif ($type === 'supplier') {
    $account_name = 'Accounts Payable';
    $whereExtra   = "
        jl.cli_sup_names NOT LIKE 'CNI:%'
        AND jl.cli_sup_names NOT LIKE 'INS:%'
    ";
    $label        = 'Supplier Name';
    require_once __DIR__ . '/../../includes/sidebar_ap.php';
} else { // institute
    $account_name = 'Accounts Receivable';
    $whereExtra   = "jl.cli_sup_names LIKE 'INS:%'";
    $label        = 'Institute Name';
    require_once __DIR__ . '/../../includes/sidebar_ar.php';
}

/* ===============================
   Fetch Aggregated Ledger
================================ */
$sql = "
SELECT
    TRIM(REPLACE(REPLACE(jl.cli_sup_names, ' ', ''), ':', ':')) AS clean_name,
    jl.cli_sup_names AS display_name,
    SUM(jl.debit)  AS debit,
    SUM(jl.credit) AS credit
FROM journal_lines jl
WHERE jl.account_name = ?
  AND jl.cli_sup_names IS NOT NULL
  AND TRIM(jl.cli_sup_names) <> ''
  AND ($whereExtra)
GROUP BY clean_name
ORDER BY display_name
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $account_name);
$stmt->execute();
$res = $stmt->get_result();
?>

<div class="content-wrapper" style="margin-left:240px;padding:25px;">
    <h4 class="mb-3">Ledger</h4>

    <form class="mb-4">
        <select name="type" class="form-select w-25" onchange="this.form.submit()">
            <option value="client"    <?= $type==='client'?'selected':'' ?>>Clients (AR)</option>
            <option value="institute" <?= $type==='institute'?'selected':'' ?>>Institutes</option>
            <option value="supplier"  <?= $type==='supplier'?'selected':'' ?>>Suppliers (AP)</option>
            <option value="cash"  <?= $type==='cash'?'selected':'' ?>>Cash </option>
            <option value="bank"  <?= $type==='bank'?'selected':'' ?>>Bank </option>
        </select>
    </form>

    <table class="table table-bordered table-hover text-center">
        <thead class="table-primary">
            <tr>
                <th><?= $label ?></th>
                <th>Debit</th>
                <th>Credit</th>
                <th>Balance</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>

<?php
$totalDebit = 0;
$totalCredit = 0;

while ($r = $res->fetch_assoc()):
    $balance = ($account_name === 'Accounts Receivable')
        ? ($r['debit'] - $r['credit'])
        : ($r['credit'] - $r['debit']);

    $totalDebit  += $r['debit'];
    $totalCredit += $r['credit'];

    // Determine details page
    $detailsPage = ($type === 'supplier') ? 'ledger_details_ap.php' : 'ledger_details_ar.php';
?>
    <tr>
        <td><?= htmlspecialchars($r['display_name']) ?></td>
        <td class="text-end"><?= number_format($r['debit'],2) ?></td>
        <td class="text-end"><?= number_format($r['credit'],2) ?></td>
        <td class="text-end fw-bold"><?= number_format($balance,2) ?></td>
        <td class="text-center">
            <a href="<?= $detailsPage ?>?type=<?= $type ?>&name=<?= urlencode($r['display_name']) ?>" class="btn btn-info btn-sm">
                View
            </a>
        </td>
    </tr>
<?php endwhile; ?>

        </tbody>

        <tfoot class="table-secondary fw-bold">
            <tr>
                <td>Total</td>
                <td><?= number_format($totalDebit, 2) ?></td>
                <td><?= number_format($totalCredit, 2) ?></td>
                <td><?= number_format(
                        ($account_name === 'Accounts Receivable')
                            ? ($totalDebit - $totalCredit)
                            : ($totalCredit - $totalDebit),
                        2
                    ) ?></td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
                                                                       