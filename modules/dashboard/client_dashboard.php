<?php
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/auth_check.php');
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/config/config.php');
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/header.php');
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/sidebar.php');

$client_user_id = $_SESSION['user_id']; // logged-in user's id

// Fetch client linked to this user
$client_query = $conn->query("SELECT * FROM clients WHERE user_id = $client_user_id");
$client = ($client_query && $client_query->num_rows > 0) ? $client_query->fetch_assoc() : null;
?>

<!-- MAIN CONTENT WRAPPER -->
<div class="content-wrapper">
    <div class="container-fluid">

        <h2 class="mb-3">Client Dashboard</h2>

        <?php if(!$client): ?>
            <div class="alert alert-danger">
                <strong>Error:</strong> No client profile linked to this user.<br>
                Add this user to the <strong>clients</strong> table with <strong>user_id = <?= $_SESSION['user_id'] ?></strong>
            </div>

            <?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/footer.php'); ?>
            <?php exit; ?>
        <?php endif; ?>

        <!-- ========= CLIENT SUMMARY CARD ========= -->
        <div class="row g-3 mb-4">
            <div class="col-md-12">
                <div class="card shadow-sm p-3">
                    <h4>Welcome, <?= htmlspecialchars($client['client_name']); ?></h4>
                    <p>Company: <strong><?= htmlspecialchars($client['company_name']); ?></strong></p>
                    <p>
                        Outstanding Balance:
                        <?php
                        $balance_row = $conn->query("
                            SELECT SUM(total_amount) AS total_due 
                            FROM customer_invoices 
                            WHERE client_id = {$client['client_id']} AND status != 'Paid'
                        ");
                        $balance = ($balance_row && $balance_row->num_rows > 0)
                            ? $balance_row->fetch_assoc()['total_due']
                            : 0;
                        echo "<strong>" . number_format($balance,2) . "</strong>";
                        ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- ========= RECENT INVOICES ========= -->
        <h4 class="mb-3">Your Recent Invoices</h4>
        <?php
        $invoices = $conn->query("
            SELECT * FROM customer_invoices 
            WHERE client_id = {$client['client_id']} 
            ORDER BY invoice_date DESC LIMIT 10
        ");
        ?>
        <div class="card shadow-sm p-3">
            <div class="table-responsive">
                <table class="table table-bordered table-hover bg-white">
                    <thead class="table-primary">
                        <tr>
                            <th>Invoice #</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Invoice Date</th>
                            <th>Due Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($invoices && $invoices->num_rows>0): ?>
                            <?php while($row = $invoices->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['invoice_number']); ?></td>
                                    <td><?= number_format($row['total_amount'],2); ?></td>
                                    <td><?= htmlspecialchars($row['status']); ?></td>
                                    <td><?= htmlspecialchars($row['invoice_date']); ?></td>
                                    <td><?= htmlspecialchars($row['due_date']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center">No invoices found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/footer.php'); ?>
