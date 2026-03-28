<?php
session_start();
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/config/config.php');
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/auth_check.php');

// Role check
$user_role = $_SESSION['user_role'] ?? '';
if(!in_array($user_role,['Admin','Accountant'])){
    echo "<div class='content-wrapper'><h2>Access Denied</h2></div>";
    exit;
}

// Get invoice ID
$invoice_id = intval($_GET['id'] ?? 0);
if($invoice_id <= 0){
    echo "<div class='content-wrapper'><h2>Invalid Invoice</h2></div>";
    exit;
}

// Fetch invoice
$stmt = $conn->prepare("SELECT * FROM customer_invoices WHERE invoice_id=?");
$stmt->bind_param("i",$invoice_id);
$stmt->execute();
$invoice = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$invoice){
    echo "<div class='content-wrapper'><h2>Invoice Not Found</h2></div>";
    exit;
}

// Fetch items
$stmt_items = $conn->prepare("SELECT * FROM customer_invoice_items WHERE invoice_id=?");
$stmt_items->bind_param("i",$invoice_id);
$stmt_items->execute();
$items_res = $stmt_items->get_result();
$stmt_items->close();

// Handle form submission
if($_SERVER['REQUEST_METHOD']=='POST'){
    $invoice_date = $_POST['invoice_date'] ?? '';
    $due_date = $_POST['due_date'] ?? '';
    $status = $_POST['status'] ?? '';
    $items = $_POST['items'] ?? [];

    $subtotal = 0;
    foreach($items as $item){
        $qty = floatval($item['quantity'] ?? 0);
        $rate = floatval($item['rate'] ?? 0);
        $amount = $qty * $rate;
        $subtotal += $amount;
    }

    // Update invoice
    $update = $conn->prepare("UPDATE customer_invoices SET invoice_date=?, due_date=?, status=?, subtotal=?, total_amount=? WHERE invoice_id=?");
    $update->bind_param("sssddi",$invoice_date,$due_date,$status,$subtotal,$subtotal,$invoice_id);
    $update->execute();
    $update->close();

    // Update invoice items
    foreach($items as $item_id => $item){
        $desc = $item['description'] ?? '';
        $qty = floatval($item['quantity'] ?? 0);
        $rate = floatval($item['rate'] ?? 0);
        $amount = $qty * $rate;

        if(strpos($item_id,'new')===0){
            $stmt_up = $conn->prepare("INSERT INTO customer_invoice_items (invoice_id,description,quantity,rate,amount) VALUES (?,?,?,?,?)");
            $stmt_up->bind_param("isddd",$invoice_id,$desc,$qty,$rate,$amount);
            $stmt_up->execute();
            $stmt_up->close();
        } else {
            $item_id_int = intval($item_id);
            if($item_id_int<=0) continue;
            $stmt_up = $conn->prepare("UPDATE customer_invoice_items SET description=?, quantity=?, rate=?, amount=? WHERE item_id=?");
            $stmt_up->bind_param("sdddi",$desc,$qty,$rate,$amount,$item_id_int);
            $stmt_up->execute();
            $stmt_up->close();
        }
    }

    header("Location: view_invoice.php?id=$invoice_id&updated=1");
    exit;
}

include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/header.php');
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/sidebar_ar.php');
?>

<div class="content-wrapper">
    <div class="card shadow p-4">
        <h3>Edit Invoice #<?= htmlspecialchars($invoice['invoice_number'] ?? '', ENT_QUOTES) ?></h3>

        <form method="post">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label>Invoice Date</label>
                    <input type="date" name="invoice_date" class="form-control" value="<?= htmlspecialchars($invoice['invoice_date'] ?? '', ENT_QUOTES) ?>" required>
                </div>
                <div class="col-md-3">
                    <label>Due Date</label>
                    <input type="date" name="due_date" class="form-control" value="<?= htmlspecialchars($invoice['due_date'] ?? '', ENT_QUOTES) ?>" required>
                </div>
                <div class="col-md-3">
                    <label>Status</label>
                    <select name="status" class="form-select">
                        <option value="Pending" <?= ($invoice['status']=='Pending')?'selected':'' ?>>Pending</option>
                        <option value="Approved" <?= ($invoice['status']=='Approved')?'selected':'' ?>>Approved</option>
                        <option value="Paid" <?= ($invoice['status']=='Paid')?'selected':'' ?>>Paid</option>
                        <option value="Cancelled" <?= ($invoice['status']=='Cancelled')?'selected':'' ?>>Cancelled</option>
                    </select>
                </div>
            </div>

            <h5>Invoice Items</h5>
            <table class="table table-bordered" id="items_table">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th width="100">Qty</th>
                        <th width="120">Rate</th>
                        <th width="120">Amount</th>
                        <th width="50"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($item = $items_res->fetch_assoc()): ?>
                    <tr>
                        <td><input type="text" name="items[<?= intval($item['item_id']) ?>][description]" class="form-control" value="<?= htmlspecialchars($item['description'] ?? '', ENT_QUOTES) ?>" required></td>
                        <td><input type="number" step="0.01" name="items[<?= intval($item['item_id']) ?>][quantity]" class="form-control item-qty" value="<?= htmlspecialchars($item['quantity'] ?? 0, ENT_QUOTES) ?>" required></td>
                        <td><input type="number" step="0.01" name="items[<?= intval($item['item_id']) ?>][rate]" class="form-control item-rate" value="<?= htmlspecialchars($item['rate'] ?? 0, ENT_QUOTES) ?>" required></td>
                        <td><input type="number" step="0.01" name="items[<?= intval($item['item_id']) ?>][amount]" class="form-control item-amount" value="<?= htmlspecialchars($item['amount'] ?? 0, ENT_QUOTES) ?>" readonly></td>
                        <td><button type="button" class="btn btn-danger btn-sm remove-row">✖</button></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <button type="button" class="btn btn-secondary mb-3" id="add_item">+ Add Item</button>

            <div class="text-end">
                <button type="submit" class="btn btn-primary btn-lg">💾 Update Invoice</button>
            </div>
        </form>
    </div>
</div>

<script>
let itemIndex = 1000;

document.getElementById('add_item').addEventListener('click', function(){
    const row = document.createElement('tr');
    row.innerHTML = `
        <td><input type="text" name="items[new${itemIndex}][description]" class="form-control" required></td>
        <td><input type="number" step="0.01" name="items[new${itemIndex}][quantity]" class="form-control item-qty" value="0" required></td>
        <td><input type="number" step="0.01" name="items[new${itemIndex}][rate]" class="form-control item-rate" value="0" required></td>
        <td><input type="number" step="0.01" name="items[new${itemIndex}][amount]" class="form-control item-amount" value="0" readonly></td>
        <td><button type="button" class="btn btn-danger btn-sm remove-row">✖</button></td>`;
    document.querySelector('#items_table tbody').appendChild(row);
    itemIndex++;
});

// Remove row
document.addEventListener('click', function(e){
    if(e.target.classList.contains('remove-row')){
        e.target.closest('tr').remove();
    }
});

// Auto calculate amount
document.addEventListener('input', function(e){
    if(e.target.classList.contains('item-qty') || e.target.classList.contains('item-rate')){
        const row = e.target.closest('tr');
        const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
        const rate = parseFloat(row.querySelector('.item-rate').value) || 0;
        row.querySelector('.item-amount').value = (qty*rate).toFixed(2);
    }
});
</script>

<style>
.content-wrapper {
    margin-left: 240px;
    padding: 25px;
    min-height: 100vh;
    background: #f4f6f8;
}
.card {
    border-radius: 12px;
    background: #fff;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}
</style>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/footer.php'); ?>
