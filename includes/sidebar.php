<?php
// includes/sidebar.php
// Full sidebar for all roles (Admin, Accountant, Auditor, Client)
// Uses Bootstrap 5 collapse. Make sure header.php loads Bootstrap 5 CSS/JS.

if (session_status() === PHP_SESSION_NONE) session_start();

// If auth_check not already included, optional safety
// if(!isset($_SESSION['user_id'])) { header('Location: /finance-erp/login.php'); exit; }

$user_role = $_SESSION['user_role'] ?? '';
$current_page = basename($_SERVER['PHP_SELF']);

function active($name){
    global $current_page;
    return $current_page === $name ? 'active' : '';
}
?>

<!-- SIDEBAR -->
<nav id="sidebarMenu" class="sidebar">
    <ul class="nav flex-column" style="list-style:none; padding-left:0;">

    <!-- ================= ADMIN MENU ================= -->
    <?php if($user_role == 'Admin'): ?>

        <li class="nav-item mb-2">
            <a class="nav-link <?= active('admin_dashboard.php') ?>" href="/finance-erp/modules/dashboard/admin_dashboard.php">Dashboard</a>
        </li>

        <!-- User Management -->
        <li class="nav-item">
            <a class="nav-link" data-bs-toggle="collapse" href="#userMgmt" role="button">User Management ▼</a>
            <ul class="collapse ps-3" id="userMgmt">
                <li><a class="nav-link <?= active('list_users.php') ?>" href="/finance-erp/modules/user_management/list_users.php">List Users</a></li>
                <li><a class="nav-link <?= active('add_user.php') ?>" href="/finance-erp/modules/user_management/add_user.php">Add User</a></li>
                <li><a class="nav-link" href="/finance-erp/modules/user_management/role_permissions.php">Role Permissions</a></li>
            </ul>
        </li>

        <!-- Profiles -->
        <li class="nav-item">
            <a class="nav-link" data-bs-toggle="collapse" href="#profiles" role="button">Profiles ▼</a>
            <ul class="collapse ps-3" id="profiles">
                <li><a class="nav-link <?= active('list_clients.php') ?>" href="/finance-erp/modules/profiles/list_clients.php">Clients</a></li>
                <li><a class="nav-link <?= active('add_client.php') ?>" href="/finance-erp/modules/profiles/add_client.php">Add Client</a></li>
                <li><a class="nav-link <?= active('list_suppliers.php') ?>" href="/finance-erp/modules/profiles/list_suppliers.php">Suppliers</a></li>
                <li><a class="nav-link <?= active('add_supplier.php') ?>" href="/finance-erp/modules/profiles/add_supplier.php">Add Supplier</a></li>
                <li><a class="nav-link <?= active('view_profile.php') ?>" href="/finance-erp/modules/profiles/view_profile.php">View Profiles</a></li>
            </ul>
        </li>

        <!-- Customer Invoices (A/R) -->
        <li class="nav-item">
            <a class="nav-link" data-bs-toggle="collapse" href="#inv" role="button">Customer Invoices ▼</a>
            <ul class="collapse ps-3" id="inv">
                <li><a class="nav-link <?= active('list_invoices.php') ?>" href="/finance-erp/modules/customer_invoices/list_invoices.php">List Invoices</a></li>
                <li><a class="nav-link <?= active('add_invoice.php') ?>" href="/finance-erp/modules/customer_invoices/add_invoice.php">Add Invoice</a></li>
                <li><a class="nav-link <?= active('edit_invoice.php') ?>" href="/finance-erp/modules/customer_invoices/edit_invoice.php">Edit Invoice</a></li>
                <li><a class="nav-link <?= active('view_invoice.php') ?>" href="/finance-erp/modules/customer_invoices/view_invoice.php">View Invoice</a></li>
                <li><a class="nav-link <?= active('receive_payment.php') ?>" href="/finance-erp/modules/customer_invoices/receive_payment.php">Receive Payments</a></li>
                <li><a class="nav-link <?= active('ar_aging_report.php') ?>" href="/finance-erp/modules/customer_invoices/ar_aging_report.php">AR Aging Report</a></li>
            </ul>
        </li>

        <!-- Quotation Module -->
        <li class="nav-item">
            <a class="nav-link" data-bs-toggle="collapse" href="#quot" role="button">Quotations ▼</a>
            <ul class="collapse ps-3" id="quot">
                <li><a class="nav-link <?= active('list_quotation.php') ?>" href="/finance-erp/modules/quotation/list_quotation.php">List Quotations</a></li>
                <li><a class="nav-link <?= active('add_quotation.php') ?>" href="/finance-erp/modules/quotation/add_quotation.php">Add Quotation</a></li>
            </ul>
        </li>

        <!-- Accounting Core -->
        <li class="nav-item">
            <a class="nav-link" data-bs-toggle="collapse" href="#acct" role="button">Accounting Core ▼</a>
            <ul class="collapse ps-3" id="acct">
                <li><a class="nav-link <?= active('chart_of_accounts.php') ?>" href="/finance-erp/modules/accounting_core/chart_of_accounts.php">Chart of Accounts</a></li>
                <li><a class="nav-link <?= active('ledger.php') ?>" href="/finance-erp/modules/accounting_core/ledger.php">Ledger</a></li>
                <li><a class="nav-link <?= active('journal_entries.php') ?>" href="/finance-erp/modules/accounting_core/journal_entries.php">Journal Entries</a></li>
                <li><a class="nav-link <?= active('trial_balance.php') ?>" href="/finance-erp/modules/accounting_core/trial_balance.php">Trial Balance</a></li>
                <li><a class="nav-link <?= active('profit_loss.php') ?>" href="/finance-erp/modules/accounting_core/profit_loss.php">Profit & Loss</a></li>
                <li><a class="nav-link <?= active('balance_sheet.php') ?>" href="/finance-erp/modules/accounting_core/balance_sheet.php">Balance Sheet</a></li>
                <li><a class="nav-link <?= active('adjustments.php') ?>" href="/finance-erp/modules/accounting_core/adjustments.php">Adjustments</a></li>
            </ul>
        </li>

        <!-- Purchase Orders (A/P start) -->
        <li class="nav-item">
            <a class="nav-link" data-bs-toggle="collapse" href="#po" role="button">Purchase Orders ▼</a>
            <ul class="collapse ps-3" id="po">
                <li><a class="nav-link <?= active('list_po.php') ?>" href="/finance-erp/modules/purchase_orders/list_po.php">List POs</a></li>
                <li><a class="nav-link <?= active('add_po.php') ?>" href="/finance-erp/modules/purchase_orders/add_po.php">Add PO</a></li>
                <li><a class="nav-link <?= active('edit_po.php') ?>" href="/finance-erp/modules/purchase_orders/edit_po.php">Edit PO</a></li>
                <li><a class="nav-link <?= active('view_po.php') ?>" href="/finance-erp/modules/purchase_orders/view_po.php">View PO</a></li>
                <li><a class="nav-link <?= active('po_approval.php') ?>" href="/finance-erp/modules/purchase_orders/po_approval.php">PO Approval</a></li>
            </ul>
        </li>

        <!-- Payment Vouchers (A/P) -->
        <li class="nav-item">
            <a class="nav-link" data-bs-toggle="collapse" href="#pv" role="button">Payments ▼</a>
            <ul class="collapse ps-3" id="pv">
                <li><a class="nav-link <?= active('list_vouchers.php') ?>" href="/finance-erp/modules/payment_vouchers/list_vouchers.php">List Vouchers</a></li>
                <li><a class="nav-link <?= active('add_voucher.php') ?>" href="/finance-erp/modules/payment_vouchers/add_voucher.php">Add Voucher</a></li>
                <li><a class="nav-link <?= active('edit_voucher.php') ?>" href="/finance-erp/modules/payment_vouchers/edit_voucher.php">Edit Voucher</a></li>
                <li><a class="nav-link <?= active('view_voucher.php') ?>" href="/finance-erp/modules/payment_vouchers/view_voucher.php">View Voucher</a></li>
                <li><a class="nav-link <?= active('ap_aging_report.php') ?>" href="/finance-erp/modules/payment_vouchers/ap_aging_report.php">AP Aging Report</a></li>
            </ul>
        </li>

        <!-- Budgeting & Bank Recon -->
        <li class="nav-item">
            <a class="nav-link" data-bs-toggle="collapse" href="#bg" role="button">Budgeting ▼</a>
            <ul class="collapse ps-3" id="bg">
                <li><a class="nav-link <?= active('budget_vs_actual.php') ?>" href="/finance-erp/modules/budgeting/budget_vs_actual.php">Budget Vs Actual</a></li>
                <li><a class="nav-link <?= active('create_budget.php') ?>" href="/finance-erp/modules/budgeting/create_budget.php">Create Budget</a></li>
                <li><a class="nav-link <?= active('list_budgets.php') ?>" href="/finance-erp/modules/budgeting/list_budgets.php">List Budget</a></li>
            </ul>
        </li>

        <li class="nav-item mt-2"><a class="nav-link <?= active('reconcile.php') ?>" href="/finance-erp/modules/bank_reconciliation/reconcile.php">Bank Reconciliation</a></li>

    <!-- ================= ACCOUNTANT MENU ================= -->
    <?php elseif($user_role == 'Accountant'): ?>

        <li class="nav-item mb-2"><a class="nav-link <?= active('accountant_dashboard.php') ?>" href="/finance-erp/modules/dashboard/accountant_dashboard.php">Dashboard</a></li>

        <li class="nav-item"><a class="nav-link <?= active('list_invoices.php') ?>" href="/finance-erp/modules/customer_invoices/list_invoices.php">Customer Invoices</a></li>

        <li class="nav-item"><a class="nav-link <?= active('receive_payment.php') ?>" href="/finance-erp/modules/customer_invoices/receive_payment.php">Receive Payments</a></li>

        <li class="nav-item"><a class="nav-link <?= active('chart_of_accounts.php') ?>" href="/finance-erp/modules/accounting_core/chart_of_accounts.php">Accounting Core</a></li>

    <!-- ================= AUDITOR MENU ================= -->
    <?php elseif($user_role == 'Auditor'): ?>

        <li class="nav-item mb-2"><a class="nav-link <?= active('auditor_dashboard.php') ?>" href="/finance-erp/modules/dashboard/auditor_dashboard.php">Dashboard</a></li>

        <li class="nav-item"><a class="nav-link <?= active('trial_balance.php') ?>" href="/finance-erp/modules/reports/trial_balance.php">Trial Balance</a></li>
        <li class="nav-item"><a class="nav-link <?= active('pl_report.php') ?>" href="/finance-erp/modules/reports/pl_report.php">Profit & Loss</a></li>
        <li class="nav-item"><a class="nav-link <?= active('balance_sheet.php') ?>" href="/finance-erp/modules/reports/balance_sheet.php">Balance Sheet</a></li>
        <li class="nav-item"><a class="nav-link <?= active('ar_ap_aging.php') ?>" href="/finance-erp/modules/reports/ar_ap_aging.php">A/R & A/P Aging</a></li>

    <!-- ================= CLIENT MENU ================= -->
    <?php elseif($user_role == 'Client'): ?>

        <li class="nav-item mb-2"><a class="nav-link <?= active('client_dashboard.php') ?>" href="/finance-erp/modules/dashboard/client_dashboard.php">Dashboard</a></li>

        <li class="nav-item"><a class="nav-link <?= active('list_invoices.php') ?>" href="/finance-erp/modules/customer_invoices/list_invoices.php">My Invoices</a></li>

    <?php endif; ?>

    </ul>
</nav>