<?php
ob_start();
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

// Only Admin can approve/delete
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Admin') {
    die("Access denied.");
}

// Initialize alert message
$error_message = "";

/* ================= APPROVE PO ================= */
if (isset($_GET['approve_id'])) {
    $approve_id = (int)$_GET['approve_id'];
    $stmt = $conn->prepare("UPDATE purchase_orders SET status='Approved' WHERE po_id=?");
    $stmt->bind_param("i", $approve_id);
    $stmt->execute();
    $stmt->close();
    header("Location: list_po.php");
    exit();
}

/* ================= REJECT PO ================= */
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    $user_id = $_SESSION['user_id'];
    $user_role = $_SESSION['user_role'];

    // Check if a payment voucher exists
    $stmt_check = $conn->prepare("SELECT COUNT(*) as cnt FROM payment_vouchers WHERE po_id=?");
    $stmt_check->bind_param("i", $delete_id);
    $stmt_check->execute();
    $res_check = $stmt_check->get_result()->fetch_assoc();
    $stmt_check->close();

    if($res_check['cnt'] > 0){
        $error_message = "⚠️ Cannot reject this PO: Payment Voucher already exists!";
    } else {
        // Fetch PO data for budget refund
        $stmt_budget = $conn->prepare("
            SELECT category, total_estimate, MONTH(po_date) AS po_month, YEAR(po_date) AS po_year 
            FROM purchase_orders 
            WHERE po_id=?
        ");
        $stmt_budget->bind_param("i", $delete_id);
        $stmt_budget->execute();
        $po_data = $stmt_budget->get_result()->fetch_assoc();
        $stmt_budget->close();

        if($po_data){
            // Refund committed amount to the correct budget row
            $stmt_refund = $conn->prepare("
                UPDATE budgets 
                SET committed_amount = committed_amount - ? 
                WHERE category=? AND period_month=? AND period_year=?
            ");
            $stmt_refund->bind_param(
                "dsii",
                $po_data['total_estimate'],
                $po_data['category'],
                $po_data['po_month'],
                $po_data['po_year']
            );
            $stmt_refund->execute();
            $stmt_refund->close();

            // Insert into rejection history
            $stmt_hist = $conn->prepare("
                INSERT INTO po_rejection_history (po_id, rejected_by, rejected_by_role, rejected_at) 
                VALUES (?,?,?,NOW())
            ");
            $stmt_hist->bind_param("iis", $delete_id, $user_id, $user_role);
            $stmt_hist->execute();
            $stmt_hist->close();

            // Mark PO as Rejected
            $stmt_update = $conn->prepare("UPDATE purchase_orders SET status='Rejected' WHERE po_id=?");
            $stmt_update->bind_param("i", $delete_id);
            $stmt_update->execute();
            $stmt_update->close();
        }
    }

    header("Location: list_po.php" . ($error_message ? "?error_msg=".urlencode($error_message) : ""));
    exit();
}

/* ================= FETCH POs ================= */
// Approved POs
$approvedQuery = $conn->query("
    SELECT po.*, s.supplier_name 
    FROM purchase_orders po 
    LEFT JOIN suppliers s ON po.supplier_id = s.supplier_id 
    WHERE po.status='Approved'
    ORDER BY po_date DESC
");
$approved_pos = $approvedQuery ? $approvedQuery->fetch_all(MYSQLI_ASSOC) : [];

// Pending POs
$waitingQuery = $conn->query("
    SELECT po.*, s.supplier_name 
    FROM purchase_orders po 
    LEFT JOIN suppliers s ON po.supplier_id = s.supplier_id 
    WHERE po.status='Pending'
    ORDER BY po_date DESC
");
$waiting_pos = $waitingQuery ? $waitingQuery->fetch_all(MYSQLI_ASSOC) : [];

require_once '../../includes/header.php';
require_once '../../includes/sidebar_ap.php';
?>

<div class="content-wrapper" style="margin-left:240px; padding:25px; font-family:Arial, sans-serif;">

    <!-- Alert -->
    <?php if(isset($_GET['error_msg'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert" 
             style="position:fixed; top:20px; right:20px; z-index:1050; width:320px;">
            <?= htmlspecialchars($_GET['error_msg']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>📑 Purchase Orders</h2>
        <div>
            <a href="add_po.php" class="btn btn-primary">➕ Add New PO</a>
            <a href="po_rejection_history.php" class="btn btn-danger">🗑️ Rejected POs</a>
        </div>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-tabs" id="poTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" id="approved-tab" data-bs-toggle="tab" data-bs-target="#approved" type="button">Approved</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="waiting-tab" data-bs-toggle="tab" data-bs-target="#waiting" type="button">Not Approved</button>
        </li>
    </ul>

    <div class="tab-content mt-3">
        <!-- Approved POs -->
        <div class="tab-pane fade show active" id="approved">
            <div class="table-responsive table-card shadow-sm p-3 mb-3">
                <table class="table table-bordered table-hover">
                    <thead class="table-primary text-center">
                        <tr>
                            <th>PO Number</th>
                            <th>Supplier</th>
                            <th>Category</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Remark</th>
                            <th style="width:220px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($approved_pos as $po): ?>
                        <tr>
                            <td><?= htmlspecialchars($po['po_number']) ?></td>
                            <td><?= htmlspecialchars($po['supplier_name']) ?></td>
                            <td><?= htmlspecialchars($po['category']) ?></td>
                            <td><?= $po['po_date'] ?></td>
                            <td class="text-end"><strong><?= number_format($po['total_estimate'],2) ?></strong></td>
                            <td class="text-center"><span class="status <?= $po['status'] ?>"><?= $po['status'] ?></span></td>
                            <td><?= htmlspecialchars($po['remark']) ?></td>
                            <td class="text-center">
                                <a href="view_po.php?id=<?= $po['po_id'] ?>" class="btn btn-sm btn-info">View</a>
                                <a href="edit_po.php?id=<?= $po['po_id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="list_po.php?delete_id=<?= $po['po_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Reject this PO?')">Reject</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pending POs -->
        <div class="tab-pane fade" id="waiting">
            <input type="text" id="searchWaiting" class="form-control search-box mb-2" placeholder="Search Pending POs...">
            <div class="table-responsive table-card shadow-sm p-3">
                <table class="table table-bordered table-hover" id="waitingTable">
                    <thead class="table-primary text-center">
                        <tr>
                            <th>PO Number</th>
                            <th>Supplier</th>
                            <th>Category</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th style="width:180px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($waiting_pos as $po): ?>
                        <tr>
                            <td><?= htmlspecialchars($po['po_number']) ?></td>
                            <td><?= htmlspecialchars($po['supplier_name']) ?></td>
                            <td><?= htmlspecialchars($po['category']) ?></td>
                            <td><?= $po['po_date'] ?></td>
                            <td class="text-end"><strong><?= number_format($po['total_estimate'],2) ?></strong></td>
                            <td class="text-center"><span class="status <?= $po['status'] ?>"><?= $po['status'] ?></span></td>
                            <td class="text-center">
                                <a href="list_po.php?approve_id=<?= $po['po_id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Approve this PO?')">Approve</a>
                                <a href="list_po.php?delete_id=<?= $po['po_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Reject this PO?')">Reject</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<style>
.table-card { background:#fff; border-radius:10px; margin-bottom:20px; }
.status { padding:4px 10px; border-radius:4px; font-weight:500; display:inline-block; }
.status.Pending { background:#fff3cd; color:#856404; }
.status.Approved { background:#d4edda; color:#155724; }
.status.Rejected { background:#f8d7da; color:#721c24; }
.search-box { max-width:320px; }
@media(max-width:991px){ .content-wrapper{margin-left:0!important; padding:15px!important;} }
</style>

<script>
document.getElementById("searchWaiting").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    document.querySelectorAll("#waitingTable tbody tr").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
    });
});
</script>

<?php
require_once '../../includes/footer.php';
ob_end_flush();
?>
