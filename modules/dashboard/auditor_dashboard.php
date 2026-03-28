<?php
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/auth_check.php');
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/config/config.php');
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/header.php');
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/sidebar.php');

// ======= RECENT JOURNAL ENTRIES =======
$recent_journals = $conn->query("SELECT * FROM journal_entries ORDER BY entry_date DESC LIMIT 10");
?>

<!-- MAIN CONTENT WRAPPER -->
<div class="content-wrapper">
    <div class="container-fluid">

        <h2 class="mb-3">Auditor Dashboard</h2>

        <!-- ========= FINANCIAL REPORT LINKS ========= -->
        <h4 class="mt-4 mb-3">Financial Reports</h4>
        <div class="row g-3">

            <?php
            $reports = [
                ["📊", "Trial Balance", "/finance-erp/modules/reports/trial_balance.php"],
                ["📈", "Profit & Loss", "/finance-erp/modules/reports/pl_report.php"],
                ["📉", "Balance Sheet", "/finance-erp/modules/reports/balance_sheet.php"],
                ["📊", "A/R & A/P Aging", "/finance-erp/modules/reports/ar_ap_aging.php"],
                ["💹", "Budget vs Actual", "/finance-erp/modules/reports/budget_vs_actual.php"],
                ["💰", "Tax Summary", "/finance-erp/modules/reports/tax_summary.php"],
                ["🏦", "Bank Reconciliation", "/finance-erp/modules/reports/bank_reconciliation_report.php"],
                ["🧾", "Bad Debt Report", "/finance-erp/modules/reports/bad_debt_report.php"],
            ];

            foreach($reports as $r):
            ?>
                <div class="col-md-3 col-sm-6">
                    <div class="card shadow-sm p-3 text-center">
                        <div class="fs-1"><?= $r[0] ?></div>
                        <a href="<?= $r[2] ?>" target="_blank" class="fw-bold mt-2 d-block text-decoration-none"><?= $r[1] ?></a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- ========= RECENT JOURNAL ENTRIES TABLE ========= -->
        <h4 class="mt-5 mb-3">Recent Journal Entries</h4>
        <div class="table-responsive">
            <table class="table table-bordered table-hover bg-white">
                <thead class="table-primary">
                    <tr>
                        <th>Journal ID</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($recent_journals && $recent_journals->num_rows>0): ?>
                        <?php while($row = $recent_journals->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['journal_id']); ?></td>
                                <td><?= htmlspecialchars($row['transaction_type']); ?></td>
                                <td><?= htmlspecialchars($row['description']); ?></td>
                                <td><?= htmlspecialchars($row['entry_date']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="text-center">No journal entries found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/footer.php'); ?>
