<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/header.php';

$type = $_GET['type'] ?? 'client';
$name = isset($_GET['name']) ? trim(urldecode($_GET['name'])) : '';
$account_name = 'Accounts Receivable'; // or 'Accounts Payable' for suppliers
require_once __DIR__ . '/../../includes/sidebar_ar.php';

/* ===============================
   FETCH ALL JOURNAL LINES FOR CLIENT/INSTITUTE
================================ */
$sql = "
SELECT
    je.journal_id,
    je.entry_date AS dt,
    jl.debit,
    jl.credit,
    jl.remark,
    jl.account_name,
    TRIM(REPLACE(jl.cli_sup_names,' ','')) AS clean_name
FROM journal_lines jl
JOIN journal_entries je ON je.journal_id = jl.journal_id
WHERE jl.account_name = ?
  AND REPLACE(jl.cli_sup_names,' ','') = REPLACE(?, ' ', '')
ORDER BY je.entry_date ASC, je.journal_id ASC, jl.line_id ASC
";

$clean_name = $name;
$stmt = $conn->prepare($sql);
if (!$stmt) die("Prepare failed: " . $conn->error);
$stmt->bind_param("ss", $account_name, $clean_name);
$stmt->execute();
$res = $stmt->get_result();

$balance = 0;
$i = 1;
?>

<div class="content-wrapper" style="margin-left:240px;padding:25px;">
    <h4><?= ucfirst($type) ?> Ledger: <?= htmlspecialchars($name) ?></h4>

    <table class="table table-bordered table-striped text-center">
        <thead class="table-dark">
            <tr>
                <th>#</th>
                <th>Date</th>
                <th>Account</th>
                <th>Debit</th>
                <th>Credit</th>
                <th>Balance</th>
                <th>Remark</th>
            </tr>
        </thead>
        <tbody>
<?php while($r = $res->fetch_assoc()):

    $balance += $r['debit'] - $r['credit'];

    // ================= ONLY ACCOUNT NAME =================
    $account_column = $r['account_name'];

?>
    <tr>
        <td><?= $i++ ?></td>
        <td><?= date('M d, Y', strtotime($r['dt'])) ?></td>
        <td><?= htmlspecialchars($account_column) ?></td>
        <td><?= $r['debit'] ? number_format($r['debit'], 2) : '-' ?></td>
        <td><?= $r['credit'] ? number_format($r['credit'], 2) : '-' ?></td>
        <td><b><?= number_format($balance, 2) ?></b></td>
        <td><?= htmlspecialchars($r['remark']) ?></td>
    </tr>
<?php endwhile; ?>
        </tbody>
    </table>

    <a href="ledger.php?type=<?= $type ?>" class="btn btn-secondary mt-3">Back</a>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
