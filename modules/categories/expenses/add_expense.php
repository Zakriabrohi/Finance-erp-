<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/finance-erp/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/auth_check.php';
?>

<?php include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/header.php'); ?>
<?php include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/sidebar_ap.php'); ?>

<div class="content-wrapper" style="padding-top:80px;">
    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Add Expense</h3>
                    <a href="add_expense_categories.php" class="btn btn-sm btn-success mb-2">Add Category / Subcategory</a>
                </div>
                <div class="card-body">
                    <form id="expenseForm" method="post" action="save_expense.php">
                        <div class="form-group">
                            <label>Expense Description</label>
                            <input type="text" name="expense_name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Category</label>
                            <select name="category_id" id="category" class="form-control" required>
                                <option value="">Select Category</option>
                                <?php
                                $q = $conn->query("SELECT * FROM expense_categories ORDER BY category_name ASC");
                                while ($row = $q->fetch_assoc()) {
                                    echo "<option value='{$row['category_id']}'>{$row['category_name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Subcategory</label>
                            <select name="subcategory_id" id="subcategory" class="form-control" required>
                                <option value="">Select Subcategory</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Expense Account</label>
                            <select name="account_id" class="form-control" required>
                                <option value="">Select Account</option>
                                <?php
                                $q = $conn->query("SELECT * FROM chart_of_accounts WHERE account_type='Expense'");
                                while ($row = $q->fetch_assoc()) {
                                    echo "<option value='{$row['account_id']}'>{$row['account_name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Amount</label>
                            <input type="number" step="0.01" name="amount" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Expense Date</label>
                            <input type="date" name="expense_date" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Save Expense</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        $('#category').change(function() {
            var category_id = $(this).val();
            if (category_id != '') {
                $.ajax({
                    url: 'get_subcategories.php',
                    type: 'POST',
                    data: { category_id: category_id },
                    success: function(data) { $('#subcategory').html(data); }
                });
            } else {
                $('#subcategory').html('<option value="">Select Subcategory</option>');
            }
        });
    });
</script>

<?php include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/footer.php'); ?>
