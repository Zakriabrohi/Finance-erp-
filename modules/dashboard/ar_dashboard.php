<?php
include('../../includes/auth_check.php');
include('../../config/config.php');
include('../../includes/header.php');
include('../../includes/sidebar_ar.php');

$_SESSION['finance_context'] = 'AR';


// ===== SUMMARY DATA =====
$total_institutes = $conn->query("SELECT COUNT(*) AS total FROM institutes")->fetch_assoc()['total'] ?? 0;
$total_clients = $conn->query("SELECT COUNT(*) AS total FROM clients")->fetch_assoc()['total'] ?? 0;
$outstanding_clients = $conn->query("SELECT SUM(total_amount) AS total_due FROM customer_invoices WHERE status!='Paid'")->fetch_assoc()['total_due'] ?? 0;
$total_invoices = $conn->query("SELECT COUNT(*) AS total FROM customer_invoices")->fetch_assoc()['total'] ?? 0;
$total_quotation = $conn->query("SELECT COUNT(*) AS total FROM quotations")->fetch_assoc()['total'] ?? 0;
$total_due_invoices = $conn->query("SELECT SUM(total_amount) AS due_total FROM customer_invoices WHERE status!='Paid'")->fetch_assoc()['due_total'] ?? 0;
$total_challans = $conn->query("SELECT COUNT(*) AS total From delivery_challans ")->fetch_assoc()['total'] ?? 0;

$query = "SELECT SUM(amount) AS total_paid_amount FROM customer_payments WHERE invoice_id >= 29";
$total_paid = $conn->query($query)->fetch_assoc()['total_paid_amount'] ?? 0;

$query = "SELECT SUM(total_amount) AS total_amount FROM customer_invoices WHERE invoice_id >= 29";
$total_amount = $conn->query($query)->fetch_assoc()['total_amount'] ?? 0;


$remiming_amount = $total_amount - $total_paid;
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

    /* Responsive Styles */
    @media (max-width: 768px) {
        .card {
            padding: 12px !important;
        }

        .card-body {
            padding: 16px !important;
        }

        .summary-icon-box {
            padding: 12px;
            width: 50px;
            height: 50px;
        }

        .summary-icon-box i {
            font-size: 1.5rem !important;
        }

        h2.mb-0,
        h3.mb-0 {
            font-size: 1.5rem !important;
        }

        .dashboard-btn {
            padding: 10px 12px;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .table-responsive {
            font-size: 14px;
        }
    }

    @media (max-width: 576px) {
        .card {
            padding: 10px !important;
            margin-bottom: 10px;
        }

        .card-body {
            padding: 12px !important;
        }

        .summary-icon-box {
            padding: 10px;
            width: 45px;
            height: 45px;
        }

        .summary-icon-box i {
            font-size: 1.25rem !important;
        }

        h2.mb-0,
        h3.mb-0 {
            font-size: 1.25rem !important;
        }

        h6 {
            font-size: 0.875rem !important;
        }

        .dashboard-btn {
            padding: 8px 10px;
            font-size: 13px;
        }

        .table-responsive {
            font-size: 13px;
        }

        .card-header h4 {
            font-size: 1.1rem;
        }

        .card-header h6 {
            font-size: 0.8rem;
        }
    }

    /* Mobile-specific adjustments */
    @media (max-width: 480px) {
        .col-md-6 {
            margin-bottom: 15px;
        }

        .mb-4 {
            margin-bottom: 1rem !important;
        }

        .g-2,
        .g-3,
        .g-4 {
            --bs-gutter-x: 0.5rem !important;
            --bs-gutter-y: 0.5rem !important;
        }

        .card-body p-4 {
            padding: 1rem !important;
        }

        .quick-access .col-xl-2 {
            flex: 0 0 50%;
            max-width: 50%;
        }
    }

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

<div class="content-wrapper">
    <div class="container-fluid">
        <!-- Page Title -->
        <div class="row mb-3 mb-md-4">
            <div class="col-12">
                <h2 class="mb-2 mb-md-3">A/R Dashboard</h2>
            </div>
        </div>

        <!-- Row 1: Action Buttons and Top Stats -->
        <div class="row mb-3 mb-md-4">
            <!-- Action Buttons - Full width on mobile -->
            <div class="col-12 col-lg-6 mb-3 mb-lg-0">
                <div class="d-flex flex-column flex-sm-row flex-wrap gap-2">
                    <a href="/finance-erp/modules/quotation/add_quotation.php" class="flex-fill">
                        <button class="btn btn-warning dashboard-btn">
                            <i class="fas fa-edit me-2"></i> Add Quotation
                        </button>
                    </a>

                    <a href="/finance-erp/modules/profiles/add_client.php" class="flex-fill">
                        <button class="btn btn-primary dashboard-btn">
                            <i class="fas fa-user-plus me-2"></i>Add Client
                        </button>
                    </a>
                    <a href="/finance-erp/modules/profiles/add_institute.php" class="flex-fill">
                        <button class="btn btn-secondary dashboard-btn">
                            <i class="fas fa-user-plus me-2"></i> Add Institute
                        </button>
                    </a>
                    <a href="/finance-erp/modules/ramadan_donations/donors/add_donor.php" class="flex-fill">
                        <button class="btn btn-success dashboard-btn">
                            <i class="fas fa-user-plus me-2"></i> Add Donor
                        </button>
                    </a>
                    <a href="/finance-erp/modules/ramadan_donations/donations/add_donation.php" class="flex-fill">
                        <button class="btn btn-secondary dashboard-btn">
                            <i class="fas fa-user-plus me-2"></i> Add Donations
                        </button>
                    </a>
                    <a href="/finance-erp/modules/customer_invoices/add_invoice.php" class="flex-fill">
                        <button class="btn btn-info dashboard-btn">
                            <i class="fas fa-plus-circle me-2"></i> Add Invoice
                        </button>
                    </a>

                    <a href="/finance-erp/modules/Delivery_process/add_dc.php" class="flex-fill">
                        <button class="btn btn-danger dashboard-btn">
                            <i class="fas fa-plus-circle me-2"></i> Add DC
                        </button>
                    </a>
                </div>
            </div>

            <!-- Top Right Stats - Full width on mobile -->
            <div class="col-12 col-lg-6">
                <div class="row g-2">
                    <!-- Total Institutes -->
                    <div class="col-6 col-md-6">
                        <a href="/finance-erp/modules/profiles/list_institutes.php" class="text-decoration-none">
                            <div class="card shadow-sm hover-lift h-100">
                                <div class="card-header bg-white border-0 text-center py-2 py-md-3">
                                    <h6 class="text-muted mb-1 mb-md-2">Total Institute</h6>
                                </div>
                                <div class="card-body d-flex align-items-center" style="margin-left: 30px; margin-top: -40px">
                                    <div class="summary-icon-box bg-info bg-opacity-10 me-3">
                                        <i class="fas fa-university fa-2x text-primary"></i>
                                    </div>
                                    <div>
                                        <h3 class="mb-0"><?= $total_institutes ?></h3>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>

                    <!-- Total Clients -->
                    <div class="col-6 col-md-6">
                        <a href="/finance-erp/modules/profiles/list_clients.php" class="text-decoration-none">
                            <div class="card shadow-sm hover-lift h-100">
                                <div class="card-header bg-white border-0 text-center py-2 py-md-3">
                                    <h6 class="text-muted mb-1 mb-md-2">Total Clients</h6>
                                </div>
                                <div class="card-body d-flex align-items-center" style="margin-left: 30px; margin-top: -40px">
                                    <div class="summary-icon-box bg-info bg-opacity-10 me-3">
                                        <i class="fas fa-user-friends fa-2x text-primary"></i>
                                    </div>
                                    <div>
                                        <h3 class="mb-0"><?= $total_clients ?></h3>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Stats Cards Row -->
        <div class="row g-3 g-md-4 mb-4">
            <!-- Total Quotations -->
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="/finance-erp/modules/quotation/list_quotation.php" class="text-decoration-none">
                    <div class="card shadow-sm hover-lift h-100">
                        <div class="card-header bg-white border-0 text-center py-2 py-md-3">
                            <h6 class="mb-0 text-muted">Total Quotation</h6>
                        </div>
                        <div class="card-body d-flex align-items-center">
                            <div class="summary-icon-box bg-info bg-opacity-10 me-3">
                                <i class="fas fa-file-invoice-dollar fa-2x text-info"></i>
                            </div>
                            <div>
                                <h2 class="mb-0 fw-bold"><?= $total_quotation ?></h2>
                                <small class="text-muted">Quotation</small>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Delivery Challans -->
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="/finance-erp/modules/Delivery_process/list_dc.php" class="text-decoration-none">
                    <div class="card shadow-sm hover-lift h-100">
                        <div class="card-header bg-white border-0 text-center py-2 py-md-3">
                            <h6 class="text-muted mb-1 mb-md-2">Total Delivery Challans</h6>
                        </div>
                        <div class="card-body d-flex align-items-center">
                            <div class="summary-icon-box bg-danger bg-opacity-10 me-3">
                                <i class="fas fa-truck-loading fa-2x text-danger"></i>
                            </div>
                            <div>
                                <h3 class="mb-0"><?= $total_challans ?></h3>
                                <small class="text-muted">Active Vouchers</small>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Total Invoices -->
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="/finance-erp/modules/customer_invoices/list_invoices.php" class="text-decoration-none">
                    <div class="card shadow-sm hover-lift h-100">
                        <div class="card-header bg-white border-0 text-center py-2 py-md-3">
                            <h6 class="text-muted mb-1 mb-md-2">Total Invoice</h6>
                        </div>
                        <div class="card-body d-flex align-items-center" style="margin-left: 30px;">
                            <div class="summary-icon-box bg-info bg-opacity-10 me-3">
                                <i class="fas fa-wallet fa-2x text-info"></i>
                            </div>
                            <div>
                                <h3 class="mb-0"><?= $total_invoices ?></h3>
                            </div>
                        </div>
                        <div class="mt-2">
                            <div class="d-flex justify-content-between small">
                                <span class="text-muted">Allocated</span>
                                <strong>Rs <?= number_format($total_amount, 2) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between small">
                                <span class="text-muted">Committed</span>
                                <strong>Rs <?= number_format($total_paid, 2) ?></strong>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- A/R Aging Report -->
            <?php
            // Check for overdue payment vouchers
            $today = date('Y-m-d');
            $overdue_query = "
                    SELECT COUNT(*) AS overdue_count
                    FROM customer_invoices ci
                    LEFT JOIN (
                        SELECT invoice_id, SUM(amount) AS total_paid
                        FROM customer_payments
                        GROUP BY invoice_id
                    ) p ON p.invoice_id = ci.invoice_id
                    WHERE 
                        (ci.total_amount - IFNULL(p.total_paid, 0)) > 0
                        AND ci.due_date < '{$today}'
                ";
            $overdue_result = $conn->query($overdue_query);
            $overdue_row = $overdue_result->fetch_assoc();
            $overdue_count = $overdue_row['overdue_count'] ?? 0;
            $has_overdue = $overdue_count > 0;
            ?>

            <div class="col-12 col-sm-6 col-xl-3">
                <a href="../../modules/customer_invoices/ar_aging_report.php" class="text-decoration-none">
                    <div class="card shadow-sm hover-lift h-100 <?= $has_overdue ? 'slow-pulse-bg' : '' ?>"
                        style="border-radius: 16px !important; <?= $has_overdue ? 'border: 1px solid rgba(220, 53, 69, 0.2) !important;' : '' ?>">
                        <div class="card-header bg-white border-0 text-center py-2 py-md-3">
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
                        <div class="card-body d-flex align-items-center">
                            <div class="summary-icon-box me-3 <?= $has_overdue ? 'slow-pulse-icon' : 'bg-purple bg-opacity-10' ?>">
                                <i class="fas fa-chart-bar fa-2x <?= $has_overdue ? 'text-danger' : 'text-purple' ?>"></i>
                            </div>
                            <div>
                                <h2 class="mb-0 fw-bold <?= $has_overdue ? 'text-danger' : '' ?>">View</h2>
                                <small class="<?= $has_overdue ? 'text-danger' : 'text-muted' ?>">
                                    <?= $has_overdue ? 'Overdue Detected' : 'Detailed Report' ?>
                                </small>
                            </div>
                        </div>
                        <div class="card-footer <?= $has_overdue ? 'bg-danger bg-opacity-10' : 'bg-light' ?> border-0 py-2 py-md-3">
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
        </div>

        <!-- Quick Access Section -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 mb-md-5">
            <div class="card-header bg-white border-0 py-3">
                <h4 class="mb-0"><i class="fas fa-rocket me-2 text-primary"></i>Quick Access</h4>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="row g-2 g-md-3 quick-access">
                    <!-- Journal Entries -->
                    <div class="col-6 col-sm-4 col-md-4 col-lg-2">
                        <a href="../../modules/accounting_core/journal_entries.php" class="text-decoration-none">
                            <div class="card border-light shadow-sm rounded-4 h-100 hover-lift">
                                <div class="card-body p-3 p-md-4 text-center">
                                    <i class="fas fa-book-open fa-2x text-primary mb-2 mb-md-3"></i>
                                    <h6 class="mb-0">Journal Entries</h6>
                                </div>
                            </div>
                        </a>
                    </div>

                    <!-- Ledger -->
                    <div class="col-6 col-sm-4 col-md-4 col-lg-2">
                        <a href="../../modules/accounting_core/ledger.php" class="text-decoration-none">
                            <div class="card border-light shadow-sm rounded-4 h-100 hover-lift">
                                <div class="card-body p-3 p-md-4 text-center">
                                    <i class="fas fa-book fa-2x text-success mb-2 mb-md-3"></i>
                                    <h6 class="mb-0">Ledger</h6>
                                </div>
                            </div>
                        </a>
                    </div>

                    <!-- Trial Balance -->
                    <div class="col-6 col-sm-4 col-md-4 col-lg-2">
                        <a href="../../modules/accounting_core/trial_balance.php" class="text-decoration-none">
                            <div class="card border-light shadow-sm rounded-4 h-100 hover-lift">
                                <div class="card-body p-3 p-md-4 text-center">
                                    <i class="fas fa-balance-scale fa-2x text-info mb-2 mb-md-3"></i>
                                    <h6 class="mb-0">Trial Balance</h6>
                                </div>
                            </div>
                        </a>
                    </div>

                    <!-- Profit & Loss -->
                    <div class="col-6 col-sm-4 col-md-4 col-lg-2">
                        <a href="../../modules/accounting_core/profit_loss.php" class="text-decoration-none">
                            <div class="card border-light shadow-sm rounded-4 h-100 hover-lift">
                                <div class="card-body p-3 p-md-4 text-center">
                                    <i class="fas fa-chart-line fa-2x text-warning mb-2 mb-md-3"></i>
                                    <h6 class="mb-0">Profit & Loss</h6>
                                </div>
                            </div>
                        </a>
                    </div>

                    <!-- Balance Sheet -->
                    <div class="col-6 col-sm-4 col-md-4 col-lg-2">
                        <a href="../../modules/accounting_core/balance_sheet.php" class="text-decoration-none">
                            <div class="card border-light shadow-sm rounded-4 h-100 hover-lift">
                                <div class="card-body p-3 p-md-4 text-center">
                                    <i class="fas fa-landmark fa-2x text-purple mb-2 mb-md-3"></i>
                                    <h6 class="mb-0">Balance Sheet</h6>
                                </div>
                            </div>
                        </a>
                    </div>

                    <!-- Reports -->
                    <div class="col-6 col-sm-4 col-md-4 col-lg-2">
                        <a href="../../modules/reports" class="text-decoration-none">
                            <div class="card border-light shadow-sm rounded-4 h-100 hover-lift">
                                <div class="card-body p-3 p-md-4 text-center">
                                    <i class="fas fa-chart-pie fa-2x text-danger mb-2 mb-md-3"></i>
                                    <h6 class="mb-0">Reports</h6>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Invoices Section -->
        <?php
        $recent_invoices = $conn->query("
    SELECT 
        ci.invoice_number,
        COALESCE(c.client_name, i.institute_name) AS entity_name,
        ci.total_amount,
        ci.status
    FROM customer_invoices ci
    LEFT JOIN clients c ON ci.client_id = c.client_id
    LEFT JOIN institutes i ON ci.institute_id = i.institute_id
    ORDER BY ci.invoice_date DESC
    LIMIT 5
");

        ?>

        <div class="card shadow-sm rounded-4">
            <div class="card-header bg-white border-0 py-3 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                <h4 class="mb-2 mb-md-0"><i class="fas fa-history me-2 text-primary"></i>Recent Invoices</h4>
                <a href="/finance-erp/modules/customer_invoices/list_invoices.php" class="btn btn-sm btn-outline-primary">
                    View All <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3 ps-md-4">Invoice #</th>
                            <th>Client/Institute</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_invoices->num_rows > 0): ?>
                            <?php while ($row = $recent_invoices->fetch_assoc()): ?>
                                <tr>
                                    <td class="ps-3 ps-md-4"><?= htmlspecialchars($row['invoice_number']) ?></td>
                                    <td><?= htmlspecialchars($row['entity_name']) ?></td>
                                    <td><strong><?= number_format($row['total_amount'], 2) ?></strong></td>
                                    <td>
                                        <span class="badge bg-<?= $row['status'] == 'Paid' ? 'success' : ($row['status'] == 'Pending' ? 'warning' : 'danger') ?>">
                                            <?= htmlspecialchars($row['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center py-4">No invoices found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<?php include('../../includes/footer.php'); ?>