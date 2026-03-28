<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'].'/finance-erp/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/auth_check.php';

if(!isset($_GET['id'])){
    header("Location: list_expense_categories.php");
    exit;
}

$subcategory_id = intval($_GET['id']);
$msg = '';

// Fetch subcategory details
$q = $conn->query("SELECT * FROM expense_subcategories WHERE subcategory_id='$subcategory_id'");
if($q->num_rows == 0){
    header("Location: list_expense_categories.php");
    exit;
}
$subcategory = $q->fetch_assoc();

// Fetch all categories for dropdown
$categories = [];
$cat_q = $conn->query("SELECT * FROM expense_categories ORDER BY category_name ASC");
while($row = $cat_q->fetch_assoc()){
    $categories[] = $row;
}

// Handle form submit
if(isset($_POST['subcategory_name']) && isset($_POST['category_id'])){
    $new_name = trim($_POST['subcategory_name']);
    $category_id = intval($_POST['category_id']);
    $new_name_esc = $conn->real_escape_string($new_name);

    // Duplicate check
    $exists = $conn->query("SELECT subcategory_id FROM expense_subcategories WHERE subcategory_name='$new_name_esc' AND category_id='$category_id' AND subcategory_id!='$subcategory_id' LIMIT 1");
    if($exists->num_rows > 0){
        $msg = "<div class='alert alert-danger'>Subcategory already exists under this category!</div>";
    } else {
        $conn->query("UPDATE expense_subcategories SET subcategory_name='$new_name_esc', category_id='$category_id' WHERE subcategory_id='$subcategory_id'");
        header("Location: list_expense_categories.php?msg=".urlencode("Subcategory updated successfully!"));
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
                <div class="card-header"><h3>Edit Subcategory</h3></div>
                <div class="card-body">
                    <?= $msg ?>
                    <form method="post">
                        <div class="form-group">
                            <label>Category</label>
                            <select name="category_id" class="form-control" required>
                                <option value="">Select Category</option>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?= $cat['category_id'] ?>" <?= $cat['category_id']==$subcategory['category_id'] ? 'selected':'' ?>><?= $cat['category_name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group mt-2">
                            <label>Subcategory Name</label>
                            <input type="text" name="subcategory_name" class="form-control" value="<?= htmlspecialchars($subcategory['subcategory_name']) ?>" required>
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
