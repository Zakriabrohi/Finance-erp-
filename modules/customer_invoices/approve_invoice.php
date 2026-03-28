<?php
session_start();
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/config/config.php');
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/auth_check.php');

$user_role = $_SESSION['user_role'] ?? '';
if (!in_array($user_role, ['Admin', 'Accountant'])) {
    echo "<div class='content'><h2>Access Denied</h2></div>";
    exit;
}

// --- Approve Invoice ---
if (isset($_GET['action'], $_GET['invoice_id'])) {
    $invoice_id = intval($_GET['invoice_id']);
    $action = $_GET['action'];

    if ($action === 'Approve') {
        $status = 'Approved';
        $stmt = $conn->prepare("UPDATE customer_invoices SET status=? WHERE invoice_id=?");
        $stmt->bind_param("si", $status, $invoice_id);
        $stmt->execute();
        $stmt->close();
        header("Location: approve_invoice.php?msg=Invoice Approved");
        exit;
    }
}

// --- Fetch Pending Invoices ---
// Updated query to include both clients and institutes
$query = "
SELECT ci.invoice_id, ci.invoice_number, 
       COALESCE(c.client_name, i.institute_name) AS entity_name, 
       ci.invoice_date, ci.due_date, ci.total_amount
FROM customer_invoices ci
LEFT JOIN clients c ON ci.client_id = c.client_id
LEFT JOIN institutes i ON ci.institute_id = i.institute_id
WHERE ci.status='Pending'
ORDER BY ci.invoice_id DESC
";
$result = $conn->query($query);
if (!$result) die("<div class='content'><h2>Query Error: " . $conn->error . "</h2></div>");
?>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/header.php'); ?>
<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/sidebar_ar.php'); ?>

<div class="content-wrapper" style="margin-left:250px; margin-top:70px; padding:20px; min-height:calc(100vh - 70px);">
    <div class="container-fluid">
        
         <img src="../../assets/images/logo.png" alt="Logo" class="page-logo" width="110px" height="100px" style="margin:20px ;">
         <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="text-primary mb-0">✅ Invoice Approval Dashboard</h2>

    <a href="list_invoices.php" class="btn btn-secondary">
        ⬅️ Back to Invoices
    </a>
</div>
        <div class="d-flex justify-content-end mb-3">
        <?php if(!empty($_GET['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_GET['msg']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if($result->num_rows > 0): ?>
            <div class="table-responsive shadow-sm rounded">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light text-center">
                        <tr>
                            <th>#</th>
                            <th>Invoice Number</th>
                            <th>Client / Institute</th>
                            <th>Invoice Date</th>
                            <th>Due Date</th>
                            <th>Total Amount</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr class="text-center">
                            <td><?= $row['invoice_id'] ?></td>
                            <td><?= htmlspecialchars($row['invoice_number']) ?></td>
                            <td class="text-start"><?= htmlspecialchars($row['entity_name']) ?></td>
                            <td><?= htmlspecialchars($row['invoice_date']) ?></td>
                            <td><?= htmlspecialchars($row['due_date']) ?></td>
                            <td><?= number_format($row['total_amount'],2) ?></td>
                            <td>
                                <div class="d-flex flex-wrap justify-content-center gap-1">
                                    <!-- Approve Button -->
                                    <form method="get" class="m-0 p-0">
                                        <input type="hidden" name="invoice_id" value="<?= $row['invoice_id'] ?>">
                                        <input type="hidden" name="action" value="Approve">
                                        <button type="submit" class="btn btn-success btn-sm fw-bold">✅ Approve</button>
                                    </form>

                                    <!-- View Button -->
                                    <form method="get" action="view_invoice.php" class="m-0 p-0">
                                        <input type="hidden" name="id" value="<?= $row['invoice_id'] ?>">
                                        <button type="submit" class="btn btn-primary btn-sm fw-bold">👁️ View</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center">No pending invoices.</div>
        <?php endif; ?>
    </div>
</div>

<style>
@media (max-width: 992px) { .content-wrapper { margin-left: 0 !important; padding: 15px; } }
.table-responsive { overflow-x: auto; }
.btn-success:hover { background-color: #28a745cc; transform: translateY(-1px); }
.btn-primary:hover { background-color: #0d6efdcc; transform: translateY(-1px); }
</style>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/footer.php'); ?>
