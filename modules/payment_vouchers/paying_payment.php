<?php
session_start();
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/config/config.php');
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/auth_check.php');

// Check role
$user_role = $_SESSION['user_role'] ?? '';
if(!in_array($user_role,['Admin','Accountant'])){
    echo "<div class='content'><h2>Access Denied</h2></div>";
    exit;
}

// Voucher ID
$voucher_id = intval($_GET['id'] ?? 0);
if(!$voucher_id){
    echo "<div class='content'><h2>Invalid Voucher</h2></div>";
    exit;
}

// Fetch voucher
$stmt = $conn->prepare("SELECT * FROM payment_vouchers WHERE voucher_id=?");
$stmt->bind_param("i",$voucher_id);
$stmt->execute();
$voucher = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$voucher){
    echo "<div class='content'><h2>Voucher Not Found</h2></div>";
    exit;
}

// VALUES FROM DB
$total_amount  = floatval($voucher['amount']);
$paid_amount   = floatval($voucher['paid_amount']);
$remaining     = floatval($voucher['remaining_amount']);

// If remaining is NULL (first time pay)
if($remaining <= 0){
    $remaining = $total_amount - $paid_amount;
}
if($remaining < 0) $remaining = 0;

// Handle form submission
$errors = [];
if($_SERVER['REQUEST_METHOD']=='POST'){

    $pay    = floatval($_POST['amount']);
    $date   = $_POST['payment_date'];
    $method = trim($_POST['payment_method']);

    if($pay <= 0){
        $errors[] = "Amount must be greater than 0.";
    }

    if($pay > $remaining){
        $errors[] = "Amount cannot be greater than remaining balance ($remaining).";
    }

    if(empty($date)){
        $errors[] = "Payment date is required.";
    }

    // Valid method check
    $valid_methods = ['Cash','Bank'];
    if(!in_array($method,$valid_methods)){
        $errors[] = "Invalid payment method.";
    }

    if(empty($errors)){

        // NEW CALCULATIONS
        $new_paid      = $paid_amount + $pay;
        $new_remaining = $total_amount - $new_paid;

        if($new_remaining < 0) $new_remaining = 0;

        // STATUS CHECK
        if($new_paid == 0){
            $status = "Pending";
        } 
        elseif($new_remaining <= 0){
            $status = "Paid";
        } 
        else {
            $status = "Partial";
        }

        // UPDATE QUERY
        $update = $conn->prepare("
            UPDATE payment_vouchers 
            SET paid_amount = ?, 
                remaining_amount = ?, 
                payment_method = ?, 
                payment_date = ?,
                status = ?
            WHERE voucher_id = ?
        ");

        $update->bind_param("ddsssi", 
            $new_paid, 
            $new_remaining, 
            $method, 
            $date, 
            $status, 
            $voucher_id
        );

        $update->execute();
        $update->close();

        header("Location: view_voucher.php?id=$voucher_id");
        exit;
    }
}

include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/header.php');
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/sidebar_ap.php');
?>

<div class="content-wrapper" style="margin-left:240px; padding:25px;">
    <div class="card p-4"> 
        <div class="d-flex justify-content-between md-3">
               <h2>Pay Supplier</h2>
               <!-- <a href="/list_vouchers"  class="btn btn-primary"> add </a> -->
        </div>
       
        <h5>Voucher #: <?= htmlspecialchars($voucher['voucher_number']) ?></h5>

        <div class="alert alert-info mt-3">
            <strong>Total:</strong> <?= number_format($total_amount,2) ?> |
            <strong>Paid:</strong> <span id="paid"><?= number_format($paid_amount,2) ?></span> |
            <strong>Remaining:</strong> <span id="remaining"><?= number_format($remaining,2) ?></span>
        </div>

        <?php if($errors): ?>
            <div class="alert alert-danger">
                <?php foreach($errors as $e) echo "<div>$e</div>"; ?>
            </div>
        <?php endif; ?>

        <form method="post" class="row g-3">
            <div class="col-md-4">
                <label>Enter Amount</label>
                <input type="number" step="0.01" name="amount" id="amountBox" class="form-control" required max="<?= $remaining ?>">
            </div>

            <div class="col-md-4">
                <label>Payment Date</label>
                <input type="date" name="payment_date" value="<?= date('Y-m-d') ?>" class="form-control" required>
            </div>

            <div class="col-md-4">
                <label>Payment Method</label>
                <select name="payment_method" class="form-select">
                    <option value="Cash" <?= ($voucher['payment_method']=='Cash')?'selected':'' ?>>Cash</option>
                    <option value="Bank" <?= ($voucher['payment_method']=='Bank')?'selected':'' ?>>Bank</option>
                </select>
            </div>

            <div class="col-md-12 mt-3">
                <button class="btn btn-success">💰 Pay Now</button>
                <a href="list_vouchers.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
let total = <?= $total_amount ?>;
let paid  = <?= $paid_amount ?>;

document.getElementById("amountBox").addEventListener("input", function(){
    let a = parseFloat(this.value) || 0;
    if(a > (total - paid)) a = total - paid;

    document.getElementById("paid").innerText = (paid + a).toFixed(2);
    document.getElementById("remaining").innerText = (total - (paid + a)).toFixed(2);
});
</script>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/footer.php'); ?>
