<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';
 

// Get PO ID
$po_id = (int)($_GET['id'] ?? 0);
if ($po_id <= 0) {
    die("<div class='alert alert-danger'>Invalid Purchase Order ID.</div>");
}

// Fetch existing PO
$stmt = $conn->prepare("SELECT * FROM purchase_orders WHERE po_id = ?");
$stmt->bind_param("i", $po_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("<div class='alert alert-warning'>PO not found.</div>");
}

$po = $result->fetch_assoc();
$stmt->close();

// Handle POST submission
$success = $error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $po_number      = trim($_POST['po_number'] ?? '');
    $supplier_id    = (int)($_POST['supplier_id'] ?? 0);
    $po_date        = $_POST['po_date'] ?? '';
    $category       = $_POST['category'] ?? '';
    $total_estimate = (float)($_POST['total_estimate'] ?? 0);
    $status         = $_POST['status'] ?? '';
    $remark = $_POST['remark'] ?? '' ;

    if (empty($po_number) || $supplier_id <= 0 || empty($po_date) || empty($category) || $total_estimate <= 0) {
        $error = "Please fill all required fields.";
    } else {
        $stmt_update = $conn->prepare("
            UPDATE purchase_orders 
            SET po_number = ?, supplier_id = ?, po_date = ?, category = ?, total_estimate = ?, status = ?, remark = ? 
            WHERE po_id = ?
        ");
        $stmt_update->bind_param("sissdssi", $po_number, $supplier_id, $po_date, $category, $total_estimate, $status, $remark, $po_id);

        if ($stmt_update->execute()) {
            $success = "PO updated successfully!";
            header("Location: list_po.php");
            exit;
        } else {
            $error = "Failed to update PO: " . $stmt_update->error;
        }

        $stmt_update->close();
    }
}
require_once '../../includes/header.php';
require_once '../../includes/sidebar_ap.php'; // ✅ fixed
// Fetch suppliers
$supQ = $conn->query("SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name ASC");
$suppliers = $supQ ? $supQ->fetch_all(MYSQLI_ASSOC) : [];

// Fetch categories (from budgets)
$categories_res = $conn->query("SELECT DISTINCT category FROM budgets ORDER BY category ASC");
$categories = $categories_res ? $categories_res->fetch_all(MYSQLI_ASSOC) : [];
?>

<div class="content-wrapper" style="margin-left:240px; padding:25px; font-family:Arial, sans-serif; transition:all 0.3s;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>✏️ Edit Purchase Order</h2>
        <a href="list_po.php" class="btn btn-secondary">⬅ Back to List</a>
    </div>

    <div class="table-card shadow-sm p-3 mb-3">
        <?php if($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

        <form method="POST" class="row g-3">
            <div class="col-md-6">
                <label>PO Number</label>
                <input type="text" name="po_number" class="form-control" required value="<?= htmlspecialchars($po['po_number']) ?>">
            </div>

            <div class="col-md-6">
                <label>Supplier</label>
                <select name="supplier_id" class="form-select" required>
                    <option value="">-- Select Supplier --</option>
                    <?php foreach($suppliers as $s): ?>
                        <option value="<?= $s['supplier_id'] ?>" <?= ($s['supplier_id']==$po['supplier_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['supplier_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            

            <div class="col-md-6">
                <label>PO Date</label>
                <input type="date" name="po_date" class="form-control" required value="<?= $po['po_date'] ?>">
            </div>

            <div class="col-md-6">
                <label>Category</label>
                <select name="category" class="form-select" required>
                    <option value="">-- Select Category --</option>
                    <?php foreach($categories as $c): ?>
                        <option value="<?= htmlspecialchars($c['category']) ?>" <?= ($c['category']==$po['category']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['category']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label>Total Estimate</label>
                <input type="number" step="0.01" name="total_estimate" class="form-control" required value="<?= $po['total_estimate'] ?>">
            </div>

            <div class="col-md-6">
                <label>Status</label>
                <select name="status" class="form-select" required>
                    <?php $status_options = ['Pending','Approved','Rejected']; ?>
                    <?php foreach($status_options as $st): ?>
                        <option value="<?= $st ?>" <?= ($po['status']==$st) ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
             
             <div class="col-md-6">
                 <label> Remark </label>
                 <input type="text" name="remark" class="form-control" required value="<?= $po['remark'] ?>" >
        
            </div>

            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">Update PO</button>
            </div>
            <div class="col-md-3">
                <a href="list_po.php" class="btn btn-secondary w-100">Back to List</a>
            </div>
        </form>
    </div>
</div>

<style>
.table-card { background:#fff; border-radius:10px; margin-bottom:20px; padding:20px; }
@media(max-width:991px) { .content-wrapper {margin-left:0!important; padding:15px!important;} }
</style>

<script>
/* Sidebar toggle integration */
document.addEventListener('DOMContentLoaded', function() {
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    const contentWrapper = document.querySelector('.content-wrapper');

    if(sidebarToggle && contentWrapper) {
        sidebarToggle.addEventListener('click', function() {
            setTimeout(() => {
                if(document.body.classList.contains('sidebar-collapsed')) {
                    contentWrapper.style.marginLeft = '80px';
                } else {
                    contentWrapper.style.marginLeft = '240px';
                }
            }, 10);
        });
    }
});
</script>

<?php require_once '../../includes/footer.php'; ?>
