<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

include('../../includes/header.php');
include('../../includes/sidebar_ap.php');

$id = (int)($_GET['id'] ?? 0);
if($id <= 0){
    die("Invalid Requisition ID");
}

/* ================================================================
   PROCESS UPDATE (SUBMIT)
================================================================ */
if(isset($_POST['submit'])) {

    $department = $_POST['department_name'];
    $requisitioner = $_POST['requisitioner_name'];
    $request_date = $_POST['request_date'];
    $need_date = $_POST['need_date'];
    $Justification_for_purchase = $_POST['justification'];  // FIXED
    $special_instructions = $_POST['special'];

    $item_nos = $_POST['item_no'];
    $item_names = $_POST['item_name'];
    $item_descs = $_POST['item_description'];
    $quantities = $_POST['quantity'];
    $prices = $_POST['price'];

    // REMOVE OLD ITEMS
    $stmt_del = $conn->prepare("DELETE FROM work_requisitions WHERE id=?");
    $stmt_del->bind_param("i", $id);
    $stmt_del->execute();
    $stmt_del->close();

    // PREPARE INSERT
    $stmt = $conn->prepare("
        INSERT INTO work_requisitions 
        (id, department_name, requisitioner_name, request_date, need_date, 
         item_no, item_name, item_description, quantity, price,
         Justification_for_purchase, special_instructions)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    for($i=0; $i<count($item_nos); $i++) {

        $stmt->bind_param(
            "isssssssidss",
            $id,
            $department,
            $requisitioner,
            $request_date,
            $need_date,
            $item_nos[$i],
            $item_names[$i],
            $item_descs[$i],
            $quantities[$i],
            $prices[$i],
            $Justification_for_purchase,
            $special_instructions
        );

        $stmt->execute();
    }

    $stmt->close();

    echo "<div class='alert alert-success mt-3'>Requisition Updated Successfully ✔</div>";
}

/* ================================================================
   LOAD EXISTING DATA
================================================================ */
$result = $conn->query("SELECT * FROM work_requisitions WHERE id=$id ORDER BY item_no ASC");

$items = [];
$department_name = $requisitioner_name = $request_date = $need_date = "";
$Justification_for_purchase = $special_instructions = "";

if($result->num_rows > 0){
    while($row = $result->fetch_assoc()){

        $items[] = $row;

        // common fields
        $department_name = $row['department_name'];
        $requisitioner_name = $row['requisitioner_name'];
        $request_date = $row['request_date'];
        $need_date = $row['need_date'];
        $Justification_for_purchase = $row['Justification_for_purchase'];
        $special_instructions = $row['special_instructions'];
    }
}
?>

<script>
function addRow() {
    let tbody = document.querySelector('#items_table tbody');
    let row = tbody.insertRow();

    row.innerHTML = `
        <td><input type="text" name="item_no[]" required></td>
        <td><input type="text" name="item_name[]" required></td>
        <td><input type="text" name="item_description[]" required></td>
        <td><input type="number" name="quantity[]" value="1" min="1" oninput="calculateTotal()" required></td>
        <td><input type="number" name="price[]" value="0" min="0" step="0.01" oninput="calculateTotal()" required></td>
    `;
}

function calculateTotal() {
    let q = document.getElementsByName('quantity[]');
    let p = document.getElementsByName('price[]');
    let total = 0;

    for(let i=0; i<q.length; i++){
        total += (q[i].value * p[i].value);
    }

    document.getElementById('total_amount').innerText = total.toFixed(2);
}
</script>

<div class="content-wrapper">
<div class="main-content">
<h2>Edit Work Requisition</h2>

<form method="POST">

<div class="row mb-3">

    <div class="col-md-3">
        <label>Department Name</label>
        <input type="text" name="department_name" class="form-control" value="<?= $department_name ?>" required>
    </div>

    <div class="col-md-3">
        <label>Requisitioner Name</label>
        <input type="text" name="requisitioner_name" class="form-control" value="<?= $requisitioner_name ?>" required>
    </div>

    <div class="col-md-3">
        <label>Request Date</label>
        <input type="date" name="request_date" class="form-control" value="<?= $request_date ?>" required>
    </div>

    <div class="col-md-3">
        <label>Need Date</label>
        <input type="date" name="need_date" class="form-control" value="<?= $need_date ?>" required>
    </div>

    <div class="col-md-6 mt-3">
        <label>Justification For Purchase</label>
        <input type="text" name="justification" class="form-control" value="<?= $Justification_for_purchase ?>" required>
    </div>

    <div class="col-md-6 mt-3">
        <label>Special Instructions</label>
        <input type="text" name="special" class="form-control" value="<?= $special_instructions ?>" required>
    </div>

</div>

<h4>Items</h4>

<table class="table table-bordered" id="items_table">
    <thead class="table-light">
        <tr>
            <th>Item No</th>
            <th>Item</th>
            <th>Description</th>
            <th>Qty</th>
            <th>Price</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach($items as $item){ ?>
        <tr>
            <td><input type="text" name="item_no[]" value="<?= $item['item_no'] ?>" required></td>
            <td><input type="text" name="item_name[]" value="<?= $item['item_name'] ?>" required></td>
            <td><input type="text" name="item_description[]" value="<?= $item['item_description'] ?>" required></td>
            <td><input type="number" name="quantity[]" value="<?= $item['quantity'] ?>" min="1" required oninput="calculateTotal()"></td>
            <td><input type="number" name="price[]" value="<?= $item['price'] ?>" min="0" step="0.01" required oninput="calculateTotal()"></td>
        </tr>
        <?php } ?>
    </tbody>

    <tfoot>
        <tr>
            <td colspan="4" class="text-end"><strong>Total</strong></td>
            <td id="total_amount">0.00</td>
        </tr>
    </tfoot>

</table>

<button type="button" class="btn btn-secondary" onclick="addRow()">Add Item</button>
<br><br>

<input type="submit" name="submit" value="Update Requisition" class="btn btn-primary">

</form>

</div>
</div>

<script>calculateTotal();</script>

</body>
</html>
