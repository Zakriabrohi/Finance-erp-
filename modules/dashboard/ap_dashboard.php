<?php
include('../../includes/auth_check.php');
include('../../config/config.php');
include('../../includes/header.php');
include('../../includes/sidebar_ap.php');
$_SESSION['finance_context'] = 'AP';
// ===== SUMMARY DATA WITH ERROR HANDLING =====

// Function to safely execute queries
function safeQuery($conn, $sql)
{
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return ['total' => 0, 'total_due' => 0, 'total_amount' => 0, 'total_paid_amount' => 0];
}


// Total Suppliers
$suppliers_result = safeQuery($conn, "SELECT COUNT(*) AS total FROM suppliers");
$total_suppliers = $suppliers_result['total'] ?? 0;



// Total Payment Vouchers
$vouchers_result = safeQuery($conn, "SELECT COUNT(*) AS total FROM payment_vouchers");
$total_vouchers = $vouchers_result['total'] ?? 0;


// Total Purchase Orders
$orders_result = safeQuery(
    $conn,
    "SELECT COUNT(*) AS total 
     FROM purchase_orders 
     WHERE status = 'Approved'"
);
$total_purchase_orders = $orders_result['total'] ?? 0;

// Total Amount from payment vouchers
$total_PV_amount = safeQuery($conn, "SELECT SUM(paid_amount) AS total_amount FROM payment_vouchers   ");
$PV_amount = $total_PV_amount['total_amount'] ?? 0;

// Paid Amount from payment vouchers
$total_PO_amount = safeQuery($conn, "SELECT SUM(total_estimate) AS total_PO_amount FROM purchase_orders   WHERE status = 'Approved'");
$PO_amount = $total_PO_amount['total_PO_amount'] ?? 0;

// $remaining_amount = $total_amount - $total_paid;

// total requisition
$result_requisition = safeQuery($conn, "SELECT Count(*) AS total FROM  work_requisitions ");
$total_requisitions = $result_requisition['total'] ?? 0;

// Total_amount_requisition ...
$total_requisistion_amount = safeQuery($conn, "SELECT SUM(quantity*price) as total_amount FROM work_requisitions");
$total_req_amount = $total_requisistion_amount['total_amount'] ?? 0;

// total budgets ...
$total_budgets = safeQuery($conn, "SELECT Count(*) AS total FROM budgets");
$total_budgets = $total_budgets['total'];

// total amount of budgets
$total_amount_budget = safeQuery($conn, "SELECT SUM(allocated_amount) AS total_amount From budgets ");
$allocated_amount = $total_amount_budget['total_amount'];

// total allocant amount of budgets 
$Pain_amount_budget = safeQuery($conn, "SELECT SUM(committed_amount) AS total_amount From budgets ");
$committed_amount = $Pain_amount_budget['total_amount'];

?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    .card {
        border-radius: 16px !important;
        padding: 18px !important;
    }

    .card-body {
        padding: 22px !important;
    }

    .summary-icon-box {
        padding: 16px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .dashboard-btn {
        width: 100%;
        margin-bottom: 12px;
        padding: 12px 15px;
        font-size: 15px;
        font-weight: 600;
    }

    .hover-lift {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .hover-lift:hover {
        transform: translateY(-5px);
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.13) !important;
    }

    .bg-purple {
        background-color: #6f42c1;
    }

    .text-purple {
        color: #6f42c1 !important;
    }
</style>

<!-- Page Header -->
<div class="content-wrapper">
    <div class="container-fluid">
        <h2 class="mb-4">A/P Dashboard</h2>

        <!-- Row 1: Action Buttons and Top Stats -->
        <div class="row mb-4">
            <!-- Left Column: Action Buttons -->
            <div class="col-md-6">
                <div class="d-flex flex-wrap gap-2">

                    <a href="/finance-erp/modules/profiles/add_supplier.php" class="text-decoration-none">
                        <button class="btn btn-primary dashboard-btn">
                            <i class="fas fa-user-plus me-2"></i> Add Supplier
                        </button>
                    </a>

                    <a href="/finance-erp/modules/budgeting/create_budget.php" class="text-decoration-none">
                        <button class="btn btn-danger dashboard-btn">
                            <i class="fas fa-file-invoice me-2"></i> Add Budget
                        </button>
                    </a>
                    <a href="/finance-erp/modules/ramadan_donations/beneficiaries/add_beneficiary.php" class="flex-fill">
                        <button class="btn btn-success dashboard-btn">
                            <i class="fas fa-user-plus me-2"></i> Add Beneficiary
                        </button>
                    </a>
                    <a href="/finance-erp/modules/ramadan_donations/distributions/add_distribution.php" class="flex-fill">
                        <button class="btn btn-secondary dashboard-btn">
                            <i class="fas fa-user-plus me-2"></i> Add Distribution
                        </button>
                    </a>

                    <a href="/finance-erp/modules/requisition/work_requisition.php" class="text-decoration-none">
                        <button class="btn btn-success dashboard-btn">
                            <i class="fas fa-file-invoice me-2"></i> Add Requisition
                        </button>
                    </a>


                    <a href="/finance-erp/modules/payment_vouchers/add_voucher.php" class="text-decoration-none">
                        <button class="btn btn-info dashboard-btn">
                            <i class="fas fa-plus-circle me-2"></i> Add Payment Voucher
                        </button>
                    </a>

                    <a href="/finance-erp/modules/purchase_orders/add_po.php" class="text-decoration-none">
                        <button class="btn btn-warning dashboard-btn">
                            <i class="fas fa-file-invoice me-2"></i> Add Purchase Order
                        </button>
                    </a>


                    <a href="/finance-erp/modules/quotation/add_quotation.php">
                        <button class="btn btn-warning dashboard-btn">
                            <i class="fas fa-edit me-2"></i> Add Quotation
                        </button>
                    </a>
                </div>
            </div>

            <!-- Right Column: Total Budgets & Total Suppliers Side by Side -->
            <div class="col-md-6">
                <div class="row g-2">
                    <!-- Total Suppliers -->
                    <div class="col-6">
                        <a href="/finance-erp/modules/profiles/list_suppliers.php" class="text-decoration-none">
                            <div class="card shadow-sm hover-lift h-100">
                                <div class="card-header bg-white border-0 text-center py-3">
                                    <h6 class="text-muted mb-2">Total Suppliers</h6>
                                </div>
                                <div class="card-body d-flex align-items-center" style="margin-left: 30px; margin-top: -50px ">
                                    <div class="summary-icon-box bg-info bg-opacity-10 me-3">
                                        <i class="fas fa-industry fa-2x text-primary"></i>
                                    </div>

                                    <div>
                                        <h3 class="mb-0"><?= $total_suppliers ?></h3>
                                    </div>

                                </div>
                            </div>
                        </a>
                    </div>

                    <!-- Total Budgets -->
                    <div class="col-6">
                        <a href="/finance-erp/modules/budgeting/list_budgets.php" class="text-decoration-none">
                            <div class="card shadow-sm hover-lift h-100">
                                <!-- <div class="card-body text-center py-3">
                                        <div class="summary-icon-box bg-info bg-opacity-10 mx-auto mb-2" style="width: 60px; height: 60px;">
                                            <i class="fas fa-wallet fa-2x text-info"></i>
                                        </div>
                                        <h6 class="text-muted mb-2">Total Budgets</h6>
                                        <h3 class="mb-0"><?= $total_budgets ?></h3> -->
                                <div class="card-header bg-white border-0 text-center py-3">
                                    <h6 class="text-muted mb-2">Total Budgets</h6>
                                </div>
                                <div class="card-body d-flex align-items-center" style="margin-left: 30px;">
                                    <div class="summary-icon-box bg-info bg-opacity-10 me-3">
                                        <i class="fas fa-wallet fa-2x text-info"></i>
                                    </div>

                                    <div>
                                        <h3 class="mb-0"><?= $total_suppliers ?></h3>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <div class="d-flex justify-content-between small">
                                        <span class="text-muted">Allocated</span>
                                        <strong>Rs <?= number_format($allocated_amount, 2) ?></strong>
                                    </div>
                                    <div class="d-flex justify-content-between small">
                                        <span class="text-muted">Committed</span>
                                        <strong>Rs <?= number_format($committed_amount, 2) ?></strong>
                                    </div>
                                </div>

                            </div>
                      </div>
                    </a>
                </div>
            </div>
        </div>
    </div>


    <!-- Row 2: Main Stats Cards -->
    <div class="row g-4 mb-4">

        <!-- Total Payment Vouchers -->
        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <a href="/finance-erp/modules/payment_vouchers/list_vouchers.php" class="text-decoration-none">
                <div class="card shadow-sm hover-lift h-100">
                    <!-- Card Title -->
                    <div class="card-header bg-white border-0 text-center py-3">
                        <h6 class="mb-0 text-muted">Total Payment Vouchers</h6>
                    </div>

                    <!-- Card Body -->
                    <div class="card-body d-flex align-items-center">
                        <!-- Icon -->
                        <div class="summary-icon-box bg-info bg-opacity-10 me-3">
                            <i class="fas fa-file-invoice-dollar fa-2x text-info"></i>
                        </div>

                        <!-- Counting Number -->
                        <div>
                            <h2 class="mb-0 fw-bold"><?= $total_vouchers ?></h2>
                            <small class="text-muted">Active Vouchers</small>
                        </div>
                    </div>

                    <!-- Card Footer -->
                    <div class="card-footer bg-light border-0 py-3">
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted">Outstanding</span>
                            <strong>Rs <?= number_format($PV_amount, 2) ?></strong>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Total Purchase Orders -->
        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <a href="/finance-erp/modules/purchase_orders/list_po.php" class="text-decoration-none">
                <div class="card shadow-sm hover-lift h-100">
                    <!-- Card Title -->
                    <div class="card-header bg-white border-0 text-center py-3">
                        <h6 class="mb-0 text-muted">Total Purchase Orders</h6>
                    </div>

                    <!-- Card Body -->
                    <div class="card-body d-flex align-items-center">
                        <!-- Icon -->
                        <div class="summary-icon-box bg-warning bg-opacity-10 me-3">
                            <i class="fas fa-file-invoice fa-2x text-warning"></i>
                        </div>

                        <!-- Counting Number -->
                        <div>
                            <h2 class="mb-0 fw-bold"><?= $total_purchase_orders ?></h2>
                            <small class="text-muted">Active POs</small>
                        </div>
                    </div>

                    <!-- Card Footer -->
                    <div class="card-footer bg-light border-0 py-3">
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted">Outstanding</span>
                            <strong>Rs <?= number_format($PO_amount, 2) ?></strong>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Total Requisitions -->
        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <a href="../../modules/requisition/list_requisition.php" class="text-decoration-none">
                <div class="card shadow-sm hover-lift h-100">
                    <!-- Card Title -->
                    <div class="card-header bg-white border-0 text-center py-3">
                        <h6 class="mb-0 text-muted">Total Requisitions</h6>
                    </div>

                    <!-- Card Body -->
                    <div class="card-body d-flex align-items-center">
                        <!-- Icon -->
                        <div class="summary-icon-box bg-danger bg-opacity-10 me-3">
                            <i class="fas fa-chart-pie fa-2x text-danger"></i>
                        </div>

                        <!-- Counting Number -->
                        <div>
                            <h2 class="mb-0 fw-bold"><?= $total_requisitions ?></h2>
                            <small class="text-muted"> Requisitions</small>
                        </div>
                    </div>

                    <!-- Card Footer -->
                    <div class="card-footer bg-light border-0 py-3">
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted">Outstanding</span>
                            <strong>Rs <?= number_format($total_req_amount, 2) ?></strong>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <!-- A/P Aging Report -->
        <!-- A/P Aging Report - Simple Version -->
        <?php
        // Check for overdue payment vouchers
        $today = date('Y-m-d');
        $overdue_query = "SELECT COUNT(*) as overdue_count 
                  FROM payment_vouchers 
                  WHERE due_date < '$today' 
                  AND status != 'Paid'";
        $overdue_result = $conn->query($overdue_query);
        $overdue_row = $overdue_result->fetch_assoc();
        $overdue_count = $overdue_row['overdue_count'] ?? 0;
        $has_overdue = $overdue_count > 0;
        ?>

        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <a href="../../modules/payment_vouchers/ap_aging_report.php" class="text-decoration-none">
                <div class="card shadow-sm hover-lift h-100 <?= $has_overdue ? 'slow-pulse-bg' : '' ?>"
                    style="border-radius: 16px !important; <?= $has_overdue ? 'border: 1px solid rgba(220, 53, 69, 0.2) !important;' : '' ?>">

                    <!-- Card Title -->
                    <div class="card-header bg-white border-0 text-center py-3">
                        <h6 class="mb-0 <?= $has_overdue ? 'text-danger' : 'text-muted' ?>">
                            <?php if ($has_overdue): ?>
                                <i class="fas fa-exclamation-circle me-2"></i>
                            <?php endif; ?>
                            A/P Aging Report
                            <?php if ($has_overdue): ?>
                                <span class="badge bg-danger ms-2"><?= $overdue_count ?></span>
                            <?php endif; ?>
                        </h6>
                    </div>

                    <!-- Card Body -->
                    <div class="card-body d-flex align-items-center">
                        <!-- Icon -->
                        <div class="summary-icon-box me-3 <?= $has_overdue ? 'slow-pulse-icon' : 'bg-purple bg-opacity-10' ?>">
                            <i class="fas fa-chart-bar fa-2x <?= $has_overdue ? 'text-danger' : 'text-purple' ?>"></i>
                        </div>

                        <!-- Counting Number -->
                        <div>
                            <h2 class="mb-0 fw-bold <?= $has_overdue ? 'text-danger' : '' ?>">View</h2>
                            <small class="<?= $has_overdue ? 'text-danger' : 'text-muted' ?>">
                                <?= $has_overdue ? 'Overdue Detected' : 'Detailed Report' ?>
                            </small>
                        </div>
                    </div>

                    <!-- Card Footer -->
                    <div class="card-footer <?= $has_overdue ? 'bg-danger bg-opacity-10' : 'bg-light' ?> border-0 py-3">
                        <div class="d-flex justify-content-between small">
                            <span class="<?= $has_overdue ? 'text-danger' : 'text-muted' ?>">Status</span>
                            <strong class="<?= $has_overdue ? 'text-danger' : 'text-info' ?>">
                                <?= $has_overdue ? '⚠️ Alert' : '✓ Normal' ?>
                            </strong>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <style>
            /* Slow gentle pulse for the entire card background */
            .slow-pulse-bg {
                animation: gentleRedPulse 5s infinite ease-in-out;
            }

            @keyframes gentleRedPulse {
                0% {
                    background-color: rgba(255, 255, 255, 1);
                    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
                }

                50% {
                    background-color: rgba(255, 245, 245, 1);
                    box-shadow: 0 4px 20px rgba(220, 53, 69, 0.15);
                }

                100% {
                    background-color: rgba(255, 255, 255, 1);
                    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
                }
            }

            /* Slow pulse for icon box */
            .slow-pulse-icon {
                animation: gentleIconBoxPulse 4s infinite ease-in-out;
                background: rgba(220, 53, 69, 0.1) !important;
            }

            @keyframes gentleIconBoxPulse {
                0% {
                    background: rgba(220, 53, 69, 0.1) !important;
                    box-shadow: 0 0 0 rgba(220, 53, 69, 0.2);
                }

                50% {
                    background: rgba(220, 53, 69, 0.2) !important;
                    box-shadow: 0 0 15px rgba(220, 53, 69, 0.3);
                }

                100% {
                    background: rgba(220, 53, 69, 0.1) !important;
                    box-shadow: 0 0 0 rgba(220, 53, 69, 0.2);
                }
            }

            /* Make the pulse effect very subtle and slow */
            .slow-pulse-bg {
                animation-duration: 6s;
            }

            .slow-pulse-icon {
                animation-duration: 5s;
            }
        </style>
    </div>
    <!-- ======== Quick Access ======== -->
    <div class="card border-0 shadow-sm rounded-4 mb-5">
        <div class="card-header bg-white border-0 py-3">
            <h4 class="mb-0"><i class="fas fa-rocket me-2 text-primary"></i>Quick Access</h4>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
                    <a href="../../modules/accounting_core/journal_entries.php" class="text-decoration-none">
                        <div class="card border-light shadow-sm rounded-4 h-100 hover-lift">
                            <div class="card-body p-4 text-center">
                                <i class="fas fa-book-open fa-2x text-primary mb-3"></i>
                                <h6 class="mb-0">Journal Entries </h6>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
                    <a href="../../modules/accounting_core/ledger.php" class="text-decoration-none">
                        <div class="card border-light shadow-sm rounded-4 h-100 hover-lift">
                            <div class="card-body p-4 text-center">
                                <i class="fas fa-book-open fa-2x text-primary mb-3"></i>
                                <h6 class="mb-0">ladger</h6>
                            </div>
                        </div>
                    </a>
                </div>
                <!-- <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
                    <a href="../../modules/accounting_core/ledger.php" class="text-decoration-none">
                        <div class="card border-light shadow-sm rounded-4 h-100 hover-lift">
                            <div class="card-body p-4 text-center">
                                <i class="fas fa-book fa-2x text-success mb-3"></i>
                                <h6 class="mb-0">Ledger</h6>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
                    <a href="../../modules/accounting_core/sub_ledger_list.php" class="text-decoration-none">
                        <div class="card border-light shadow-sm rounded-4 h-100 hover-lift">
                            <div class="card-body p-4 text-center">
                                <i class="fas fa-book fa-2x text-success mb-3"></i>
                                <h6 class="mb-0">Sub ledgers</h6>
                            </div>
                        </div>
                    </a>
                </div> -->
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
                    <a href="../../modules/accounting_core/trial_balance.php" class="text-decoration-none">
                        <div class="card border-light shadow-sm rounded-4 h-100 hover-lift">
                            <div class="card-body p-4 text-center">
                                <i class="fas fa-balance-scale fa-2x text-info mb-3"></i>
                                <h6 class="mb-0">Trial Balance</h6>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
                    <a href="../../modules/accounting_core/profit_loss.php" class="text-decoration-none">
                        <div class="card border-light shadow-sm rounded-4 h-100 hover-lift">
                            <div class="card-body p-4 text-center">
                                <i class="fas fa-chart-line fa-2x text-warning mb-3"></i>
                                <h6 class="mb-0">Profit & Loss</h6>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
                    <a href="../../modules/accounting_core/balance_sheet.php" class="text-decoration-none">
                        <div class="card border-light shadow-sm rounded-4 h-100 hover-lift">
                            <div class="card-body p-4 text-center">
                                <i class="fas fa-landmark fa-2x text-purple mb-3"></i>
                                <h6 class="mb-0">Balance Sheet</h6>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
                    <a href="../../modules/reports" class="text-decoration-none">
                        <div class="card border-light shadow-sm rounded-4 h-100 hover-lift">
                            <div class="card-body p-4 text-center">
                                <i class="fas fa-chart-pie fa-2x text-danger mb-3"></i>
                                <h6 class="mb-0">Reports</h6>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- ========= Recent Payment Vouchers ========= -->
    <?php
    // Check if the table exists and has data
    $table_check = $conn->query("SHOW TABLES LIKE 'payment_vouchers'");
    if ($table_check && $table_check->num_rows > 0) {
        $recent_vouchers = $conn->query("
                    SELECT v.voucher_number, s.supplier_name, v.amount, v.payment_date, v.status 
                    FROM payment_vouchers v 
                    LEFT JOIN suppliers s ON v.supplier_id=s.supplier_id
                    ORDER BY v.payment_date DESC LIMIT 5
                ");
    } else {
        $recent_vouchers = false;
    }
    ?>

    <div class="card shadow-sm rounded-4">
        <div class="card-header bg-white border-0 py-3 d-flex justify-content-between">
            <h4><i class="fas fa-history me-2 text-primary"></i>Recent Payment Vouchers</h4>
            <a href="/finance-erp/modules/payment_vouchers/list_vouchers.php" class="btn btn-sm btn-outline-primary">
                View All <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Voucher #</th>
                        <th>Supplier</th>
                        <th>Amount</th>
                        <th>Payment Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_vouchers && $recent_vouchers->num_rows > 0): ?>
                        <?php while ($row = $recent_vouchers->fetch_assoc()): ?>
                            <tr>
                                <td class="ps-4"><?= htmlspecialchars($row['voucher_number']) ?></td>
                                <td><?= htmlspecialchars($row['supplier_name']) ?></td>
                                <td><strong>Rs : <?= number_format($row['amount'], 2) ?></strong></td>
                                <td><?= htmlspecialchars($row['payment_date']) ?></td>
                                <td>
                                    <span class="badge bg-<?= $row['status'] == 'Paid' ? 'success' : ($row['status'] == 'Pending' ? 'warning' : 'danger') ?>">
                                        <?= htmlspecialchars($row['status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-4">No payment vouchers found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</div>

<?php include('../../includes/footer.php'); ?>