<?php
session_start();
require '../../config/config.php';
require '../../includes/auth_check.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['context'])) {
    $_SESSION['finance_context'] = $_GET['context'];
}
 
if (!isset($_GET['id'])) {
    die("Invalid ID");
}
$id = $_GET['id'];

/* =============================
   FETCH EXISTING QUOTATION
============================= */
$q = $conn->prepare("SELECT * FROM quotations WHERE id=?");
$q->bind_param("i", $id);
$q->execute();
$quotation = $q->get_result()->fetch_assoc();

if (!$quotation) {
    die("Quotation not found");
}

/* ============================= 
   FETCH QUOTATION ITEMS
============================= */
$itemsQuery = $conn->prepare("SELECT * FROM quotation_items WHERE quotation_id=?");
$itemsQuery->bind_param("i", $id);
$itemsQuery->execute();
$items = $itemsQuery->get_result();

/* =============================
   UPDATE RECORD (FORM SUBMIT)
============================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $client_name = $_POST['client_name'];
    $quotation_date = $_POST['quotation_date'];
    $address = $_POST['address'];
    $phone = $_POST['phone'];
    $tax_rate = $_POST['tax_rate'];
    $total = $_POST['total'];

    // update master quotation
    $update = $conn->prepare("
        UPDATE quotations 
        SET client_name=?, quotation_date=?, address=?, phone=?, tax=?, total=? 
        WHERE id=?
    ");
    $update->bind_param("ssssidi", $client_name, $quotation_date, $address, $phone, $tax_rate, $total, $id);
    $update->execute();

    // delete old items
    $conn->query("DELETE FROM quotation_items WHERE quotation_id='$id'");

    // insert updated items
    for ($i = 0; $i < count($_POST['desc']); $i++) {
        $desc = $_POST['desc'][$i];
        $qty  = $_POST['qty'][$i];
        $rate = $_POST['rate'][$i];
        $subtotal = $qty * $rate;

        if (trim($desc) !== "") {
            $ins = $conn->prepare("
                INSERT INTO quotation_items (quotation_id, description, qty, rate, subtotal)
                VALUES (?, ?, ?, ?, ?)
            ");
            $ins->bind_param("isidd", $id, $desc, $qty, $rate, $subtotal);
            $ins->execute();
        }
    }

    header("Location: list_quotation.php?updated=1");
    exit;
}

require '../../includes/header.php';
require '../../includes/sidebar_ar.php';
include '../../includes/context_sidebar.php';


?>

<!-- HTML FORM START -->

<div class="content-wrapper" style="margin-left:240px; padding:25px;">

    <div class="card shadow p-4">
        <h2>Edit Quotation</h2>
        <hr>

        <form method="post">

            <div class="row g-3 mb-4">

                <div class="col-md-4">
                    <label class="form-label">Quotation No</label>
                    <input type="text" value="<?= $quotation['quotation_number'] ?>" class="form-control" readonly>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Client Name</label>
                    <input type="text" name="client_name" value="<?= $quotation['client_name'] ?>" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Quotation Date</label>
                    <input type="date" name="quotation_date" value="<?= $quotation['quotation_date'] ?>" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-lable">Quotation Address </label>
                    <input type="text" name="address" value="<?= $quotation['address'] ?>" class="form-control" placeholder="Address">
                </div>

                <div class="col-md-4">
                    <label class="form-lable">Quotation Phone </label>
                    <input type="phone" name="phone" value="<?= $quotation['phone']  ?>" class="form-control" placeholder="Phone">
                </div>

            </div>

            <h5 class="mt-2">Line Items</h5>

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

                    <?php while ($it = $items->fetch_assoc()) { ?>
                        <tr>
                            <td><input type="text" name="desc[]" class="form-control" value="<?= $it['description'] ?>"></td>
                            <td><input type="number" name="qty[]" class="form-control qty" min="1" value="<?= $it['qty'] ?>"></td>
                            <td><input type="number" name="rate[]" class="form-control rate" step="0.01" value="<?= $it['rate'] ?>"></td>
                            <td><input type="text" class="form-control amount" readonly value="<?= $it['subtotal'] ?>"></td>
                            <td><button type="button" class="btn btn-danger btn-sm remove">X</button></td>
                        </tr>
                    <?php } ?>

                </tbody>
            </table>

            <button type="button" id="add_row" class="btn btn-secondary mb-3">+ Add Item</button>

            <div class="row justify-content-end">
                <div class="col-md-4">
                    <div class="d-flex justify-content-between mb-2">
                        <strong>Subtotal:</strong>
                        <input type="text" id="subtotal" class="form-control text-end" readonly>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <strong>Tax (%):</strong>
                        <input type="number" id="tax_rate" name="tax_rate" class="form-control text-end" value="<?= $quotation['tax'] ?>">
                    </div>

                    <div class="d-flex justify-content-between mb-3">
                        <strong>Total:</strong>
                        <input type="text" id="total" name="total" class="form-control text-end" readonly value="<?= $quotation['total'] ?>">
                    </div>

                    <button class="btn btn-primary w-100">Update Quotation</button>
                </div>
            </div>

        </form>

    </div>

</div>

<script>
    function recalc() {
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
        document.getElementById('total').value = (subtotal + (subtotal * tax / 100)).toFixed(2);
    }

    document.addEventListener('input', recalc);
    recalc();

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

    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove')) {
            e.target.closest('tr').remove();
            recalc();
        }
    });
</script>

<?php require '../../includes/footer.php'; ?>