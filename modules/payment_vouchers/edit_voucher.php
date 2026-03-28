<?php
ob_start();
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

$voucher_id = (int)($_GET['id'] ?? 0);
if ($voucher_id <= 0) die("Invalid ID");

// Fetch voucher
$stmt = $conn->prepare("SELECT * FROM payment_vouchers WHERE voucher_id = ?");
$stmt->bind_param("i", $voucher_id);
$stmt->execute();
$voucher = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$voucher) die("Voucher not found.");

// Fetch suppliers
$supplierQuery = $conn->query("SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name ASC");
$suppliers = $supplierQuery ? $supplierQuery->fetch_all(MYSQLI_ASSOC) : [];

// Fetch POs
$poQuery = $conn->query("SELECT po_id, po_number FROM purchase_orders ORDER BY po_id DESC");
$pos = $poQuery ? $poQuery->fetch_all(MYSQLI_ASSOC) : [];

$error = $success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $voucher_number = trim($_POST['voucher_number'] ?? '');
    $supplier_id    = (int)($_POST['supplier_id'] ?? 0);
    $po_id          = (int)($_POST['po_id'] ?? 0);
    $payment_date   = $_POST['payment_date'] ?? '';
    $payment_method = trim($_POST['payment_method'] ?? 'Cash');
    $reference_no   = trim($_POST['reference_no'] ?? '');
    $amount         = (float)($_POST['amount'] ?? 0);
    $status         = trim($_POST['status'] ?? 'Pending');

    if ($voucher_number === '' || $supplier_id <= 0 || $payment_date === '' || $amount <= 0) {
        $error = "Required fields missing or invalid.";
    } else {
        $stmt = $conn->prepare("
            UPDATE payment_vouchers 
            SET voucher_number=?, supplier_id=?, po_id=?, payment_date=?, payment_method=?, reference_no=?, amount=?, status=? 
            WHERE voucher_id=?
        ");
        $stmt->bind_param("siisssdsi", $voucher_number, $supplier_id, $po_id, $payment_date, $payment_method, $reference_no, $amount, $status, $voucher_id);

        if ($stmt->execute()) {
            $success = "Voucher updated successfully!";
        } else {
            $error = "Error updating: " . $stmt->error;
        }
        $stmt->close();
    }
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar_ap.php';
?>

<style>
.content-wrapper {
    margin-left: 240px;
    padding: 25px;
    min-height: 100vh;
    transition: all 0.3s ease;
}
.sidebar-collapsed .content-wrapper {
    margin-left: 0;
    padding: 15px;
}
.card {
    max-width: 1000px;
    margin: auto;
    background: #fff;
    padding: 24px;
    border-radius: 8px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.06);
}
.header-img {
    width:100%;
    max-height:140px;
    object-fit:cover;
    border-radius:6px;
    margin-bottom:15px;
}
.section-title {
    font-weight:600;
    margin-bottom:18px;
    font-size:1.2rem;
    color:#2b3a4a;
}
.form-control, .form-select { padding:10px; border-radius:6px; border:1px solid #ced4da; }
.btn-primary, .btn-secondary { padding:10px 22px; border-radius:6px; }
@media (max-width: 767px) {
    .card { padding: 15px; }
    .btn-primary, .btn-secondary { width: 100%; margin-bottom: 10px; }
}
</style>

<div class="content-wrapper">
    <div class="card">
        <img src="/mnt/data/editvoucher.jpg" class="header-img">
        <div class="section-title">Edit Payment Voucher</div>

        <?php if($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

        <form method="post" class="row g-3">

            <div class="col-md-6 col-12">
                <label>Voucher Number *</label>
                <input type="text" name="voucher_number" class="form-control" required value="<?= htmlspecialchars($_POST['voucher_number'] ?? $voucher['voucher_number']) ?>">
            </div>

            <div class="col-md-6 col-12">
                <label>Supplier *</label>
                <select name="supplier_id" class="form-select" required>
                    <option value="">-- Select Supplier --</option>
                    <?php foreach($suppliers as $sup): ?>
                        <option value="<?= $sup['supplier_id'] ?>" <?= (($voucher['supplier_id'] ?? '') == $sup['supplier_id'] || (isset($_POST['supplier_id']) && $_POST['supplier_id']==$sup['supplier_id']))?'selected':'' ?>>
                            <?= htmlspecialchars($sup['supplier_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6 col-12">
                <label>Linked PO (Optional)</label>
                <select name="po_id" class="form-select">
                    <option value="">-- None --</option>
                    <?php foreach($pos as $po): ?>
                        <option value="<?= $po['po_id'] ?>" <?= (($voucher['po_id'] ?? '') == $po['po_id'] || (isset($_POST['po_id']) && $_POST['po_id']==$po['po_id']))?'selected':'' ?>>
                            <?= htmlspecialchars($po['po_number']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6 col-12">
                <label>Payment Date *</label>
                <input type="date" name="payment_date" class="form-control" required value="<?= htmlspecialchars($_POST['payment_date'] ?? $voucher['payment_date']) ?>">
            </div>

            <div class="col-md-6 col-12">
                <label>Payment Method *</label>
                <select name="payment_method" class="form-select">
                    <option value="Cash" <?= (($voucher['payment_method'] ?? '')=='Cash' || (isset($_POST['payment_method']) && $_POST['payment_method']=='Cash'))?'selected':'' ?>>Cash</option>
                    <option value="Bank" <?= (($voucher['payment_method'] ?? '')=='Bank' || (isset($_POST['payment_method']) && $_POST['payment_method']=='Bank'))?'selected':'' ?>>Bank</option>
                </select>
            </div>

            <div class="col-md-6 col-12">
                <label>Reference No</label>
                <input type="text" name="reference_no" class="form-control" value="<?= htmlspecialchars($_POST['reference_no'] ?? $voucher['reference_no']) ?>">
            </div>

            <div class="col-md-6 col-12">
                <label>Amount *</label>
                <input type="number" step="0.01" name="amount" class="form-control" required value="<?= htmlspecialchars($_POST['amount'] ?? $voucher['amount']) ?>">
            </div>

            <div class="col-md-6 col-12">
                <label>Status *</label>
                <select name="status" class="form-select">
                    <option value="Pending" <?= (($voucher['status'] ?? '')=='Pending' || (isset($_POST['status']) && $_POST['status']=='Pending'))?'selected':'' ?>>Pending</option>
                    <option value="Paid" <?= (($voucher['status'] ?? '')=='Paid' || (isset($_POST['status']) && $_POST['status']=='Paid'))?'selected':'' ?>>Paid</option>
                </select>
            </div>

            <div class="col-12 text-end">
                <button class="btn btn-primary">Update Voucher</button>
                <a href="list_vouchers.php" class="btn btn-secondary">Cancel</a>
            </div>

        </form>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
ob_end_flush();
?>
