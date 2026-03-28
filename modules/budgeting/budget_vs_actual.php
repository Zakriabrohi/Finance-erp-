<?php
ob_start();
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

$budgets = $conn->query("SELECT * FROM budgets ORDER BY period_year DESC, period_month DESC");

require_once '../../includes/header.php';
require_once '../../includes/sidebar_ap.php';
?>

<style>
.content-wrapper {
    margin-left: 240px;
    padding: 25px;
    min-height: 100vh;
    transition: all 0.3s ease;
}
.sidebar-collapsed .content-wrapper {
    margin-left: 0;
    padding: 15px;
}
.card {
    background: #fff;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0px 2px 12px rgba(0,0,0,0.08);
}
.page-header {
    font-size: 24px;
    font-weight: 600;
    margin-bottom: 20px;
    color: #333;
}
.table th {
    background: #0d6efd !important;
    color: #fff !important;
    font-weight: 600;
    text-align: center;
}
.table td {
    vertical-align: middle;
    text-align: center;
}
.search-box {
    max-width: 320px;
}
.rem-pos {
    color: #0f5132;
    background: #d1e7dd;
    padding: 4px 10px;
    border-radius: 4px;
    font-weight: 600;
}
.rem-neg {
    color: #842029;
    background: #f8d7da;
    padding: 4px 10px;
    border-radius: 4px;
    font-weight: 600;
}
</style>

<div class="content-wrapper">
    <div class="card">
        <div class="page-header">📊 Budget vs Actual</div>

        <!-- Search Bar -->
        <div class="d-flex justify-content-end mb-3">
            <input type="text" id="searchInput" class="form-control search-box" placeholder="Search budgets...">
        </div>

        <!-- Table -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="budgetTable">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Department</th>
                        <th>Month - Year</th>
                        <th>Allocated</th>
                        <th>Committed</th>
                        <th>Actual</th>
                        <th>Remaining</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($b = $budgets->fetch_assoc()): 
                        $remaining = $b['allocated_amount'] - $b['committed_amount'];
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($b['category']) ?></td>
                        <td><?= htmlspecialchars($b['department']) ?></td>
                        <td><?= $b['period_month'] . '-' . $b['period_year'] ?></td>
                        <td><strong><?= number_format($b['allocated_amount'], 2) ?></strong></td>
                        <td><?= number_format($b['committed_amount'], 2) ?></td>
                        <td><?= number_format($b['actual_amount'], 2) ?></td>
                        <td>
                            <span class="<?= $remaining >= 0 ? 'rem-pos' : 'rem-neg' ?>">
                                <?= number_format($remaining, 2) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Search Filter Script -->
<script>
document.getElementById("searchInput").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll("#budgetTable tbody tr");

    rows.forEach(row => {
        let text = row.innerText.toLowerCase();
        row.style.display = text.includes(filter) ? "" : "none";
    });
});
</script>

<?php require_once '../../includes/footer.php'; ob_end_flush(); ?>
