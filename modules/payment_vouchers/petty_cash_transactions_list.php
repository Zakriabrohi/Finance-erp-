<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

/* =========================
   ACCESS CONTROL
========================= */
if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], ['Admin', 'Accountant'])) {
    die("Access denied.");
}

/* =========================
   YEAR FILTER
========================= */
$selected_year = $_GET['year'] ?? date('Y');

/* =========================
   FETCH PETTY CASH TRANSACTIONS
========================= */
$stmt = $conn->prepare("
    SELECT 
        pct.transaction_id,
        pct.amount,
        pct.payment_method,
        pct.transaction_date,
        pct.created_at,
        pct.description,
        b.period_year,
        b.category,
        u.username AS created_by_name
    FROM petty_cash_transactions pct
    JOIN budgets b ON pct.budget_id = b.budget_id
    LEFT JOIN users u ON pct.created_by = u.user_id
    WHERE b.category = 'Petty Cash'
      AND b.period_year = ?
    ORDER BY pct.transaction_date DESC
");
$stmt->bind_param("i", $selected_year);
$stmt->execute();
$result = $stmt->get_result();
$transactions = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* =========================
   FETCH AVAILABLE YEARS
========================= */
$years = [];
$yrQ = $conn->query("
    SELECT DISTINCT period_year 
    FROM budgets 
    WHERE category = 'Petty Cash'
    ORDER BY period_year DESC
");
if ($yrQ) {
    $years = $yrQ->fetch_all(MYSQLI_ASSOC);
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar_ap.php';
?>

<style>
.content-wrapper {
    margin-left: 240px;
    padding: 25px;
}
</style>

<div class="content-wrapper">
    <div class="container-fluid">

        <!-- PAGE HEADER -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3>💵 Petty Cash Transactions</h3> 

            <form method="get" class="d-flex">
                <select name="year" class="form-select me-2" onchange="this.form.submit()">
                    <?php foreach ($years as $y): ?>
                        <option value="<?= $y['period_year'] ?>"
                            <?= ($y['period_year'] == $selected_year) ? 'selected' : '' ?>>
                            <?= $y['period_year'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
         
        <a href="add_petty_cash_transaction.php" class="btn btn-success">
            💵 Petty Cash
        </a>
  
        </div>

        <!-- SEARCH -->
        <div class="mb-3" style="max-width:300px;">
            <input type="text" id="searchInput" class="form-control" placeholder="Search transactions...">
        </div>

        <!-- TABLE -->
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="pcTable">
                    <thead class="table-primary">
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Payment Method</th>
                            <th>Year</th>
                            <th>Description</th>
                            <th>Created By</th>
                            <th>Created At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($transactions): ?>
                            <?php foreach ($transactions as $i => $t): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= htmlspecialchars($t['transaction_date']) ?></td>
                                    <td><strong><?= number_format($t['amount'], 2) ?></strong></td>
                                    <td><?= htmlspecialchars($t['payment_method']) ?></td>
                                    <td><?= $t['period_year'] ?></td>
                                    <td><?= $t['description'] ?></td>
                                    <td><?= htmlspecialchars($t['created_by_name'] ?? 'System') ?></td>
                                    <td><?= htmlspecialchars($t['created_at']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    No petty cash transactions found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>

<!-- SIMPLE SEARCH FILTER -->
<script>
document.getElementById("searchInput").addEventListener("keyup", function () {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll("#pcTable tbody tr");

    rows.forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
    });
});
</script>
