<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'].'/finance-erp/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/auth_check.php';

if(!isset($_GET['id'])){
    header("Location: list_expense_categories.php");
    exit;
}

$category_id = intval($_GET['id']);
$msg = '';

// Fetch category details
$q = $conn->query("SELECT * FROM expense_categories WHERE category_id='$category_id'");
if($q->num_rows == 0){
    header("Location: list_expense_categories.php");
    exit;
}
$category = $q->fetch_assoc();

// Handle form submit
if(isset($_POST['category_name'])){
    $new_name = trim($_POST['category_name']);
    $new_name_esc = $conn->real_escape_string($new_name);

    // Duplicate check
    $exists = $conn->query("SELECT category_id FROM expense_categories WHERE category_name='$new_name_esc' AND category_id!='$category_id' LIMIT 1");
    if($exists->num_rows > 0){
        $msg = "<div class='alert alert-danger'>Category name already exists!</div>";
    } else {
        $conn->query("UPDATE expense_categories SET category_name='$new_name_esc' WHERE category_id='$category_id'");
        header("Location: list_expense_categories.php?msg=".urlencode("Category updated successfully!"));
        exit;
    }
}
?>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/header.php'); ?>
<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/sidebar_ap.php'); ?>

<div class="content-wrapper" style="padding-top:80px;">
    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header"><h3>Edit Category</h3></div>
                <div class="card-body">
                    <?= $msg ?>
                    <form method="post">
                        <div class="form-group">
                            <label>Category Name</label>
                            <input type="text" name="category_name" class="form-control" value="<?= htmlspecialchars($category['category_name']) ?>" required>
                        </div>
                        <button type="submit" class="btn btn-primary mt-2">Save Changes</button>
                        <a href="list_expense_categories.php" class="btn btn-secondary mt-2">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/footer.php'); ?>
