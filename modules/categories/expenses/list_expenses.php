<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'].'/finance-erp/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/auth_check.php';

/* ===============================
   DELETE EXPENSE (SAME FILE)
   =============================== */
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];

    if ($delete_id > 0) {
        $stmt = $conn->prepare("DELETE FROM expenses WHERE expense_id = ?");
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();
        $stmt->close();

        header("Location: list_expenses.php?deleted=1");
        exit;
    }
}
?>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/header.php'); ?>
<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/sidebar_ap.php'); ?>

<div class="content-wrapper" style="padding-top:80px;">
<section class="content">
<div class="container-fluid">

<?php if(isset($_GET['deleted'])){ ?>
<div class="alert alert-success">Expense deleted successfully.</div>
<?php } ?>

<div class="card">
<div class="card-header">
<h3 class="card-title">All Expenses</h3>
</div>

<div class="card-body">
<table class="table table-bordered table-striped">
<thead>
<tr>
<th>Date</th>
<th>Expense Name</th>
<th>Category</th>
<th>Subcategory</th>
<th>Account</th>
<th>Amount</th>
<th>Action</th>
</tr>
</thead>
<tbody>

<?php
$total_amount = 0;

$sql = "SELECT e.expense_id, e.expense_date, e.expense_name, e.amount,
               sc.subcategory_name, c.category_name, a.account_name
        FROM expenses e
        LEFT JOIN expense_subcategories sc ON sc.subcategory_id = e.subcategory_id
        LEFT JOIN expense_categories c ON c.category_id = sc.category_id
        LEFT JOIN chart_of_accounts a ON a.account_id = e.account_id
        ORDER BY e.expense_date DESC";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $total_amount += $row['amount'];
        ?>
        <tr>
            <td><?php echo $row['expense_date']; ?></td>
            <td><?php echo $row['expense_name']; ?></td>
            <td><?php echo $row['category_name']; ?></td>
            <td><?php echo $row['subcategory_name']; ?></td>
            <td><?php echo $row['account_name']; ?></td>
            <td><?php echo number_format($row['amount'], 2); ?></td>
            <td>
                <a href="view_expense.php?id=<?php echo $row['expense_id']; ?>" class="btn btn-info btn-sm">View</a>
                <a href="edit_expense.php?id=<?php echo $row['expense_id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                <a href="list_expenses.php?delete_id=<?php echo $row['expense_id']; ?>"
                   class="btn btn-danger btn-sm"
                   onclick="return confirm('Are you sure you want to delete this expense?');">
                   Delete
                </a>
            </td>
        </tr>
        <?php
    }
} else {
    echo "<tr><td colspan='7'>No expenses found</td></tr>";
}
?>

</tbody>
<tfoot>
<tr>
<th colspan="6" style="text-align:right">Total:</th>
<th><?php echo number_format($total_amount,2); ?></th>
</tr>
</tfoot>
</table>
</div>
</div>

</div>
</section>
</div>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/footer.php'); ?>
