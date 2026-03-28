<?php
ob_start(); // Start output buffering
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

// Handle form submission first
$dc_id = (int)($_GET['id'] ?? 0);
if($dc_id <= 0){
    die("Invalid ID");
}

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $challan_date = $_POST['challan_date'];
    $po_number = $_POST['po_number'];
    $customer_name = $_POST['customer_name'];
    $address = $_POST['address'];
    $contact_no = $_POST['contact_no'];
    $items = $_POST['item_description'];
    $quantities = $_POST['quantity'];

    // Update delivery_challans (without vehicle/transport/bilty)
    $stmt = $conn->prepare("UPDATE delivery_challans SET challan_date=?, po_number=?, customer_name=?, address=?, contact_no=? WHERE dc_id=?");
    $stmt->bind_param("sssssi",$challan_date,$po_number,$customer_name,$address,$contact_no,$dc_id);
    $stmt->execute();

    // Delete old items and insert new ones
    $conn->query("DELETE FROM delivery_challan_items WHERE dc_id = $dc_id");
    $item_stmt = $conn->prepare("INSERT INTO delivery_challan_items (dc_id, item_description, quantity) VALUES (?, ?, ?)");
    for($i=0; $i<count($items); $i++){
        $desc = $items[$i];
        $qty = $quantities[$i];
        $item_stmt->bind_param("isd",$dc_id,$desc,$qty);
        $item_stmt->execute();
    }

    // Redirect safely after update
    header("Location: list_dc.php?msg=updated");
    exit;
}

// Fetch delivery challan
$dc_result = $conn->query("SELECT * FROM delivery_challans WHERE dc_id = $dc_id");
if($dc_result->num_rows == 0){
    die("Delivery Challan not found");
}
$dc = $dc_result->fetch_assoc();

// Fetch items
$items_result = $conn->query("SELECT * FROM delivery_challan_items WHERE dc_id = $dc_id");

include('../../includes/header.php');
include('../../includes/sidebar_ar.php');
?>

<style>
.main-content {
    margin-left: 260px;
    margin-top: 70px;
    padding: 20px;
    min-height: calc(100vh - 70px);
    background-color: #f8f9fa;
}
@media (max-width: 768px) {
    .main-content { margin-left:0; margin-top:0; padding:15px; }
}
.challan-header img {
    max-height: 100px; /* Increased logo height */
    width: auto;
}
.item-row { margin-bottom: 10px; }
</style>

<div class="main-content">
<div class="container-fluid">

<div class="challan-header">
            <div>
                <img src="../../assets/images/logo of foundation second option circle-02.png" alt="Company Logo">
            </div>
    <h2>Edit Delivery Challan</h2>

    <form method="POST">
        <div class="row mb-3">
            <div class="col-md-3">
                <label>Challan No</label>
                <input type="text" class="form-control" name="challan_no" value="<?= $dc['challan_no'] ?>" readonly>
            </div>
            <div class="col-md-3">
                <label>Date</label>
                <input type="date" class="form-control" name="challan_date" value="<?= $dc['challan_date'] ?>" required>
            </div>
            <div class="col-md-3">
                <label>PO Number</label>
                <input type="text" class="form-control" name="po_number" value="<?= $dc['po_number'] ?>">
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-4">
                <label>Customer Name</label>
                <input type="text" class="form-control" name="customer_name" value="<?= $dc['customer_name'] ?>" required>
            </div>
            <div class="col-md-4">
                <label>Address</label>
                <input type="text" class="form-control" name="address" value="<?= $dc['address'] ?>" required>
            </div>
            <div class="col-md-4">
                <label>Contact No</label>
                <input type="text" class="form-control" name="contact_no" value="<?= $dc['contact_no'] ?>">
            </div>
        </div>

        <h5>Items</h5>
        <div id="items-container">
            <?php
            if($items_result->num_rows > 0){
                while($item = $items_result->fetch_assoc()){
                    echo '<div class="row item-row">
                        <div class="col-md-6">
                            <input type="text" class="form-control" name="item_description[]" value="'.$item['item_description'].'" required>
                        </div>
                        <div class="col-md-3">
                            <input type="number" class="form-control" name="quantity[]" value="'.$item['quantity'].'" required>
                        </div>
                        <div class="col-md-3">
                            <button type="button" class="btn btn-danger remove-item">Remove</button>
                        </div>
                    </div>';
                }
            }
            ?>
        </div>
        <button type="button" class="btn btn-primary mb-3" id="add-item">Add Item</button>

        <button type="submit" class="btn btn-success">Update Delivery Challan</button>
    </form>
</div>
</div>

<?php include('../../includes/footer.php'); ?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function(){
    // Add new item row
    $("#add-item").click(function(){
        var row = `<div class="row item-row">
            <div class="col-md-6">
                <input type="text" class="form-control" name="item_description[]" placeholder="Item Description" required>
            </div>
            <div class="col-md-3">
                <input type="number" class="form-control" name="quantity[]" placeholder="Quantity" required>
            </div>
            <div class="col-md-3">
                <button type="button" class="btn btn-danger remove-item">Remove</button>
            </div>
        </div>`;
        $("#items-container").append(row);
    });

    // Remove item row
    $(document).on('click', '.remove-item', function(){
        $(this).closest('.item-row').remove();
    });
});
</script>

<?php
ob_end_flush(); // Flush output buffer at the end
?>
