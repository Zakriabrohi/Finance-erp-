<?php
require_once '../../includes/auth_check.php';
require_once '../../config/config.php';
require_once '../../includes/header.php';
require_once '../../includes/sidebar_ar.php';

// Period filter
$from = $_GET['from'] ?? null;
$to = $_GET['to'] ?? null;

$where = "";
$params = [];
$types = "";
if ($from) { $where .= " AND je.entry_date >= ?"; $types .= "s"; $params[] = $from; }
if ($to)   { $where .= " AND je.entry_date <= ?"; $types .= "s"; $params[] = $to; }

$sql = "SELECT a.account_id, a.account_code, a.account_name, a.account_type,
        COALESCE(SUM(jl.debit),0) AS total_debit, COALESCE(SUM(jl.credit),0) AS total_credit
        FROM chart_of_accounts a
        LEFT JOIN journal_lines jl ON a.account_id = jl.account_id
        LEFT JOIN journal_entries je ON jl.journal_id = je.journal_id
        WHERE 1=1 $where
        GROUP BY a.account_id
        ORDER BY a.account_code";

$stmt = $conn->prepare($sql);
if ($types != "") { 
    $stmt->bind_param($types, ...$params); 
}
$stmt->execute();
$res = $stmt->get_result();
$rows = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$sumDr = 0; $sumCr = 0;
?>

<div class="content-wrapper" style="margin-left:240px; padding:25px; font-family:Arial, sans-serif;">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Trial Balance</h2>
    </div>

    <!-- Filter Form -->
    <form class="row g-2 mb-4 justify-content-center">
        <div class="col-md-3 col-sm-12">
            <label for="from" class="form-label">From</label>
            <input type="date" name="from" id="from" value="<?= htmlspecialchars($from) ?>" class="form-control">
        </div>
        <div class="col-md-3 col-sm-12">
            <label for="to" class="form-label">To</label>
            <input type="date" name="to" id="to" value="<?= htmlspecialchars($to) ?>" class="form-control">
        </div>
        <div class="col-md-2 col-sm-12 d-flex align-items-end">
            <button class="btn btn-primary w-100">Filter</button>
        </div>
    </form>

    <!-- Desktop Table -->
    <div class="table-responsive d-none d-md-block">
        <table class="table table-bordered table-striped table-hover align-middle text-center">
            <thead class="table-primary">
                <tr>
                    <th style="width:15%;">Code</th>
                    <th style="width:45%;">Account</th>
                    <th style="width:20%;">Debit</th>
                    <th style="width:20%;">Credit</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($rows as $r):
                    $dr = (float)$r['total_debit'];
                    $cr = (float)$r['total_credit'];
                    $netDr = 0; $netCr = 0;
                    if ($dr >= $cr) { $netDr = $dr - $cr; $sumDr += $netDr; } 
                    else { $netCr = $cr - $dr; $sumCr += $netCr; }
                ?>
                <tr>
                    <td class="text-center"><?= htmlspecialchars($r['account_code']) ?></td>
                    <td><?= htmlspecialchars($r['account_name']) ?></td>
                    <td class="text-end text-success"><?= $netDr ? number_format($netDr,2) : '' ?></td>
                    <td class="text-end text-danger"><?= $netCr ? number_format($netCr,2) : '' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="fw-bold bg-light">
                    <th colspan="2" class="text-center">Totals</th>
                    <th class="text-end text-success"><?= number_format($sumDr,2) ?></th>
                    <th class="text-end text-danger"><?= number_format($sumCr,2) ?></th>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Mobile Cards -->
    <div class="d-block d-md-none">
        <?php foreach($rows as $r):
            $dr = (float)$r['total_debit'];
            $cr = (float)$r['total_credit'];
            $netDr = 0; $netCr = 0;
            if ($dr >= $cr) { $netDr = $dr - $cr; } 
            else { $netCr = $cr - $dr; }
        ?>
        <div class="card mb-2 shadow-sm">
            <div class="card-body p-2">
                <p class="mb-1"><strong>Code:</strong> <?= htmlspecialchars($r['account_code']) ?></p>
                <p class="mb-1"><strong>Account:</strong> <?= htmlspecialchars($r['account_name']) ?></p>
                <p class="mb-1 text-success"><strong>Debit:</strong> <?= $netDr ? number_format($netDr,2) : '-' ?></p>
                <p class="mb-0 text-danger"><strong>Credit:</strong> <?= $netCr ? number_format($netCr,2) : '-' ?></p>
            </div>
        </div>
        <?php endforeach; ?>

        <div class="card mb-2 shadow-sm">
            <div class="card-body p-2 fw-bold text-center bg-light">
                <p class="mb-1 text-success">Total Debit: <?= number_format($sumDr,2) ?></p>
                <p class="mb-0 text-danger">Total Credit: <?= number_format($sumCr,2) ?></p>
            </div>
        </div>
    </div>

</div>

<style>
.table th, .table td { vertical-align: middle; font-size:0.95rem; }
.table-hover tbody tr:hover { background-color:#f5f5f5; }
.card-body p { font-size:0.9rem; margin-bottom:0.3rem; }
@media(max-width:767px){ .content-wrapper{margin-left:0!important; padding:15px!important;} }
</style>

<?php require_once '../../includes/footer.php'; ?>
