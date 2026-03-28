<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';
 
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['context'])) {
    $_SESSION['finance_context'] = $_GET['context'];
}
 

// =====================
// INSERT INTO DATABASE
// =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $quotation_no   = $_POST['quotation_number'];
    $client_name    = $_POST['client_name'];
    $quotation_date = $_POST['quotation_date'];
    $tax_rate       = $_POST['tax_rate'];
    $total          = $_POST['total'];
    $phone          = $_POST['phone'];
    $address        = $_POST['address'];

    $sql = "INSERT INTO quotations 
            (quotation_number, client_name, quotation_date, tax, total , phone , address)
            VALUES (?, ?, ?, ?, ? , ? , ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssddds", $quotation_no, $client_name, $quotation_date, $tax_rate, $total , $phone , $address);
    $stmt->execute();

    $quotation_id = $stmt->insert_id;

    // Insert items rows
    for ($i = 0; $i < count($_POST['desc']); $i++) {
        $desc  = $_POST['desc'][$i];
        $qty   = $_POST['qty'][$i];
        $rate  = $_POST['rate'][$i];
        $amount = $qty * $rate;

        if (trim($desc) != "") {
            $sql2 = "INSERT INTO quotation_items 
                    (quotation_id, description, qty, rate, subtotal)
                    VALUES (?, ?, ?, ?, ?)";
            $stmt2 = $conn->prepare($sql2);
            $stmt2->bind_param("isidd", $quotation_id, $desc, $qty, $rate, $amount);
            $stmt2->execute();
        }
    }

    header("Location: list_quotation.php?success=1");
    exit;
}

// =====================
// AUTO INCREMENT QUOTATION NUMBER
// =====================
$result = $conn->query("SELECT AUTO_INCREMENT 
    FROM INFORMATION_SCHEMA.TABLES 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quotations'");
$row = $result->fetch_assoc();
$next_id = $row['AUTO_INCREMENT'] ?? 1;
$quotation_number_default = 'QNI-' . str_pad($next_id, 3, '0', STR_PAD_LEFT);

?>

<?php 
// NOW Load Header + Sidebar (safe after PHP logic)
require_once '../../includes/header.php';
require_once '../../includes/sidebar_ar.php';
include '../../includes/context_sidebar.php';


?>

<!-- YOUR ORIGINAL HTML HERE (NO CHANGE) -->
<div class="content-wrapper" style="margin-left:240px; padding:25px;">
    <div class="card shadow p-4">
          <img src="../../assets/images/logo of foundation second option circle-02.png" alt="Logo" class="page-logo" width="110px" height="100px">
        <h2 class="mb-3">Create Quotation</h2>

        <form method="post" action="">
            <!-- your full form remains SAME (no changes) -->
            <div class="row g-3 mb-4">

                <div class="col-md-4">
                    <label class="form-label">Quotation #</label>
                    <input type="text" name="quotation_number" class="form-control" value="<?= $quotation_number_default ?>" readonly>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Client/Visitor</label>
                    <input type="text" name="client_name" class="form-control" placeholder="Name" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Quotation Date</label>
                    <input type="date" name="quotation_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="col-md-4">
                     <label class="form-lable">Quotation Phone </label>
                       <input type="phone" name="phone" class="form-control" placeholder="Phone">
                </div>

                
                <div class="col-md-4">
                     <label class="form-lable">Quotation Address </label>
                       <input type="text" name="address" class="form-control" placeholder="Address">
                </div>

            </div>

            <h5 class="mt-3 mb-2">Line Items</h5>
            <table class="table table-bordered" id="items_table">
                <thead class="table-light">
                    <tr>
                        <th>Description</th>
                        <th width="120">Qty</th>
                        <th width="150">Rate</th>
                        <th width="150">Amount</th>
                        <th width="60">#</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><input type="text" name="desc[]" class="form-control"></td>
                        <td><input type="number" name="qty[]" class="form-control qty" min="1" value="1"></td>
                        <td><input type="number" name="rate[]" class="form-control rate" step="0.01" value="0"></td>
                        <td><input type="text" class="form-control amount" readonly></td>
                        <td><button type="button" class="btn btn-danger btn-sm remove">X</button></td>
                    </tr>
                </tbody>
            </table>

            <button type="button" id="add_row" class="btn btn-secondary mb-3">+ Add Item</button>

            <div class="row justify-content-end">
                <div class="col-md-4">
                    <div class="d-flex justify-content-between mb-2">
                        <strong>Subtotal:</strong>
                        <input type="text" id="subtotal" name="subtotal" class="form-control text-end" readonly>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <strong>Tax (%):</strong>
                        <input type="number" id="tax_rate" name="tax_rate" class="form-control text-end" value="0">
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <strong>Total:</strong>
                        <input type="text" id="total" name="total" class="form-control text-end" readonly>
                    </div>
                    <button class="btn btn-primary w-100">Save Quotation</button>
                </div>
            </div>

        </form>

    </div>
</div>

<script>
function recalc(){
    let subtotal = 0;
    document.querySelectorAll('#items_table tbody tr').forEach(r => {
        const qty = parseFloat(r.querySelector('.qty').value) || 0;
        const rate = parseFloat(r.querySelector('.rate').value) || 0;
        const amt = qty * rate;
        r.querySelector('.amount').value = amt.toFixed(2);
        subtotal += amt;
    });
    document.getElementById('subtotal').value = subtotal.toFixed(2);

    const tax = parseFloat(document.getElementById('tax_rate').value) || 0;
    document.getElementById('total').value = (subtotal + (subtotal * tax/100)).toFixed(2);
}

document.addEventListener('input', recalc);

document.getElementById('add_row').addEventListener('click', () => {
    const tbody = document.querySelector('#items_table tbody');
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><input type="text" name="desc[]" class="form-control"></td>
        <td><input type="number" name="qty[]" class="form-control qty" min="1" value="1"></td>
        <td><input type="number" name="rate[]" class="form-control rate" step="0.01" value="0"></td>
        <td><input type="text" class="form-control amount" readonly></td>
        <td><button type="button" class="btn btn-danger btn-sm remove">X</button></td>`;
    tbody.appendChild(tr);
});

document.addEventListener('click', function(e){
    if(e.target.classList.contains('remove')){
        e.target.closest('tr').remove();
        recalc();
    }
});
</script>

<?php require '../../includes/footer.php'; ?>
