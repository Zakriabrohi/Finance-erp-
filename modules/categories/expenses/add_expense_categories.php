<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'].'/finance-erp/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/auth_check.php';

// ====================
// AJAX Handlers (top)
// ====================

// Load subcategories dynamically
if(isset($_POST['action']) && $_POST['action'] == 'load_subcategories'){
    $category_id = $_POST['category_id'] ?? 0;
    echo '<option value="">Select Subcategory</option>';
    if($category_id != 0){
        $q = $conn->query("SELECT * FROM expense_subcategories WHERE category_id='$category_id' ORDER BY subcategory_name ASC");
        while($row = $q->fetch_assoc()){
            echo '<option value="'.$row['subcategory_id'].'">'.$row['subcategory_name'].'</option>';
        }
    }
    exit;
}

// Save category/subcategory via AJAX
if(isset($_POST['action']) && $_POST['action'] == 'save'){

    $category_id = $_POST['category_id'] ?? '';
    $new_category_name = trim($_POST['new_category_name'] ?? '');
    $subcategory_id = $_POST['subcategory_id'] ?? '';
    $new_subcategory_name = trim($_POST['new_subcategory_name'] ?? '');

    $message = '';

    // -------------------------
    // Handle Category
    // -------------------------
    if($new_category_name != ''){
        $cat_name_esc = $conn->real_escape_string($new_category_name);
        $exists = $conn->query("SELECT category_id FROM expense_categories WHERE category_name='$cat_name_esc' LIMIT 1");
        if($exists->num_rows > 0){
            $message .= "<script>alert('Category already exists!');</script>";
        } else {
            $conn->query("INSERT INTO expense_categories (category_name) VALUES ('$cat_name_esc')");
            $category_id = $conn->insert_id;
            $message .= "<div class='alert alert-success'>New category added!</div>";
        }
    }

    // -------------------------
    // Handle Subcategory
    // -------------------------
    if($new_subcategory_name != '' && $category_id != ''){
        $subcat_name_esc = $conn->real_escape_string($new_subcategory_name);
        $exists = $conn->query("SELECT subcategory_id FROM expense_subcategories WHERE category_id='$category_id' AND subcategory_name='$subcat_name_esc' LIMIT 1");
        if($exists->num_rows > 0){
            $message .= "<script>alert('Subcategory already exists under selected category!');</script>";
        } else {
            $conn->query("INSERT INTO expense_subcategories (category_id, subcategory_name) VALUES ('$category_id','$subcat_name_esc')");
            $message .= "<div class='alert alert-success'>New subcategory added!</div>";
        }
    }

    echo $message;
    exit;
}

// ====================
// Fetch existing categories for dropdown
// ====================
$categories = [];
$q = $conn->query("SELECT * FROM expense_categories ORDER BY category_name ASC");
while($row = $q->fetch_assoc()){
    $categories[] = $row;
}
?>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/header.php'); ?>
<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/sidebar_ap.php'); ?>

<div class="content-wrapper" style="padding-top:80px;">
    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Add / Select Expense Category & Subcategory</h3>
                </div>
                <div class="card-body">

                    <div id="message"></div>

                    <form id="expenseForm">
                        <!-- CATEGORY -->
                        <div class="form-group mb-3">
                            <label>Category</label>
                            <select name="category_id" id="category" class="form-control">
                                <option value="">Select Category</option>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?= $cat['category_id'] ?>"><?= $cat['category_name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Or add new category below:</small>
                            <input type="text" name="new_category_name" id="new_category_name" class="form-control mt-1" placeholder="New Category Name">
                        </div>

                        <!-- SUBCATEGORY -->
                        <div class="form-group mb-3">
                            <label>Subcategory</label>
                            <select name="subcategory_id" id="subcategory" class="form-control">
                                <option value="">Select Subcategory</option>
                            </select>
                            <small class="form-text text-muted">Or add new subcategory below:</small>
                            <input type="text" name="new_subcategory_name" id="new_subcategory_name" class="form-control mt-1" placeholder="New Subcategory Name">
                        </div>

                        <button type="submit" class="btn btn-primary">Save</button>
                    </form>

                </div>
            </div>
        </div>
    </section>
</div>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/footer.php'); ?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function(){

    // Load subcategories when category changes
    $('#category').change(function(){
        var category_id = $(this).val();
        if(category_id != ''){
            $.post('', {action:'load_subcategories', category_id: category_id}, function(data){
                $('#subcategory').html(data);
            });
        } else {
            $('#subcategory').html('<option value="">Select Subcategory</option>');
        }
    });

    // Submit form via AJAX
    $('#expenseForm').submit(function(e){
        e.preventDefault();
        $.post('', $(this).serialize() + '&action=save', function(response){
            $('#message').html(response);

            // Reload categories dropdown via AJAX
            $.ajax({
                url: '',
                type: 'POST',
                data: {action:'load_categories'},
                success: function(data){
                    $('#category').html(data);
                    $('#subcategory').html('<option value="">Select Subcategory</option>');
                    $('#new_category_name').val('');
                    $('#new_subcategory_name').val('');
                }
            });
        });
    });

    // Handle AJAX load_categories inside same file
    <?php
    if(isset($_POST['action']) && $_POST['action'] == 'load_categories'){
        $q = $conn->query("SELECT * FROM expense_categories ORDER BY category_name ASC");
        echo 'var options = "<option value=\'\'>Select Category</option>";';
        while($row = $q->fetch_assoc()){
            echo 'options += "<option value=\''.$row['category_id'].'\'>'.$row['category_name'].'</option>";';
        }
        echo '$("#category").html(options);';
        exit;
    }
    ?>
});
</script>
