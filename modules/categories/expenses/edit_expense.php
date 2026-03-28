<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'].'/finance-erp/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/auth_check.php';

$expense_id = (int)($_GET['id'] ?? 0);
if ($expense_id <= 0) {
    die("Invalid Expense ID");
}

/* ===============================
   FETCH EXPENSE DATA
   =============================== */
$stmt = $conn->prepare("
    SELECT expense_name, expense_date, amount, subcategory_id, account_id
    FROM expenses
    WHERE expense_id = ?
");
$stmt->bind_param("i", $expense_id);
$stmt->execute();
$expense = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$expense) {
    die("Expense not found");
}

/* ===============================
   UPDATE EXPENSE
   =============================== */
if (isset($_POST['update_expense'])) {

    $expense_name   = $_POST['expense_name'];
    $expense_date   = $_POST['expense_date'];
    $subcategory_id = (int)$_POST['subcategory_id'];
    $account_id     = (int)$_POST['account_id'];
    $amount         = (float)$_POST['amount'];

    $stmt = $conn->prepare("
        UPDATE expenses
        SET expense_name = ?, expense_date = ?, subcategory_id = ?, account_id = ?, amount = ?
        WHERE expense_id = ?
    ");
    $stmt->bind_param(
        "ssiiii",
        $expense_name,
        $expense_date,
        $subcategory_id,
        $account_id,
        $amount,
        $expense_id
    );
    $stmt->execute();
    $stmt->close();

    header("Location: list_expenses.php?updated=1");
    exit;
}
?>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/header.php'); ?>
<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/sidebar_ap.php'); ?>

<div class="content-wrapper" style="padding-top:80px;">
<section class="content">
<div class="container-fluid">

<div class="card">
<div class="card-header">
<h3 class="card-title">Edit Expense</h3>
</div>

<div class="card-body">
<form method="post">

<div class="row">
<div class="col-md-6">
<div class="form-group">
<label>Expense Description</label>
<input type="text" name="expense_name" class="form-control"
       value="<?php echo htmlspecialchars($expense['expense_name']); ?>" required>
</div>
</div>

<div class="col-md-6">
<div class="form-group">
<label>Date</label>
<input type="date" name="expense_date" class="form-control"
       value="<?php echo $expense['expense_date']; ?>" required>
</div>
</div>
</div>

<div class="row">
<div class="col-md-6">
<div class="form-group">
<label>Subcategory</label>
<select name="subcategory_id" class="form-control" required>
<option value="">Select Subcategory</option>
<?php
$subQ = $conn->query("
    SELECT sc.subcategory_id, sc.subcategory_name, c.category_name
    FROM expense_subcategories sc
    LEFT JOIN expense_categories c ON c.category_id = sc.category_id
");
while ($s = $subQ->fetch_assoc()) {
    $selected = ($s['subcategory_id'] == $expense['subcategory_id']) ? 'selected' : '';
    echo "<option value='{$s['subcategory_id']}' $selected>
            {$s['category_name']} → {$s['subcategory_name']}
          </option>";
}
?>
</select>
</div>
</div>

<div class="col-md-6">
<div class="form-group">
<label>Account</label>
<select name="account_id" class="form-control" required>
<option value="">Select Account</option>
<?php
$accQ = $conn->query("SELECT account_id, account_name FROM chart_of_accounts");
while ($a = $accQ->fetch_assoc()) {
    $selected = ($a['account_id'] == $expense['account_id']) ? 'selected' : '';
    echo "<option value='{$a['account_id']}' $selected>{$a['account_name']}</option>";
}
?>
</select>
</div>
</div>
</div>

<div class="row">
<div class="col-md-6">
<div class="form-group">
<label>Amount</label>
<input type="number" step="0.01" name="amount" class="form-control"
       value="<?php echo $expense['amount']; ?>" required>
</div>
</div>
</div>

<button type="submit" name="update_expense" class="btn btn-success">Update Expense</button>
<a href="list_expenses.php" class="btn btn-secondary">Cancel</a>

</form>
</div>
</div>

</div>
</section>
</div>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/footer.php'); ?>
