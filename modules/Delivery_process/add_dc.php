<?php
ob_start();
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/header.php';
require_once '../../includes/sidebar_ap.php';


// ==========================================
// FUNCTION: Generate Unique Challan Number
// ==========================================
function generateChallanNo($conn) {
    $result = $conn->query("SELECT challan_no FROM delivery_challans ORDER BY dc_id DESC LIMIT 1");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $last_no = $row['challan_no'];
        $number = (int)substr($last_no, 3);
        $number++;
        return "DC-" . str_pad($number, 5, "0", STR_PAD_LEFT);
    }
    return "DC-00001";
}

// ==========================================
// SAVE FORM
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $challan_no   = generateChallanNo($conn);
    $challan_date = $_POST['challan_date'];

    // OPTIONAL PO NUMBER (can be NULL)
    $po_number    = $_POST['po_number'] ?? null;

    $customer_id = $_POST['customer_name'];
    $address     = $_POST['address'];
    $contact_no  = $_POST['contact_no'];

    // Items
    $item_desc_arr = $_POST['item_description'];
    $qty_arr       = $_POST['quantity'];

    // Fetch customer name
    $c = $conn->prepare("SELECT client_name FROM clients WHERE client_id=?");
    $c->bind_param("i", $customer_id);
    $c->execute();
    $customer_name = $c->get_result()->fetch_assoc()['client_name'];
    $c->close();

    // Start Transaction
    $conn->begin_transaction();

    try {

        // 1️⃣ Insert into delivery_challans
        $stmt = $conn->prepare("
            INSERT INTO delivery_challans 
            (challan_no, challan_date, po_number, customer_name, address, contact_no)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        if (!$stmt) {
            throw new Exception($conn->error);
        }

        $stmt->bind_param(
            "ssssss",
            $challan_no,
            $challan_date,
            $po_number,
            $customer_name,
            $address,
            $contact_no
        );

        $stmt->execute();
        $dc_id = $stmt->insert_id;
        $stmt->close();

        // 2️⃣ Insert Items
        $item_stmt = $conn->prepare("
            INSERT INTO delivery_challan_items 
            (dc_id, item_description, quantity)
            VALUES (?, ?, ?)
        ");

        if (!$item_stmt) {
            throw new Exception($conn->error);
        }

        foreach ($item_desc_arr as $i => $desc) {
            $qty = (float)$qty_arr[$i];
            $item_stmt->bind_param("isd", $dc_id, $desc, $qty);
            $item_stmt->execute();
        }

        $item_stmt->close();

        // Commit
        $conn->commit();

        echo "<script>
                alert('Delivery Challan Added Successfully!');
                window.location.href='list_dc.php';
              </script>";
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        die("ERROR: " . $e->getMessage());
    }
}

// Fetch clients
$clients = $conn->query("SELECT * FROM clients ORDER BY client_name ASC");
?>

<style>
.main-content { margin-left:260px; margin-top:70px; padding:20px; background:#f8f9fa; min-height:100vh; }
.item-row { margin-bottom:10px; }
.challan-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
.challan-header img { max-height:100px; }
</style>

<div class="main-content">
<div class="container-fluid">

    <div class="challan-header">
        <div>
            <img src="../../assets/images/logo of foundation second option circle-02.png">
            <h2>Add Delivery Challan</h2>
        </div>
    </div>

    <form method="POST">

        <div class="row mb-3">
            <div class="col-md-3">
                <label>Challan No</label>
                <input type="text" class="form-control" value="<?= generateChallanNo($conn); ?>" readonly>
            </div>

            <div class="col-md-3">
                <label>Date</label>
                <input type="date" class="form-control" name="challan_date" required>
            </div>
        </div>

        <div class="row mb-3">

            <div class="col-md-4">
                <label>Customer Name</label>
                <select name="customer_name" id="customer_name" class="form-control" required>
                    <option value="">Select Customer</option>
                    <?php while($c = $clients->fetch_assoc()) { ?>
                        <option 
                            value="<?= $c['client_id']; ?>"
                            data-address="<?= $c['address']; ?>"
                            data-contact="<?= $c['contact_number']; ?>">
                            <?= $c['client_name']; ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="col-md-4">
                <label>Address</label>
                <input type="text" class="form-control" id="address" name="address" required>
            </div>

            <div class="col-md-4">
                <label>Contact No</label>
                <input type="text" class="form-control" id="contact_no" name="contact_no">
            </div>
        </div>

        <h5>Items</h5>

        <div id="items-container">
            <div class="row item-row">
                <div class="col-md-6">
                    <input type="text" class="form-control" name="item_description[]" required>
                </div>
                <div class="col-md-3">
                    <input type="number" step="0.01" class="form-control" name="quantity[]" required>
                </div>
                <div class="col-md-3">
                    <button type="button" class="btn btn-danger remove-item">Remove</button>
                </div>
            </div>
        </div>

        <button type="button" class="btn btn-primary mb-3" id="add-item">Add Item</button>
        <button type="submit" class="btn btn-success">Save Delivery Challan</button>

    </form>
</div>
</div>

<?php include('../../includes/footer.php'); ?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$("#customer_name").change(function(){
    $("#address").val($(this).find(':selected').data("address"));
    $("#contact_no").val($(this).find(':selected').data("contact"));
});

$("#add-item").click(function(){
    $("#items-container").append(`
        <div class="row item-row">
            <div class="col-md-6">
                <input type="text" class="form-control" name="item_description[]" required>
            </div>
            <div class="col-md-3">
                <input type="number" step="0.01" class="form-control" name="quantity[]" required>
            </div>
            <div class="col-md-3">
                <button type="button" class="btn btn-danger remove-item">Remove</button>
            </div>
        </div>
    `);
});

$(document).on('click','.remove-item',function(){
    $(this).closest('.item-row').remove();
});
</script>

<?php ob_end_flush(); ?>
