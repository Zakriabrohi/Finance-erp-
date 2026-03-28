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

/* =========================
   ADD CATEGORY LOGIC
========================= */
if (isset($_POST['add_category'])) {

    $new_category = trim($_POST['new_category'] ?? '');

    if ($new_category === '') {
        $error = "Category name is required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO budget_category (category) VALUES (?)");

        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }

        $stmt->bind_param("s", $new_category);

        if ($stmt->execute()) {
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } else {
            $error = "Failed to add category.";
        }
        $stmt->close();
    }
}

/* =========================
   CREATE BUDGET (NEW ROW ONLY)
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['category']) && !isset($_POST['add_category']) && !isset($_POST['special_budget_btn'])) {

    $category   = trim($_POST['category'] ?? '');
    $month      = (int)($_POST['period_month'] ?? 0);
    $year       = (int)($_POST['period_year'] ?? 0);
    $allocated  = (float)($_POST['allocated_amount'] ?? 0);
    $created_by = $_SESSION['user_id'];

    if (empty($category) || $month <= 0 || $year <= 0 || $allocated <= 0) {
        $error = "Please fill all required fields correctly.";
    } else {

        try {
            $insertSql = "
                INSERT INTO budgets
                (category, department, period_month, period_year, allocated_amount, committed_amount, actual_amount, created_by)
                VALUES (?, NULL, ?, ?, ?, 0, 0, ?)
            ";
            $insertStmt = $conn->prepare($insertSql);
            if (!$insertStmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }

            $insertStmt->bind_param(
                "siidi",
                $category,
                $month,
                $year,
                $allocated,
                $created_by
            );

            if ($insertStmt->execute()) {
                header("Location: list_budgets.php");
                exit;
            }
            $insertStmt->close();
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                echo "<script>alert('❌ Budget for this Category, Month, and Year already exists!');</script>";
            } else {
                echo "<script>alert('Error: " . $e->getMessage() . "');</script>";
            }
        }
    }
}

/* =========================
   ADD SPECIAL BUDGET
========================= */
if (isset($_POST['special_budget_btn'])) {
    $category   = trim($_POST['category'] ?? '');
    $month      = (int)($_POST['period_month'] ?? 0);
    $year       = (int)($_POST['period_year'] ?? 0);
    $special    = (float)($_POST['special_budget'] ?? 0);
    $created_by = $_SESSION['user_id'];

    if (empty($category) || $month <= 0 || $year <= 0 || $special <= 0) {
        echo "<script>alert('❌ Please fill all fields correctly.');</script>";
    } else {
        // Check if budget exists
        $stmtCheck = $conn->prepare("SELECT budget_id, allocated_amount FROM budgets WHERE category=? AND period_month=? AND period_year=?");
        $stmtCheck->bind_param("sii", $category, $month, $year);
        $stmtCheck->execute();
        $resCheck = $stmtCheck->get_result()->fetch_assoc();
        $stmtCheck->close();

        if (!$resCheck) {
            echo "<script>alert('❌ Budget not created for this category/month/year. Please create budget first.');</script>";
        } else {
            // Update allocated_amount
            $stmtUpdate = $conn->prepare("UPDATE budgets SET allocated_amount = allocated_amount + ? WHERE budget_id=?");
            $stmtUpdate->bind_param("di", $special, $resCheck['budget_id']);
            $stmtUpdate->execute();
            $stmtUpdate->close();

            // Insert into special_budget_log with correct column names
            $stmtLog = $conn->prepare("
    INSERT INTO special_budget_log
    (budget_id, category, period_month, period_year, added_amount, added_by)
    VALUES (?, ?, ?, ?, ?, ?)
");
            if (!$stmtLog) {
                die("Prepare failed: " . $conn->error);
            }

            $stmtLog->bind_param(
                "isiiid",
                $resCheck['budget_id'],
                $category,
                $month,
                $year,
                $special,
                $created_by
            );
            $stmtLog->execute();
            $stmtLog->close();
        }
    }
}

/* FETCH CATEGORIES */
$sql = $conn->query("SELECT * FROM budget_category");

require_once '../../includes/header.php';
require_once '../../includes/sidebar_ap.php';
?>

<div class="content-wrapper">
    <div class="card p-4" style="max-width:900px;margin:auto;">
        <h4 class="mb-4">Create Budget</h4>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Normal Budget Form -->
        <form method="post" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Category</label>
                <select name="category" class="form-select" required>
                    <option value="">-- Select category --</option>
                    <?php
                    $sql->data_seek(0);
                    while ($b = $sql->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($b['category']) ?>">
                            <?= htmlspecialchars($b['category']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Period Month</label>
                <input type="number" name="period_month" min="1" max="12"
                    class="form-control" required value="<?= $_POST['period_month'] ?? date('m') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Period Year</label>
                <input type="number" name="period_year" min="2000" max="2100"
                    class="form-control" required value="<?= $_POST['period_year'] ?? date('Y') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Allocated Amount</label>
                <input type="number" step="0.01" name="allocated_amount"
                    class="form-control" required value="<?= $_POST['allocated_amount'] ?? '' ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    Create Budget
                </button>
            </div>
        </form>

        <hr class="my-4">

        <!-- Add New Category -->
        <h4 class="mb-4">Create Category</h4>

        <form method="post" class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Add New Category</label>
                <input type="text" name="new_category" class="form-control" required>
            </div>
            <div class="col-md-6 d-flex align-items-end">
                <button type="submit" name="add_category" class="btn btn-info w-100">
                    Add Category
                </button>
            </div>
        </form>

        <hr class="my-4">

        <!-- Special Budget Form -->
        <h4 class="mb-4">Special Budget</h4>

        <form method="post" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Category</label>
                <select name="category" class="form-select" required>
                    <option value="">-- Select category --</option>
                    <?php
                    $sql->data_seek(0);
                    while ($b = $sql->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($b['category']) ?>">
                            <?= htmlspecialchars($b['category']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Special Budget Amount</label>
                <input type="number" step="0.01" name="special_budget" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Period Month</label>
                <input type="number" name="period_month" min="1" max="12"
                    class="form-control" required value="<?= $_POST['period_month'] ?? date('m') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Period Year</label>
                <input type="number" name="period_year" min="2000" max="2100"
                    class="form-control" required value="<?= $_POST['period_year'] ?? date('Y') ?>">
            </div>
            <div class="col-md-6 d-flex align-items-end">
                <button type="submit" name="special_budget_btn" class="btn btn-danger w-100">
                    Add Special Budget
                </button>
            </div>
        </form>

    </div>
</div>

<?php
require_once '../../includes/footer.php';
ob_end_flush();
?>