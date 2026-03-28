<?php
if (session_status() == PHP_SESSION_NONE) {
       session_start();
}

$user_role = $_SESSION['user_role'] ?? '';
$current_page = strtolower(basename($_SERVER['PHP_SELF']));
$donor_pages = ['add_donor.php', 'donor_list.php'];
$donation_pages = ['add_donation.php', 'donation_list.php'];
$ramadan_pages = [
    'cash_bank_summary.php',
    'donor_beneficiary_report.php',
    'ramadan_summary.php'
];


?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<div class="sidebar" id="sidebarAR">
       <ul style="list-style:none; margin:0; padding:0;">

              <!-- ================= ADMIN MENU (A/R MODULES ONLY) ================= -->
              <?php if ($user_role == 'Admin'): ?>

                     <li><a href="/finance-erp/modules/dashboard/ar_dashboard.php"
                                   class="<?= $current_page == 'ar_dashboard.php' ? 'active' : ''; ?>">A/R Dashboard</a></li>


                     <!-- Quotation -->
                     <li>
                            <a data-bs-toggle="collapse" href="#quot" role="button">Quotation ▼</a>
                            <ul class="collapse" id="quot">
                                   <li>
                                          <a href="/finance-erp/modules/quotation/add_quotation.php?context=AR">
                                                 Add Quotation
                                          </a>
                                   </li>
                                   <li>
                                          <a href="/finance-erp/modules/quotation/list_quotation.php?context=AR">
                                                 List Quotation
                                          </a>
                                   </li>
                            </ul>
                     </li>



                     <!-- Profiles -->
                     <li>
                            <a data-bs-toggle="collapse" href="#profiles" role="button">Profiles ▼</a>
                            <ul class="collapse" id="profiles">
                                   <li><a href="/finance-erp/modules/profiles/add_client.php"
                                                 class="<?= $current_page == 'add_client.php' ? 'active' : ''; ?>">Add Client</a></li>
                                   <li><a href="/finance-erp/modules/profiles/edit_client.php"
                                                 class="<?= $current_page == 'edit_client.php' ? 'active' : ''; ?>">Edit Client</a></li>
                                   <li><a href="/finance-erp/modules/profiles/list_clients.php"
                                                 class="<?= $current_page == 'list_clients.php' ? 'active' : ''; ?>">List Clients</a></li>

                            </ul>
                     </li>


                     <!-- Donoers  -->
                     <li>
                            <a data-bs-toggle="collapse" href="#donors" role="button">Donors ▼</a>
                            <ul class="collapse <?= in_array($current_page, $donor_pages) ? 'show' : ''; ?>" id="donors">
                                   <li><a href="/finance-erp/modules/ramadan_donations/donors/add_donor.php"
                                                 class="<?= $current_page == 'add_donor.php' ? 'active' : ''; ?>">Add Donors</a></li>
                                   <li><a href="/finance-erp/modules/ramadan_donations/donors/donor_list.php"
                                                 class="<?= $current_page == 'donor_list.php' ? 'active' : ''; ?>">List Donors</a></li>
                            </ul>
                     </li>


                     <!-- donations  -->
                     <li>
                            <a data-bs-toggle="collapse" href="#donations" role="button">Donations ▼</a>

                            <ul class="collapse <?= in_array($current_page, $donation_pages) ? 'show' : ''; ?>" id="donations">
                                   <li><a href="/finance-erp/modules/ramadan_donations/donations/add_donation.php"
                                                 class="<?= $current_page == 'add_donation.php' ? 'active' : ''; ?>">Add Donors</a></li>
                                   <li><a href="/finance-erp/modules/ramadan_donations/donations/donation_list.php"
                                                 class="<?= $current_page == 'donation_list.php' ? 'active' : ''; ?>">List Donors</a></li>
                            </ul>
                     </li>


                     <!-- Dilivery Challan -->
                     <li>
                            <a data-bs-toggle="collapse" href="#chalan" role="button">Delivery Challan ▼</a>
                            <ul class="collapse" id="chalan">
                                   <li><a href="/finance-erp/modules/Delivery_process/add_dc.php"
                                                 class="<?= $current_page == 'add_dc.php' ? 'active' : ''; ?>">Add Delivery challan</a></li>
                                   <li><a href="/finance-erp/modules/Delivery_process/list_dc.php"
                                                 class="<?= $current_page == 'list_dc.php' ? 'active' : ''; ?>">List Challan</a></li>
                            </ul>
                     </li>

                     <!-- Customer Invoices -->
                     <li>
                            <a data-bs-toggle="collapse" href="#inv" role="button">Customer Invoices ▼</a>
                            <ul class="collapse" id="inv">
                                   <li><a href="/finance-erp/modules/customer_invoices/list_invoices.php"
                                                 class="<?= $current_page == 'list_invoices.php' ? 'active' : ''; ?>">List Invoices</a></li>
                                   <li><a href="/finance-erp/modules/customer_invoices/add_invoice.php"
                                                 class="<?= $current_page == 'add_invoice.php' ? 'active' : ''; ?>">Add Invoice</a></li>

                                   <li><a href="/finance-erp/modules/customer_invoices/ar_aging_report.php"
                                                 class="<?= $current_page == 'ar_aging_report.php' ? 'active' : ''; ?>">A/R Aging Report</a></li>
                            </ul>
                     </li>

                     <!-- Accounting Core -->

                     <li>
                            <a data-bs-toggle="collapse" href="#acct" role="button">Accounting Core ▼</a>
                            <ul class="collapse" id="acct">
                                   <li><a href="/finance-erp/modules/accounting_core/journal_entries.php"
                                                 class="<?= $current_page == 'journal_entries.php' ? 'active' : ''; ?>">Journal Entries</a></li>
                                   <li><a href="/finance-erp/modules/accounting_core/ledger.php"
                                                 class="<?= $current_page == 'ledger.php' ? 'active' : ''; ?>">Ledger</a></li>
                                   <li><a href="/finance-erp/modules/accounting_core/trial_balance.php"
                                                 class="<?= $current_page == 'trial_balance.php' ? 'active' : ''; ?>">Trial Balance</a></li>
                                   <li><a href="/finance-erp/modules/accounting_core/profit_loss.php"
                                                 class="<?= $current_page == 'profit_loss.php' ? 'active' : ''; ?>">Profit & Loss</a></li>
                                   <li><a href="/finance-erp/modules/accounting_core/balance_sheet.php"
                                                 class="<?= $current_page == 'balance_sheet.php' ? 'active' : ''; ?>">Balance Sheet</a></li>
                            </ul>
                     </li>


                     <!-- Credit Notes -->
                     <li>
                            <a data-bs-toggle="collapse" href="#cn" role="button">Credit Notes ▼</a>
                            <ul class="collapse" id="cn">
                                   <li><a href="/finance-erp/modules/Credit_debit_note/add_credit_note.php"
                                                 class="<?= $current_page == 'add_credit_note.php' ? 'active' : ''; ?>">Add Credit Note</a></li>
                                   <li><a href="/finance-erp/modules/Credit_debit_note/list_notes.php"
                                                 class="<?= $current_page == 'list_notes.php' ? 'active' : ''; ?>">List Credit Notes</a></li>
                            </ul>
                     </li>

                     <!-- Bad Debts -->
                     <li>
                            <a data-bs-toggle="collapse" href="#bd" role="button">Bad Debts ▼</a>
                            <ul class="collapse" id="bd">
                                   <li><a href="/finance-erp/modules/bad_debts/add_bad_debt.php"
                                                 class="<?= $current_page == 'add_bad_debt.php' ? 'active' : ''; ?>">Add Bad Debt</a></li>
                                   <li><a href="/finance-erp/modules/bad_debts/list_bad_debts.php"
                                                 class="<?= $current_page == 'list_bad_debts.php' ? 'active' : ''; ?>">List Bad Debts</a></li>
                            </ul>
                     </li>

                     <!-- user management -->
                     <li>
                            <a data-bs-toggle="collapse" href="#cat" role="button">User management ▼</a>
                            <ul class="collapse" id="cat">
                                   <li><a href="/finance-erp/modules/user_management/add_user.php"
                                                 class="<?= $current_page == 'add_user.php' ? 'active' : ''; ?>">Add User</a></li>
                                   <li><a href="/finance-erp/modules/user_management/list_users.php"
                                                 class="<?= $current_page == 'list_users.php' ? 'active' : ''; ?>">List Users</a></li>
                            </ul>
                     </li>

                     <!-- Bank Reconciliation -->
                     <li>
                            <a data-bs-toggle="collapse" href="#bank" role="button">Bank Reconciliation ▼</a>
                            <ul class="collapse" id="bank">
                                   <li><a href="/finance-erp/modules/bank_reconciliation/ar_bank_reco.php"
                                                 class="<?= $current_page == 'ar_bank_reco.php' ? 'active' : ''; ?>">Add Reconciliation</a></li>
                                   <li><a href="/finance-erp/modules/bank_reconciliation/list_ar_bank_reco.php"
                                                 class="<?= $current_page == 'list_ar_bank_reco.php' ? 'active' : ''; ?>">List Reconciliations</a></li>
                            </ul>
                     </li>

                     <li>
                            <a data-bs-toggle="collapse"
                                   href="#ramadan"
                                   role="button"
                                   aria-expanded="<?= in_array($current_page, $ramadan_pages) ? 'true' : 'false'; ?>">
                                   Ramadan Reports ▼
                            </a>

                            <ul class="collapse <?= in_array($current_page, $ramadan_pages) ? 'show' : ''; ?>"
                                   id="ramadan"
                                   data-bs-parent="#sidebarAR">

                                   <li>
                                          <a href="/finance-erp/modules/ramadan_reports/cash_bank_summary.php"
                                                 class="<?= $current_page == 'cash_bank_summary.php' ? 'active' : ''; ?>">
                                                 Cash Bank Summary
                                          </a>
                                   </li>

                                   <li>
                                          <a href="/finance-erp/modules/ramadan_reports/donor_beneficiary_report.php"
                                                 class="<?= $current_page == 'donor_beneficiary_report.php' ? 'active' : ''; ?>">
                                                 Donor Beneficiary Report
                                          </a>
                                   </li>

                                   <li>
                                          <a href="/finance-erp/modules/ramadan_reports/ramadan_summary.php"
                                                 class="<?= $current_page == 'ramadan_summary.php' ? 'active' : ''; ?>">
                                                 Ramadan Summary
                                          </a>
                                   </li>

                            </ul>
                     </li>

                     <!-- Reports -->
                     <li>
                            <a data-bs-toggle="collapse" href="#rep" role="button">Reports ▼</a>
                            <ul class="collapse" id="rep">

                                   <li><a href="/finance-erp/modules/reports/ar_payment_report.php"
                                                 class="<?= $current_page == 'ar_payment_report.php' ? 'active' : ''; ?>">A/R Payment Report</a></li>

                                   <li><a href="/finance-erp/modules/reports/customer_statement.php"
                                                 class="<?= $current_page == 'customer_statement.php' ? 'active' : ''; ?>">Customer Statement</a></li>

                                   <li><a href="/finance-erp/modules/reports/ar_tax_report.php"
                                                 class="<?= $current_page == 'ar_tax_report.php' ? 'active' : ''; ?>">A/R Tax Report</a></li>

                            </ul>
                     </li>

              <?php endif; ?>


              <!-- ================= ACCOUNTANT MENU ================= -->
              <?php if ($user_role == 'Accountant'): ?>

                     <li><a href="/finance-erp/modules/ar_dashboard.php"
                                   class="<?= $current_page == 'ar_dashboard.php' ? 'active' : ''; ?>">A/R Dashboard</a></li>

                     <li><a href="/finance-erp/modules/customer_invoices/list_invoices.php"
                                   class="<?= $current_page == 'list_invoices.php' ? 'active' : ''; ?>">Customer Invoices</a></li>
                     <li><a href="/finance-erp/modules/customer_invoices/receive_payment.php"
                                   class="<?= $current_page == 'receive_payment.php' ? 'active' : ''; ?>">Receive Payments</a></li>

                     <li><a href="/finance-erp/modules/accounting_core/journal_entries.php"
                                   class="<?= $current_page == 'journal_entries.php' ? 'active' : ''; ?>">Accounting Core</a></li>

              <?php endif; ?>


              <!-- ================= CLIENT MENU ================= -->
              <?php if ($user_role == 'Client'): ?>

                     <li><a href="/finance-erp/modules/ar_dashboard.php"
                                   class="<?= $current_page == 'ar_dashboard.php' ? 'active' : ''; ?>">A/R Dashboard</a></li>

                     <li><a href="/finance-erp/modules/customer_invoices/list_invoices.php">My Invoices</a></li>

              <?php endif; ?>

       </ul>
</div>