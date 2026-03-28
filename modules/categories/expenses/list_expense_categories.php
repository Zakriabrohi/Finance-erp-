<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'].'/finance-erp/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/auth_check.php';

// ==========================
// Handle Delete action
// ==========================
if(isset($_GET['delete']) && isset($_GET['type'])){
    $id = intval($_GET['delete']);
    $type = $_GET['type'];

    if($type == 'category'){
        // Delete all subcategories first
        $conn->query("DELETE FROM expense_subcategories WHERE category_id='$id'");
        // Delete category
        $conn->query("DELETE FROM expense_categories WHERE category_id='$id'");
        $msg = "Category and its subcategories deleted successfully!";
    } elseif($type == 'subcategory'){
        $conn->query("DELETE FROM expense_subcategories WHERE subcategory_id='$id'");
        $msg = "Subcategory deleted successfully!";
    }

    // Redirect to same page to refresh list
    header("Location: list_expense_categories.php?msg=".urlencode($msg));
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
                    <h3 class="card-title">Expense Categories & Subcategories List</h3>
                </div>
                <div class="card-body">

                    <?php if(isset($_GET['msg'])): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
                    <?php endif; ?>

                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Category Name</th>
                                <th>Subcategory Name</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $i = 1;
                        $cat_q = $conn->query("SELECT * FROM expense_categories ORDER BY category_name ASC");
                        while($cat = $cat_q->fetch_assoc()){
                            $sub_q = $conn->query("SELECT * FROM expense_subcategories WHERE category_id='".$cat['category_id']."' ORDER BY subcategory_name ASC");
                            $sub_count = $sub_q->num_rows;

                            if($sub_count > 0){
                                while($sub = $sub_q->fetch_assoc()){
                                    echo "<tr>";
                                    echo "<td>".$i++."</td>";
                                    echo "<td>".$cat['category_name']."</td>";
                                    echo "<td>".$sub['subcategory_name']."</td>";
                                    echo "<td>
                                            <a href='edit_category.php?id=".$cat['category_id']."' class='btn btn-sm btn-warning'>Edit Category</a>
                                            <a href='edit_subcategory.php?id=".$sub['subcategory_id']."' class='btn btn-sm btn-info'>Edit Subcategory</a>
                                            <a href='?delete=".$sub['subcategory_id']."&type=subcategory' class='btn btn-sm btn-danger' onclick=\"return confirm('Are you sure to delete this subcategory?')\">Delete Subcategory</a>
                                          </td>";
                                    echo "</tr>";
                                }
                            } else {
                                // Category without subcategory
                                echo "<tr>";
                                echo "<td>".$i++."</td>";
                                echo "<td>".$cat['category_name']."</td>";
                                echo "<td>No Subcategory</td>";
                                echo "<td>
                                        <a href='edit_category.php?id=".$cat['category_id']."' class='btn btn-sm btn-warning'>Edit Category</a>
                                        <a href='?delete=".$cat['category_id']."&type=category' class='btn btn-sm btn-danger' onclick=\"return confirm('Are you sure to delete this category and all its subcategories?')\">Delete Category</a>
                                      </td>";
                                echo "</tr>";
                            }
                        }
                        ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/footer.php'); ?>
