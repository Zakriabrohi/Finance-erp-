<?php
require_once $_SERVER['DOCUMENT_ROOT'].'/finance-erp/config/config.php';

$category_id = (int)($_POST['category_id'] ?? 0);
if($category_id > 0){
    $q = $conn->query("SELECT * FROM expense_subcategories WHERE category_id=$category_id ORDER BY subcategory_name ASC");
    echo "<option value=''>Select Subcategory</option>";
    while($row = $q->fetch_assoc()){
        echo "<option value='{$row['subcategory_id']}'>{$row['subcategory_name']}</option>";
    }
} else {
    echo "<option value=''>Select Subcategory</option>";
}
?>
