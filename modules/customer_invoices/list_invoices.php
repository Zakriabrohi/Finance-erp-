<?php
session_start();
include('../../config/config.php');

// Role & ID from session
$user_role = $_SESSION['user_role'] ?? '';
$user_id   = $_SESSION['user_id'] ?? '';

// Restrict access
if(!in_array($user_role, ['Admin','Accountant','Client'])){
    echo "<div class='content'><h2>Access Denied</h2><p>You do not have permission to view invoices.</p></div>";
    exit;
}

// --- Fetch invoices ---
if($user_role == 'Client') {
    // Client sees only their invoices (client + linked institutes)
    $sql = "SELECT ci.*, 
                   COALESCE(c.client_name, i.institute_name) AS entity_name,
                   bd.bad_debt_id,
                   IFNULL(p.total_paid,0) AS total_paid
            FROM customer_invoices ci
            LEFT JOIN clients c ON ci.client_id = c.client_id AND c.user_id = ?
            LEFT JOIN institutes i ON ci.institute_id = i.institute_id AND i.user_id = ?
            LEFT JOIN bad_debts bd ON bd.invoice_id=ci.invoice_id AND bd.status='Marked'
            LEFT JOIN (
                SELECT invoice_id, SUM(amount) AS total_paid
                FROM customer_payments
                GROUP BY invoice_id
            ) p ON p.invoice_id = ci.invoice_id
            WHERE (c.client_id IS NOT NULL OR i.institute_id IS NOT NULL)
            ORDER BY ci.invoice_date DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    // Admin / Accountant sees all invoices
    $sql = "SELECT ci.*, 
                   COALESCE(c.client_name, i.institute_name) AS entity_name,
                   bd.bad_debt_id,
                   IFNULL(p.total_paid,0) AS total_paid
            FROM customer_invoices ci
            LEFT JOIN clients c ON ci.client_id=c.client_id
            LEFT JOIN institutes i ON ci.institute_id=i.institute_id
            LEFT JOIN bad_debts bd ON bd.invoice_id=ci.invoice_id AND bd.status='Marked'
            LEFT JOIN (
                SELECT invoice_id, SUM(amount) AS total_paid
                FROM customer_payments
                GROUP BY invoice_id
            ) p ON p.invoice_id = ci.invoice_id
            ORDER BY ci.invoice_date DESC";
    $result = $conn->query($sql);
}
?>

<?php include('../../includes/header.php'); ?>
<?php include('../../includes/sidebar_ar.php'); ?>

<div class="content-wrapper" style="margin-left:240px; padding:25px; font-family:Arial, sans-serif;">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <img src="../../assets/images/SDClogo.png" alt="Logo" class="page-logo" width="110px" height="100px" style="margin:20px ;">
        <h2>Customer Invoices</h2>
        <div>
            <?php if(in_array($user_role, ['Admin','Accountant'])): ?>
                <a href="add_invoice.php" class="btn btn-success me-2">+ Add Invoice</a>
            <?php endif; ?>
            <?php if($user_role === 'Admin'): ?>
                <a href="approve_invoice.php" class="btn btn-primary">Approve Invoice</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-primary">
                    <tr>
                        <th>Invoice #</th>
                        <th>Customer / Institute</th>
                        <th>Invoice Date</th>
                        <th>Due Date</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($result && $result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['invoice_number']); ?></td>
                                <td><?= htmlspecialchars($row['entity_name']); ?></td>
                                <td><?= htmlspecialchars($row['invoice_date']); ?></td>
                                <td><?= htmlspecialchars($row['due_date']); ?></td>
                                <td><?= number_format($row['total_amount'],2); ?></td>
                                <td>
                                    <?php
                                        // 🔹 Determine final status correctly
                                        $remaining_amount = (float)$row['total_amount'] - (float)($row['total_paid'] ?? 0);

if (!empty($row['bad_debt_id']) && $remaining_amount > 0) {
    $status = 'BadDebt';

} elseif ($remaining_amount <= 0 && $row['total_amount'] > 0) {
    $status = 'Paid';

} elseif (($row['total_paid'] ?? 0) > 0 && $remaining_amount > 0) {
    $status = 'Partial';

} else {
    // No payment yet → show DB status (Pending / Approved)
    $status = $row['status'];
}


                                        $status_class = [
                                            'Pending'   => 'badge bg-warning text-dark',
                                            'Approved'  => 'badge bg-info',
                                            'Partial'   => 'badge bg-secondary',
                                            'Paid'      => 'badge bg-success',
                                            'Cancelled' => 'badge bg-danger',
                                            'BadDebt'   => 'badge bg-danger'
                                        ][$status] ?? 'badge bg-secondary';
                                    ?>
                                    <span class="<?= $status_class ?>"><?= htmlspecialchars($status) ?></span>
                                </td>
                                <td>
                                    <a href="view_invoice.php?id=<?= $row['invoice_id']; ?>" class="btn btn-sm btn-primary mb-1">View</a>
                                    <?php if(in_array($user_role, ['Admin','Accountant']) && $status != 'Paid'): ?>
                                        <a href="edit_invoice.php?id=<?= $row['invoice_id']; ?>" class="btn btn-sm btn-info mb-1">Edit</a>
                                        <a href="receive_payment.php?id=<?= $row['invoice_id']; ?>" class="btn btn-sm btn-purple mb-1" style="background-color:#6f42c1;">Receive Payment</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center text-muted">No invoices found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<style>
.btn-purple:hover {
    background-color: #5936a2 !important;
}
</style>

<?php include('../../includes/footer.php'); ?>