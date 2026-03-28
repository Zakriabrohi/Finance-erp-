<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';
require_once '../../modules/accounting_core/journal_helper.php';

/* ===============================
   ACCESS CONTROL
================================ */
if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], ['Admin', 'Accountant'])) {
    die("Access denied.");
}

/* ===============================
   FETCH SUPPLIERS
================================ */
$suppliers = [];
$supQ = $conn->query("SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name ASC");
if ($supQ) {
    $suppliers = $supQ->fetch_all(MYSQLI_ASSOC);
}

/* ===============================
   FETCH BUDGET CATEGORIES
================================ */
$budget_categories = [];
$res = $conn->query("SELECT DISTINCT category FROM budgets ORDER BY category ASC");
if ($res) {
    $budget_categories = $res->fetch_all(MYSQLI_ASSOC);
}

/* ===============================
   AUTO PO NUMBER
================================ */
function generatePONumber($conn)
{
    $res = $conn->query("SELECT po_number FROM purchase_orders ORDER BY po_id DESC LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $last = $res->fetch_assoc()['po_number'];
        $num = (int)str_replace('PO_', '', $last) + 1;
    } else {
        $num = 1;
    }
    return 'PO_' . str_pad($num, 4, '0', STR_PAD_LEFT);
}

$po_number_auto = generatePONumber($conn);

$error = "";
$success = "";

/* ===============================
   FORM SUBMIT
================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $po_number      = $po_number_auto;
    $supplier_id    = (int)($_POST['supplier_id'] ?? 0);
    $po_date        = $_POST['po_date'] ?? '';
    $category       = $_POST['category'] ?? '';
    $total_estimate = (float)($_POST['total_estimate'] ?? 0);
    $remark         = trim($_POST['remark'] ?? '');
    $status         = 'Pending';
    $created_by     = $_SESSION['user_id'];

    if ($supplier_id <= 0 || !$po_date || !$category || $total_estimate <= 0) {
        $error = "Please fill all required fields correctly.";
    }

    /* ======================================================
       MONTH-WISE BUDGET CHECK (ONLY NEW LOGIC)
    ====================================================== */
    if (!$error) {

        $po_month = (int)date('n', strtotime($po_date));
        $po_year  = (int)date('Y', strtotime($po_date));

        $stmt_budget = $conn->prepare("
            SELECT budget_id, allocated_amount, committed_amount
            FROM budgets
            WHERE category = ?
              AND period_month = ?
              AND period_year = ?
            LIMIT 1
        ");
        $stmt_budget->bind_param("sii", $category, $po_month, $po_year);
        $stmt_budget->execute();
        $budget = $stmt_budget->get_result()->fetch_assoc();
        $stmt_budget->close();

        if (!$budget) {
            $error = "No budget defined for " . date('F Y', strtotime($po_date));
        } else {
            $remaining = $budget['allocated_amount'] - $budget['committed_amount'];
            if ($total_estimate > $remaining) {
                $error = "Budget is low for "
                    . date('F Y', strtotime($po_date))
                    . ". Remaining: "
                    . number_format($remaining, 2);
            }
        }
    }

    /* ======================================================
       INSERT PO + UPDATE COMMITTED AMOUNT
    ====================================================== */
    if (!$error) {

        $conn->begin_transaction();

        try {
            $stmt = $conn->prepare("
    INSERT INTO purchase_orders
    (po_number, supplier_id, po_date, category,
     total_estimate, status, created_by, remark)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");
            $stmt->bind_param(
                "sissdsis",
                $po_number,
                $supplier_id,
                $po_date,
                $category,
                $total_estimate,
                $status,
                $created_by,
                $remark
            );
            $stmt->execute();
            $po_id = $stmt->insert_id; // ✅ FIXED
            $stmt->close();

            // ✅ Commit budget
            $upd = $conn->prepare("
    UPDATE budgets
    SET committed_amount = committed_amount + ?
    WHERE budget_id = ?
");
            $upd->bind_param("di", $total_estimate, $budget['budget_id']);
            $upd->execute();
            $upd->close();

            $supplier_name = '';
            if ($supplier_id > 0) {
                $stmt = $conn->prepare("SELECT supplier_name FROM suppliers WHERE supplier_id = ? LIMIT 1");
                $stmt->bind_param("i", $supplier_id);
                $stmt->execute();
                $supplier_name = $stmt->get_result()->fetch_assoc()['supplier_name'] ?? '';
                $stmt->close();
            }

            // Then pass it to createJournalEntry
            createJournalEntry(
                $conn,
                'Purchase Order',
                (int)$po_id,
                $po_date,
                'Purchase Order ' . $po_number,
                (int)$created_by,
                [
                    [
                        'account_name' => $category,
                        'debit'        => $total_estimate,
                        'credit'       => 0,
                        'remark'       => "PO Expense Commit - {$po_number}"
                    ],
                    [
                        'account_name' => 'Accounts Payable',
                        'debit'        => 0,
                        'credit'       => $total_estimate,
                        'remark'       => "PO Liability - {$po_number}"
                    ]

                ],
                $supplier_name
            );

            $conn->commit();
            header("Location: list_po.php");
            exit;
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Database error. Try again.";
        }
    }
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar_ap.php';
?>

<div class="content-wrapper" style="margin-left:240px; padding:25px;">
    <div class="d-flex justify-content-between mb-3">
        <h2>📑 Add Purchase Order</h2>
        <a href="list_po.php" class="btn btn-secondary">⬅ Back</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm p-4">
        <form method="post" class="row g-3">

            <div class="col-md-6">
                <label>PO Number</label>
                <input class="form-control" value="<?= $po_number_auto ?>" readonly>
            </div>

            <div class="col-md-6">
                <label>Supplier *</label>
                <select name="supplier_id" class="form-select" required>
                    <option value="">-- Select Supplier --</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= $s['supplier_id'] ?>">
                            <?= htmlspecialchars($s['supplier_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label>PO Date *</label>
                <input type="date" name="po_date" class="form-control" required value="<?= date('Y-m-d') ?>">
            </div>

            <div class="col-md-6">
                <label>Category *</label>
                <select name="category" class="form-select" required>
                    <option value="">-- Select Category --</option>
                    <?php foreach ($budget_categories as $b): ?>
                        <option value="<?= htmlspecialchars($b['category']) ?>">
                            <?= htmlspecialchars($b['category']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label>Total Estimate *</label>
                <input type="number" step="0.01" name="total_estimate" class="form-control" required>
            </div>

            <div class="col-md-6">
                <label>Remark</label>
                <textarea name="remark" class="form-control"></textarea>
            </div>

            <div class="col-12">
                <button class="btn btn-primary w-100">Save Purchase Order</button>
            </div>

        </form>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>