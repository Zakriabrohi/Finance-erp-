<?php
ob_start();
session_start();

require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

/* Only Admin */
if ($_SESSION['user_role'] !== 'Admin') {
    die("Access denied.");
}

$error = "";
$success = "";

/* GET parameters */
$category = $_GET['category'] ?? '';
$year     = (int)($_GET['year'] ?? 0);

if (empty($category) || $year <= 0) {
    die("Invalid category or year.");
}

/* =========================
   FETCH EXISTING BUDGETS
========================= */
$months = range(1, 12);
$budgetData = [];

/* Initialize all months with 0 */
foreach ($months as $m) {
    $budgetData[$m] = 0;
}

$stmt = $conn->prepare("
    SELECT period_month, allocated_amount 
    FROM budgets 
    WHERE category = ? AND period_year = ?
");
$stmt->bind_param("si", $category, $year);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $budgetData[$row['period_month']] = $row['allocated_amount'];
}

$stmt->close();

/* Fetch all categories for dropdown */
$categories = $conn->query("SELECT * FROM budget_category ORDER BY category");

/* =========================
   UPDATE BUDGET LOGIC
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $category_new = trim($_POST['category_new'] ?? $category);

    $updatedAmounts = [];
    foreach ($months as $m) {
        $val = (float)($_POST['month_' . $m] ?? 0);
        $updatedAmounts[$m] = $val;
    }

    $conn->begin_transaction();
    try {
        foreach ($months as $m) {
            /* Check if budget exists for this month */
            $stmtCheck = $conn->prepare("
                SELECT budget_id FROM budgets 
                WHERE category = ? AND period_year = ? AND period_month = ?
            ");
            $stmtCheck->bind_param("sii", $category, $year, $m);
            $stmtCheck->execute();
            $res = $stmtCheck->get_result();

            if ($res->num_rows > 0) {
                /* UPDATE existing month */
                $row = $res->fetch_assoc();
                $stmtUpdate = $conn->prepare("
                    UPDATE budgets SET allocated_amount = ?, category = ? WHERE budget_id = ?
                ");
                $stmtUpdate->bind_param("dsi", $updatedAmounts[$m], $category_new, $row['budget_id']);
                $stmtUpdate->execute();
                $stmtUpdate->close();
            } else {
                /* INSERT new month */
                if ($updatedAmounts[$m] > 0) {
                    $stmtInsert = $conn->prepare("
                        INSERT INTO budgets
                        (category, department, period_month, period_year, allocated_amount, committed_amount, actual_amount, created_by)
                        VALUES (?, NULL, ?, ?, ?, 0, 0, ?)
                    ");
                    $stmtInsert->bind_param("siidi", $category_new, $m, $year, $updatedAmounts[$m], $_SESSION['user_id']);
                    $stmtInsert->execute();
                    $stmtInsert->close();
                }
            }

            $stmtCheck->close();
        }

        $conn->commit();
        echo "<script>alert('Budget updated successfully');window.location='list_budgets.php';</script>";
        exit;
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        echo "<script>alert('Error updating budget: " . $e->getMessage() . "');</script>";
    }
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar_ap.php';
?>

<div class="content-wrapper">
    <div class="card p-4" style="max-width:900px;margin:auto;">
        <h4 class="mb-4">Edit Budget - <?= htmlspecialchars($category) ?> (<?= $year ?>)</h4>

        <form method="post" class="row g-3">

            <!-- CATEGORY DROPDOWN -->
            <div class="col-md-6">
                <label class="form-label">Category</label>
                <select name="category_new" class="form-select" required>
                    <?php while ($c = $categories->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($c['category']) ?>" <?= ($c['category'] === $category) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['category']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <?php
            $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            foreach ($months as $m): ?>
                <div class="col-md-3">
                    <label class="form-label"><?= $monthNames[$m - 1] ?></label>
                    <input type="number" step="0.01" name="month_<?= $m ?>"
                        class="form-control" required value="<?= number_format($budgetData[$m], 2, '.', '') ?>">
                </div>
            <?php endforeach; ?>

            <div class="col-md-3">
                <button type="submit" class="btn btn-success w-100 mt-3">Update Budget</button>
            </div>
            <div class="col-md-3">
                <a href="list_budgets.php" class="btn btn-secondary w-100 mt-3">Back to List</a>
            </div>

        </form>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
ob_end_flush();
?>
