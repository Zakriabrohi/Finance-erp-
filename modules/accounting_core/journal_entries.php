<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/header.php';
require_once '../../includes/sidebar_ar.php';
require_once __DIR__ . '/../../includes/context_sidebar.php';

/* ======================
   FETCH JOURNALS
====================== */
$sql = "SELECT * FROM journal_entries ORDER BY entry_date ASC, journal_id ASC";
$res = $conn->query($sql);

$journals = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $journals[$row['journal_id']] = $row;
        $journals[$row['journal_id']]['lines'] = [];
    }
}

/* ======================
   FETCH LINES
====================== */
if ($journals) {
    $ids = implode(',', array_keys($journals));
    $lineRes = $conn->query("
        SELECT *
        FROM journal_lines
        WHERE journal_id IN ($ids)
        ORDER BY line_id ASC
    ");
    if ($lineRes) {
        while ($l = $lineRes->fetch_assoc()) {
            $journals[$l['journal_id']]['lines'][] = $l;
        }
    }
}
?>

<style>
.journal-card{background:#fff;border-radius:12px;padding:20px;box-shadow:0 10px 25px rgba(0,0,0,0.08)}
.journal-table{width:100%;border-collapse:collapse}
.journal-table th{background:#1a5c36;color:#fff;padding:10px;text-align:left}
.journal-table td{padding:8px;border-bottom:1px solid #e5e7eb}
.amount{text-align:right}
.party{font-weight:700;color:#1a5c36}
.separator td{border-bottom:3px solid #1a5c36 !important;height:6px;background:none} /* strong separator */
.remark td{background:#fafafa;font-style:italic;color:#555;padding-left:10px;}
</style>

<div class="content-wrapper">
<div class="journal-card">
<h3>📘 Journal Entries</h3>

<table class="journal-table">
<thead>
<tr>
<th>Date</th>
<th>Accounts & Explanation</th>
<th class="amount">Debit</th>
<th class="amount">Credit</th>
</tr>
</thead>
<tbody>

<?php foreach ($journals as $j): 
    $lines = $j['lines'];
    if (empty($lines)) continue;
    $total = count($lines);
    $firstLine = $lines[0];
    $secondLine = $lines[1] ?? null;
?>
<tr>
<td><?= date('M d, Y', strtotime($j['entry_date'])) ?></td>
<td class="party">
<?php
$firstAccount = $firstLine['account_name'];
$secondAccount = $secondLine['account_name'] ?? '';
$remark = $firstLine['remark'] ?? '';

// PO: show category instead of supplier
if ($secondAccount === 'Accounts Payable' && strpos($remark, 'PO Expense Commit') !== false) {
    echo htmlspecialchars($firstAccount);
}
// PV / Payment: show payment method
elseif (in_array($firstAccount, ['Cash','Bank']) && in_array($secondAccount, ['Accounts Receivable','Accounts Payable'])) {
    echo htmlspecialchars($firstAccount);
}
// Normal invoice / others
else {
    // ✅ Special handling for Sales Return / Discount Allowed: always show account_name
    if (in_array($firstAccount, ['Sales Return','Discount Allowed'])) {
        echo htmlspecialchars($firstAccount);
    } else {
        // show client/supplier if exists
        $showName = !empty($firstLine['cli_sup_names']) 
                    ? $firstLine['cli_sup_names'] 
                    : $firstLine['account_name'];
        echo htmlspecialchars($showName);
    }
}
?>
</td>
<td class="amount"><?= $firstLine['debit'] > 0 ? number_format($firstLine['debit'],2) : '' ?></td>
<td class="amount"><?= $firstLine['credit'] > 0 ? number_format($firstLine['credit'],2) : '' ?></td>
</tr>

<?php for ($i=1; $i<$total; $i++): $l = $lines[$i]; ?>
<tr>
<td></td>
<td>
<?php
// Keep AR/AP logic
if ($l['account_name'] === 'Accounts Receivable') {
    echo 'Accounts Receivable - '.$l['cli_sup_names'];
} elseif ($l['account_name'] === 'Accounts Payable') {
    echo 'Accounts Payable - '.$l['cli_sup_names'];
} else {
    // For Expenses/Assets and others, show account_name
    echo $l['account_name'];
}
?>
</td>
<td class="amount"><?= $l['debit'] > 0 ? number_format($l['debit'],2) : '' ?></td>
<td class="amount"><?= $l['credit'] > 0 ? number_format($l['credit'],2) : '' ?></td>
</tr>
<?php endfor; ?>

<?php
$lastRemark = end($lines)['remark'] ?? '';
if (!in_array($lastRemark, ['Sales Revenue','Tax Output'])):
?>
<tr class="remark">
<td></td>
<td colspan="3"><?= htmlspecialchars($lastRemark) ?></td>
</tr>
<?php endif; ?>

<tr class="separator"><td colspan="4"></td></tr>

<?php endforeach; ?>

</tbody>
</table>
</div>
</div>

<?php require_once '../../includes/footer.php'; ?>