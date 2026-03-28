<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'].'/finance-erp/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/auth_check.php';

$expense_id = (int)($_GET['id'] ?? 0);
if ($expense_id <= 0) {
    die("Invalid Expense ID");
}

/* ===============================
   FETCH EXPENSE DETAIL
   =============================== */
$stmt = $conn->prepare("
    SELECT e.expense_date, e.expense_name, e.amount,
           c.category_name, sc.subcategory_name, a.account_name
    FROM expenses e
    LEFT JOIN expense_subcategories sc ON sc.subcategory_id = e.subcategory_id
    LEFT JOIN expense_categories c ON c.category_id = sc.category_id
    LEFT JOIN chart_of_accounts a ON a.account_id = e.account_id
    WHERE e.expense_id = ?
");
$stmt->bind_param("i", $expense_id);
$stmt->execute();
$expense = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$expense) {
    die("Expense not found");
}
?>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/header.php'); ?>
<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/sidebar_ap.php'); ?>

<div class="content-wrapper" style="padding-top:80px;">
<section class="content">
<div class="container-fluid">

<div class="card">
<div class="card-header">
<h3 class="card-title">View Expense</h3>
</div>

<div class="card-body">

<table class="table table-bordered">
<tr>
<th width="30%">Expense Date</th>
<td><?php echo $expense['expense_date']; ?></td>
</tr>

<tr>
<th>Expense Description</th>
<td><?php echo htmlspecialchars($expense['expense_name']); ?></td>
</tr>

<tr>
<th>Category</th>
<td><?php echo $expense['category_name']; ?></td>
</tr>

<tr>
<th>Subcategory</th>
<td><?php echo $expense['subcategory_name']; ?></td>
</tr>

<tr>
<th>Account</th>
<td><?php echo $expense['account_name']; ?></td>
</tr>

<tr>
<th>Amount</th>
<td><?php echo number_format($expense['amount'],2); ?></td>
</tr>
</table>

<a href="list_expenses.php" class="btn btn-secondary">Back to List</a>

</div>
</div>

</div>
</section>
</div>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/footer.php'); ?>
