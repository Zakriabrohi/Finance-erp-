<?php
include('../../config/config.php');

$fmsg = "";

// Validate supplier ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: list_suppliers.php");
    exit();
}

$supplier_id = intval($_GET['id']);

// Fetch supplier data
$stmt = $conn->prepare("SELECT * FROM suppliers WHERE supplier_id = ?");
$stmt->bind_param("i", $supplier_id);
$stmt->execute();
$result = $stmt->get_result();
$supplier = $result->fetch_assoc();
$stmt->close();

if (!$supplier) {
    header("Location: list_suppliers.php");
    exit();
}

$supplier['address'] = $supplier['address'] ?? '';
$supplier['cnic_no'] = $supplier['cnic_no'] ?? '';

// Handle form submission
if (isset($_POST['update_supplier'])) {
    $supplier_name  = trim($_POST['supplier_name'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $email          = trim($_POST['email'] ?? '');
    $address        = trim($_POST['address'] ?? '');
    $cnic_no        = trim($_POST['cnic_no'] ?? '');

    // Update supplier (only existing columns)
    $stmt = $conn->prepare("UPDATE suppliers SET 
        supplier_name=?, contact_number=?, email=?, address=?, cnic_no=? 
        WHERE supplier_id=?");
    $stmt->bind_param(
        "sssssi",
        $supplier_name,
        $contact_number,
        $email,
        $address,
        $cnic_no,
        $supplier_id
    );

    if ($stmt->execute()) {
        $stmt->close();
        header("Location: list_suppliers.php?success=1");
        exit();
    } else {
        $fmsg = "Failed to update supplier! Error: " . $stmt->error;
        $stmt->close();
    }
}
?>

<?php  
include('../../includes/header.php');
include('../../includes/sidebar_ap.php');
?>

<style>
.content-wrapper { margin-left: 260px; padding: 30px; margin-top: 70px; font-family: 'Segoe UI', sans-serif; }
.card { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); max-width: 700px; margin:auto; }
.form-group { margin-bottom: 15px; }
.form-group label { font-weight:bold; display:block; margin-bottom:5px; }
.form-group input, .form-group textarea { width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px; }
.btn-submit { background:#1976D2; color:white; padding:12px; border:none; border-radius:6px; cursor:pointer; font-size:16px; width:100%; transition:0.2s; }
.btn-submit:hover { background:#125a9c; }
.alert-error { background:#ffcdd2; color:#b71c1c; padding:10px; border-radius:5px; margin-bottom:15px; text-align:center; }
</style>

<div class="content-wrapper">
    <div class="card">
        <h2>Edit Supplier</h2>

        <?php if($fmsg != ""): ?>
            <div class="alert-error"><?= htmlspecialchars($fmsg) ?></div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Supplier ID (cannot edit)</label>
                <input type="text" value="<?= htmlspecialchars($supplier['supplier_id']) ?>" disabled>
            </div>

            <div class="form-group">
                <label>Supplier Name *</label>
                <input type="text" name="supplier_name" value="<?= htmlspecialchars($supplier['supplier_name']) ?>" required>
            </div>

            <div class="form-group">
                <label>Contact Number</label>
                <input type="text" name="contact_number" value="<?= htmlspecialchars($supplier['contact_number']) ?>">
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="text" name="email" value="<?= htmlspecialchars($supplier['email']) ?>">
            </div>

            <div class="form-group">
                <label>CNIC Number</label>
                <input type="text" name="cnic_no" value="<?= htmlspecialchars($supplier['cnic_no']) ?>">
            </div>

            <div class="form-group">
                <label>Address</label>
                <textarea name="address"><?= htmlspecialchars($supplier['address']) ?></textarea>
            </div>

            <button type="submit" name="update_supplier" class="btn-submit">Update Supplier</button>

        </form>
    </div>
</div>

<?php include('../../includes/footer.php'); ?>
