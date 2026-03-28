<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

/* ================= DELETE BUDGET BY CATEGORY ================= */
if (isset($_GET['category']) && !isset($_GET['edit'])) {
    $category = $_GET['category'];

    if (!empty($category)) {
        try {
            $stmt = $conn->prepare("DELETE FROM budgets WHERE category = ?");
            $stmt->bind_param("s", $category);
            $stmt->execute();
            $stmt->close();

            header("Location: list_budgets.php?deleted=1");
            exit;
        } catch (mysqli_sql_exception $e) {
            header("Location: list_budgets.php?linked=1");
            exit;
        }
    }
}

/* ================= FETCH YEARS ================= */
$years = $conn->query("
    SELECT DISTINCT period_year 
    FROM budgets 
    ORDER BY period_year DESC
");

$selectedYear = (int)($_GET['year'] ?? date('Y'));

/* ================= ALLOCATED BUDGET QUERY (WITH SPECIAL FLAG) ================= */
$stmt = $conn->prepare("
    SELECT 
        b.category,

        SUM(CASE WHEN b.period_month=1 THEN b.allocated_amount ELSE 0 END) AS Jan,
        SUM(CASE WHEN b.period_month=2 THEN b.allocated_amount ELSE 0 END) AS Feb,
        SUM(CASE WHEN b.period_month=3 THEN b.allocated_amount ELSE 0 END) AS Mar,
        SUM(CASE WHEN b.period_month=4 THEN b.allocated_amount ELSE 0 END) AS Apr,
        SUM(CASE WHEN b.period_month=5 THEN b.allocated_amount ELSE 0 END) AS May,
        SUM(CASE WHEN b.period_month=6 THEN b.allocated_amount ELSE 0 END) AS Jun,
        SUM(CASE WHEN b.period_month=7 THEN b.allocated_amount ELSE 0 END) AS Jul,
        SUM(CASE WHEN b.period_month=8 THEN b.allocated_amount ELSE 0 END) AS Aug,
        SUM(CASE WHEN b.period_month=9 THEN b.allocated_amount ELSE 0 END) AS Sep,
        SUM(CASE WHEN b.period_month=10 THEN b.allocated_amount ELSE 0 END) AS Oct,
        SUM(CASE WHEN b.period_month=11 THEN b.allocated_amount ELSE 0 END) AS Nov,
        SUM(CASE WHEN b.period_month=12 THEN b.allocated_amount ELSE 0 END) AS `Dec`,
        SUM(b.allocated_amount) AS YEAR,

        GROUP_CONCAT(DISTINCT s.period_month) AS special_months

    FROM budgets b
    LEFT JOIN special_budget_log s
        ON s.category = b.category
        AND s.period_year = b.period_year

    WHERE b.period_year = ?
    GROUP BY b.category
    ORDER BY b.category
");
$stmt->bind_param("i", $selectedYear);
$stmt->execute();
$allocatedBudgets = $stmt->get_result();

/* ================= COMMITTED BUDGET QUERY ================= */
$stmt2 = $conn->prepare("
    SELECT category,
        SUM(CASE WHEN period_month=1 THEN committed_amount ELSE 0 END) AS Jan,
        SUM(CASE WHEN period_month=2 THEN committed_amount ELSE 0 END) AS Feb,
        SUM(CASE WHEN period_month=3 THEN committed_amount ELSE 0 END) AS Mar,
        SUM(CASE WHEN period_month=4 THEN committed_amount ELSE 0 END) AS Apr,
        SUM(CASE WHEN period_month=5 THEN committed_amount ELSE 0 END) AS May,
        SUM(CASE WHEN period_month=6 THEN committed_amount ELSE 0 END) AS Jun,
        SUM(CASE WHEN period_month=7 THEN committed_amount ELSE 0 END) AS Jul,
        SUM(CASE WHEN period_month=8 THEN committed_amount ELSE 0 END) AS Aug,
        SUM(CASE WHEN period_month=9 THEN committed_amount ELSE 0 END) AS Sep,
        SUM(CASE WHEN period_month=10 THEN committed_amount ELSE 0 END) AS Oct,
        SUM(CASE WHEN period_month=11 THEN committed_amount ELSE 0 END) AS Nov,
        SUM(CASE WHEN period_month=12 THEN committed_amount ELSE 0 END) AS `Dec`,
        SUM(committed_amount) AS YEAR
    FROM budgets
    WHERE period_year = ?
    GROUP BY category
    ORDER BY category
");
$stmt2->bind_param("i", $selectedYear);
$stmt2->execute();
$committedBudgets = $stmt2->get_result();

include('../../includes/header.php');
include('../../includes/sidebar_ap.php');
?>

<style>
    .table-budget th {
        background: #e0e0e0;
        text-align: center;
        font-size: 13px;
    }

    .table-budget td {
        text-align: right;
        font-size: 13px;
    }

    .table-budget th:first-child,
    .table-budget td:first-child {
        text-align: left;
    }

    .year-col {
        background: #ffc107 !important;
        font-weight: bold;
    }

    .subtotal-row td {
        background: #ffc107;
        font-weight: bold;
        border-top: 2px solid #000;
    }

    .section-title {
        font-size: 22px;
        font-weight: 700;
        margin: 30px 0 15px;
    }
</style>

<div class="content-wrapper">
    <div class="container-fluid">

        <div class="d-flex justify-content-between mb-3">
            <select class="form-select" style="width:150px" onchange="filterByYear(this.value)">
                <?php while ($y = $years->fetch_assoc()): ?>
                    <option value="<?= $y['period_year'] ?>" <?= $y['period_year'] == $selectedYear ? 'selected' : '' ?>>
                        <?= $y['period_year'] ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <a href="create_budget.php" class="btn btn-primary">+ Add Budget</a>
        </div>

        <!-- ================= ALLOCATED TABLE ================= -->
        <div class="section-title">📘 Allocated Budget</div>
        <div class="card p-3 shadow-sm">
            <div class="table-responsive">

                <?php
                $subA = array_fill_keys(
                    ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec', 'YEAR'],
                    0
                );

                $monthMap = [
                    'Jan' => 1,
                    'Feb' => 2,
                    'Mar' => 3,
                    'Apr' => 4,
                    'May' => 5,
                    'Jun' => 6,
                    'Jul' => 7,
                    'Aug' => 8,
                    'Sep' => 9,
                    'Oct' => 10,
                    'Nov' => 11,
                    'Dec' => 12
                ];
                ?>

                <table class="table table-bordered table-budget">
                    <thead>
                        <tr>
                            <th>Cost Items</th>
                            <?php foreach ($monthMap as $m => $n): ?><th><?= $m ?></th><?php endforeach; ?>
                            <th class="year-col">YEAR</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>

                        <?php while ($b = $allocatedBudgets->fetch_assoc()): ?>
                            <?php
                            $specialMonths = array_filter(explode(',', $b['special_months'] ?? ''));
                            foreach ($subA as $k => $v) {
                                $subA[$k] += $b[$k];
                            }
                            ?>

                            <tr>
                                <td><?= htmlspecialchars($b['category']) ?></td>

                                <?php foreach ($monthMap as $m => $num):
                                    $isSpecial = in_array($num, $specialMonths);
                                ?>
                                    <td style="<?= $isSpecial ? 'background-color:#f8d7da;color:#721c24;font-weight:bold;' : '' ?>">
                                        <?= number_format($b[$m], 2) ?>
                                    </td>
                                <?php endforeach; ?>

                                <td class="year-col"><?= number_format($b['YEAR'], 2) ?></td>
                                <td class="text-center">
                                    <a href="edit_budget.php?category=<?= urlencode($b['category']) ?>&year=<?= $selectedYear ?>"
                                        class="btn btn-sm btn-warning">Edit</a>
                                    <a href="list_budgets.php?category=<?= urlencode($b['category']) ?>&year=<?= $selectedYear ?>"
                                        onclick="return confirm('Delete all budgets for this category in this year?')"
                                        class="btn btn-sm btn-danger">Delete</a>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                        <tr class="subtotal-row">
                            <td>Subtotal</td>
                            <?php foreach ($subA as $v): ?>
                                <td><?= number_format($v, 2) ?></td>
                            <?php endforeach; ?>
                            <td></td>
                        </tr>

                    </tbody>
                </table>
            </div>
        </div>

        <!-- ================= COMMITTED TABLE (UNCHANGED) ================= -->
        <div class="section-title">💰 Committed / Expended Budget</div>
        <div class="card p-3 shadow-sm">
            <div class="table-responsive">

                <?php
                $subC = array_fill_keys(
                    ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec', 'YEAR'],
                    0
                );
                ?>

                <table class="table table-bordered table-budget">
                    <thead>
                        <tr>
                            <th>Cost Items</th>
                            <?php foreach ($monthMap as $m => $n): ?><th><?= $m ?></th><?php endforeach; ?>
                            <th class="year-col">YEAR</th>
                        </tr>
                    </thead>
                    <tbody>

                        <?php while ($b = $committedBudgets->fetch_assoc()): ?>
                            <?php foreach ($subC as $k => $v) {
                                $subC[$k] += $b[$k];
                            } ?>
                            <tr>
                                <td><?= htmlspecialchars($b['category']) ?></td>
                                <?php foreach ($monthMap as $m => $n): ?>
                                    <td><?= number_format($b[$m], 2) ?></td>
                                <?php endforeach; ?>
                                <td class="year-col"><?= number_format($b['YEAR'], 2) ?></td>
                            </tr>
                        <?php endwhile; ?>

                        <tr class="subtotal-row">
                            <td>Subtotal</td>
                            <?php foreach ($subC as $v): ?>
                                <td><?= number_format($v, 2) ?></td>
                            <?php endforeach; ?>
                        </tr>

                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<?php include('../../includes/footer.php'); ?>

<script>
    function filterByYear(y) {
        window.location.href = 'list_budgets.php?year=' + y;
    }
</script>