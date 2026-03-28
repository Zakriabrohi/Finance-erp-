<?php
// list_suppliers.php
include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/auth_check.php');
include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/config/config.php');
include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/header.php');
include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/sidebar_ap.php');

/* Delete Action */
$msg = '';
if (isset($_POST['delete_supplier_id'])) {
    $supplier_id = $_POST['delete_supplier_id'];

    // Check payment_vouchers
    $checkStmt1 = $conn->prepare("SELECT COUNT(*) as cnt FROM payment_vouchers WHERE supplier_id = ?");
    $checkStmt1->bind_param("i", $supplier_id);
    $checkStmt1->execute();
    $result1 = $checkStmt1->get_result();
    $row1 = $result1->fetch_assoc();
    $checkStmt1->close();

    // Check purchase_orders
    $checkStmt2 = $conn->prepare("SELECT COUNT(*) as cnt FROM purchase_orders WHERE supplier_id = ?");
    $checkStmt2->bind_param("i", $supplier_id);
    $checkStmt2->execute();
    $result2 = $checkStmt2->get_result();
    $row2 = $result2->fetch_assoc();
    $checkStmt2->close();

    if ($row1['cnt'] > 0 || $row2['cnt'] > 0) {
        // Supplier has related invoices/vouchers/POs, cannot delete
        $msg = "Cannot delete this supplier because there are related invoices, payment vouchers, or purchase orders.";
    } else {
        // Safe to delete
        $stmt = $conn->prepare("DELETE FROM suppliers WHERE supplier_id = ?");
        $stmt->bind_param("i", $supplier_id);

        if ($stmt->execute()) {
            $msg = "Supplier deleted successfully!";
        } else {
            $msg = "Unable to delete supplier!";
        }
        $stmt->close();
    }
}

/* Search */
$search = trim($_GET['search'] ?? '');
$safe = $conn->real_escape_string($search);

$searchQuery = "";
if ($safe !== '') {
    $s = "%{$safe}%";
    $searchQuery = "(supplier_name LIKE '$s'
                    OR contact_number LIKE '$s'
                    OR email LIKE '$s'
                    OR address LIKE '$s'
                    OR S_id LIKE '$s'
                    OR cnic_no LIKE '$s')";
}

// Without status column
$fullQuery = "SELECT * FROM suppliers";
if ($searchQuery !== '') {
    $fullQuery .= " WHERE $searchQuery";
}
$fullQuery .= " ORDER BY supplier_id DESC";

$result = $conn->query($fullQuery);
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    .content-wrapper { margin-left: 260px; padding: 30px; margin-top: 70px; }
    .card { background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 3px 12px rgba(0,0,0,0.08); }
    .top-bar { display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom:20px; }
    @media(max-width:700px){ .top-bar { flex-direction:column; align-items:stretch; gap:10px; } }
    .table-wrap { overflow-x:auto; }
    .table td,.table th { vertical-align: middle; }
    .table th { white-space: nowrap; }
    .btn-edit { background: #6f42c1; color: #fff; padding: 6px 10px; border-radius:6px; border:0; }
    .btn-edit:hover { opacity:.9; color:#fff; }
    .btn-delete { background: #dc3545; color: #fff; padding:6px 10px; border-radius:6px; border:0; }
    .btn-secondary { background:#6c757d; color:#fff; border-radius:6px; border:0; }
    .btn-secondary:hover { opacity:.9; }
    .dropdown-custom { position: relative; display:inline-block; }
    .dropdown-custom .menu { position:absolute; top:calc(100% + 6px); right:0; z-index:1200; min-width:200px; background:#fff; border:1px solid rgba(0,0,0,0.08); border-radius:8px; padding:6px 0; box-shadow:0 6px 18px rgba(0,0,0,0.06); display:none; }
    .dropdown-custom .menu.show { display:block; }
    .dropdown-custom .menu .item { display:block; padding:8px 14px; color:#333; text-decoration:none; font-size:14px; }
    .dropdown-custom .menu .item:hover { background:#f8f9fa; color:#111; }
</style>

<div class="content-wrapper">

    <?php if ($msg != ''): ?>
    <script>
        alert("<?= addslashes($msg) ?>");
    </script>
    <?php endif; ?>

    <div class="card">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <h4 class="mb-0">Supplier List</h4>
            <small class="text-muted">Total: <?= $result ? $result->num_rows : 0 ?></small>
        </div>

        <div class="top-bar">
            <a href="add_supplier.php" class="btn btn-primary btn-sm">+ Add New Supplier</a>

            <form method="GET" class="d-flex" role="search">
                <input class="form-control form-control-sm me-2"
                    type="search"
                    name="search"
                    placeholder="Search name / SID / email / contact"
                    value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-success btn-sm" type="submit">Search</button>
            </form>
        </div>

        <div class="table-wrap">
            <table class="table table-striped table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>S_ID</th>
                        <th>Supplier Name</th>
                        <th>Contact</th>
                        <th>CNIC No</th>
                        <th>Email</th>
                        <th style="width:260px">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['S_id']) ?></td>
                                <td><?= htmlspecialchars($row['supplier_name']) ?></td>
                                <td><?= htmlspecialchars($row['contact_number']) ?></td>
                                <td><?= htmlspecialchars($row['cnic_no']) ?></td>  
                                <td><?= htmlspecialchars($row['email']) ?></td>
                                <td>
                                    <div class="d-flex flex-wrap gap-2 align-items-center">
                                        <a href="/finance-erp/modules/accounting_core/ledger_details.php?type=supplier&id=<?= (int)$row['supplier_id'] ?>" class="btn btn-sm btn-edit">View</a>
                                        <a href="edit_supplier.php?id=<?= (int)$row['supplier_id'] ?>" class="btn btn-sm btn-secondary">Edit</a>

                                        <form method="POST" onsubmit="return confirm('Delete this supplier?');" style="margin:0;">
                                            <input type="hidden" name="delete_supplier_id" value="<?= (int)$row['supplier_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-delete">Delete</button>
                                        </form>

                                        <?php $uid = (int)$row['supplier_id']; ?>
                                        <div class="dropdown-custom" data-dropdown-id="dd-<?= $uid ?>">
                                            <button type="button" class="btn btn-warning btn-sm dropdown-toggle-custom" aria-expanded="false" data-target="dd-<?= $uid ?>">
                                                Add New
                                            </button>
                                            <div class="menu" id="dd-<?= $uid ?>">
                                                <a class="item" href="/finance-erp/modules/quotation/add_quotation.php?supplier_id=<?= $uid ?>">✏️ Create Quotation</a>
                                                <a class="item" href="/finance-erp/modules/purchase_orders/add_po.php?supplier_id=<?= $uid ?>">🧾 Create PO</a>
                                            </div>
                                        </div>

                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">
                                No suppliers found.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function() {
    function toggleMenu(menuEl, buttonEl) {
        const isOpen = menuEl.classList.contains('show');
        document.querySelectorAll('.dropdown-custom .menu').forEach(m => { if(m!==menuEl)m.classList.remove('show'); });
        if(!isOpen){ menuEl.classList.add('show'); buttonEl.setAttribute('aria-expanded','true'); }
        else { menuEl.classList.remove('show'); buttonEl.setAttribute('aria-expanded','false'); }
    }

    document.addEventListener('click', function(ev){
        const btn = ev.target.closest('.dropdown-toggle-custom');
        if(btn){ ev.preventDefault(); const menu=document.getElementById(btn.getAttribute('data-target')); if(menu) toggleMenu(menu,btn); return; }
        if(!ev.target.closest('.dropdown-custom')){ 
            document.querySelectorAll('.dropdown-custom .menu').forEach(m=>m.classList.remove('show'));
            document.querySelectorAll('.dropdown-toggle-custom').forEach(b=>b.setAttribute('aria-expanded','false'));
        }
    });

    document.addEventListener('keydown', function(ev){
        if(ev.key==='Escape'){
            document.querySelectorAll('.dropdown-custom .menu').forEach(m=>m.classList.remove('show'));
            document.querySelectorAll('.dropdown-toggle-custom').forEach(b=>b.setAttribute('aria-expanded','false'));
        }
    });
})();
</script>

<?php include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/footer.php'); ?>
