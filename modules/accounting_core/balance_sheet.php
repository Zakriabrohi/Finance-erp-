<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar_ap.php';

/* ===========================
   FETCH BALANCE SHEET DATA
=========================== */
$sql = "
SELECT 
    coa.account_name,
    coa.account_type,
    SUM(
        CASE
            WHEN coa.account_type = 'Asset' THEN jl.debit - jl.credit
            WHEN coa.account_type IN ('Liability','Equity') THEN jl.credit - jl.debit
            ELSE 0
        END
    ) AS balance
FROM journal_lines jl
JOIN chart_of_accounts coa 
    ON coa.account_name = jl.account_name
WHERE coa.account_type IN ('Asset','Liability','Equity')
GROUP BY coa.account_name, coa.account_type
";

$res = $conn->query($sql);

$assets = [];
$liabilities = [];
$equity = [];

while ($row = $res->fetch_assoc()) {
    if ($row['account_type'] === 'Asset') {
        $assets[$row['account_name']] = (float)$row['balance'];
    }
    if ($row['account_type'] === 'Liability') {
        $liabilities[$row['account_name']] = (float)$row['balance'];
    }
    if ($row['account_type'] === 'Equity') {
        $equity[$row['account_name']] = (float)$row['balance'];
    }
}

/* ===========================
   PROFIT → RETAINED EARNINGS
=========================== */
$profitSql = "
SELECT SUM(
    CASE
        WHEN coa.account_type = 'Revenue' THEN jl.credit - jl.debit
        WHEN coa.account_type = 'Expense' THEN jl.debit - jl.credit
        ELSE 0
    END
) AS net_profit
FROM journal_lines jl
JOIN chart_of_accounts coa 
    ON coa.account_name = jl.account_name
WHERE coa.account_type IN ('Revenue','Expense')
";

$profitRes = $conn->query($profitSql);
$netProfit = (float)($profitRes->fetch_assoc()['net_profit'] ?? 0);

$equity['Retained Earnings'] = ($equity['Retained Earnings'] ?? 0) + $netProfit;

/* ===========================
   TOTALS
=========================== */
$currentAssets = ['Cash','Bank','Accounts Receivable','Inventory'];

$currentTotal = 0;
foreach ($currentAssets as $a) {
    $currentTotal += $assets[$a] ?? 0;
}

$fixedAssets = $assets['Fixed Assets'] ?? 0;
$accDep = $assets['Accumulated Depreciation'] ?? 0;
$netFixedAssets = $fixedAssets + $accDep;

$totalAssets = $currentTotal + $netFixedAssets;

$totalLiabilities = array_sum($liabilities);
$totalEquity = array_sum($equity);
?>

<div class="content-wrapper" style="margin-left:240px;padding:25px;">

<!DOCTYPE html>
<html>
<head>
<title>Balance Sheet</title>

<style>
body{font-family:"Segoe UI",sans-serif;background:#f4f6f9;}
.container{max-width:1400px;background:#fff;padding:25px;border-radius:8px;}
.row{display:flex;gap:25px;}
.col{width:50%;}
.section-title{color:#fff;padding:10px 15px;font-weight:bold;border-radius:4px;margin-bottom:10px;}
.blue{background:#1f5c8b;}
.red{background:#b85b52;}
.green{background:#2f7f4f;}
.bs-row{display:flex;align-items:center;margin-bottom:8px;}
.bs-row label{flex:1;}
.bs-row input{width:130px;padding:6px;border:1px solid #ccc;border-radius:4px;background:#fffde7;text-align:right;}
.total input{background:#e8f4ff;font-weight:bold;}
.negative{color:#c0392b;font-weight:bold;}
.footer-total{background:#fdecea;}
.note{color:#c0392b;font-size:13px;margin-top:10px;}
</style>
</head>

<body>

<div class="container">
<div class="row">

<!-- ASSETS -->
<div class="col">
<h2>ASSETS</h2>

<div class="section-title blue">CURRENT ASSETS</div>
<?php foreach ($currentAssets as $a): ?>
<div class="bs-row">
<label><?= $a ?></label>
<input class="<?= ($assets[$a] ?? 0) < 0 ? 'negative':'' ?>"
value="<?= number_format($assets[$a] ?? 0,2) ?>">
</div>
<?php endforeach; ?>

<div class="bs-row total">
<label>Total Current Assets</label>
<input value="<?= number_format($currentTotal,2) ?>">
</div>

<div class="section-title blue">FIXED LONG-TERM ASSETS</div>
<div class="bs-row"><label>Property, Plant & Equipment</label>
<input value="<?= number_format($fixedAssets,2) ?>"></div>
<div class="bs-row"><label>Accumulated Depreciation</label>
<input class="negative" value="<?= number_format($accDep,2) ?>"></div>
<div class="bs-row total"><label>Net Fixed Assets</label>
<input value="<?= number_format($netFixedAssets,2) ?>"></div>

<div class="bs-row total">
<label>TOTAL ASSETS</label>
<input value="<?= number_format($totalAssets,2) ?>">
</div>

<?php if (($assets['Cash'] ?? 0) < 0 || ($assets['Bank'] ?? 0) < 0): ?>
<div class="note">⚠ Negative Cash/Bank indicates overdraft or missing owner capital entry.</div>
<?php endif; ?>
</div>

<!-- LIABILITIES & EQUITY -->
<div class="col">
<h2>LIABILITIES AND OWNER'S EQUITY</h2>

<div class="section-title red">CURRENT LIABILITIES</div>
<div class="bs-row"><label>Accounts Payable</label>
<input value="<?= number_format($liabilities['Accounts Payable'] ?? 0,2) ?>"></div>

<div class="bs-row total"><label>Total Liabilities</label>
<input value="<?= number_format($totalLiabilities,2) ?>"></div>

<div class="section-title green">OWNER'S EQUITY</div>
<div class="bs-row"><label>Retained Earnings</label>
<input value="<?= number_format($equity['Retained Earnings'],2) ?>"></div>

<div class="bs-row total"><label>Total Equity</label>
<input value="<?= number_format($totalEquity,2) ?>"></div>

<div class="bs-row total footer-total">
<label>Total Liabilities + Equity</label>
<input value="<?= number_format($totalLiabilities + $totalEquity,2) ?>">
</div>

</div>

</div>
</div>
</body>
</html>
</div>
