<?php
if (session_status() == PHP_SESSION_NONE) {
       session_start();
}

$user_role = $_SESSION['user_role'] ?? '';
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar" id="sidebarAP">
       <ul style="list-style:none; margin:0; padding:0;">

              <!-- ================= ADMIN MENU (A/P MODULES ONLY) ================= -->
              <?php if ($user_role == 'Admin'): ?>

                     <li><a href="/finance-erp/modules/dashboard/ap_dashboard.php"
                                   class="<?= $current_page == 'ap_dashboard.php' ? 'active' : ''; ?>">A/P Dashboard</a></li>


                     <li>
                            <a data-bs-toggle="collapse" href="#rq" role="button">Requisition ▼</a>
                            <ul class="collapse" id="rq">

                                   <li><a href="/finance-erp/modules/requisition/list_requisition.php"
                                                 class="<?= $current_page == 'list_requisition.php' ? 'active' : ''; ?>">List Requisition </a></li>
                                   <li><a href="/finance-erp/modules/requisition/work_requisition.php"
                                                 class="<?= $current_page == 'work_requisition.php' ? 'active' : ''; ?>">Work Requisition </a></li>
                            </ul>
                     </li>

                     <li>
                            <a data-bs-toggle="collapse" href="#quot" role="button">Quotation ▼</a>
                            <ul class="collapse" id="quot">
                                   <li>
                                          <a href="/finance-erp/modules/quotation/add_quotation.php?context=AP">
                                                 Add Quotation
                                          </a>
                                   </li>
                                   <li>
                                          <a href="/finance-erp/modules/quotation/list_quotation.php?context=AP">
                                                 List Quotation
                                          </a>
                                   </li>
                            </ul>
                     </li>

                     <!-- Budgeting -->
                     <li>
                            <a data-bs-toggle="collapse" href="#bu" role="button">budgeting ▼</a>
                            <ul class="collapse" id="bu">
                                   <li><a href="/finance-erp/modules/budgeting/budget_vs_actual.php"
                                                 class="<?= $current_page == 'budget_vs_actual.php' ? 'active' : ''; ?>">Budget VS Actual</a></li>
                                   <li><a href="/finance-erp/modules/budgeting/create_budget.php"
                                                 class="<?= $current_page == 'create_budget.php' ? 'active' : ''; ?>">Create Budget</a></li>
                                   <li><a href="/finance-erp/modules/budgeting/list_budgets.php"
                                                 class="<?= $current_page == 'list_budgets.php' ? 'active' : ''; ?>">List Budgets</a></li>
                            </ul>
                     </li>
                     <li>
                            <a data-bs-toggle="collapse" href="#Benefi" role="button">Beneficiaries ▼</a>
                            <ul class="collapse" id="Benefi">
                                   <li><a href="/finance-erp/modules/ramadan_donations/beneficiaries/add_beneficiary.php"
                                                 class="<?= $current_page == 'add_beneficiary.php' ? 'active' : ''; ?>">Add Beneficiaries </a></li>
                                   <li><a href="/finance-erp/modules/ramadan_donations/beneficiaries/beneficiary_list.php"
                                                 class="<?= $current_page == 'beneficiary_list.php' ? 'active' : ''; ?>">List Beneficiaries</a></li>
                            </ul>
                     </li>


                     <!-- donations  -->
                     <li>
                            <a data-bs-toggle="collapse" href="#donations" role="button">Distributions ▼</a>
                            <ul class="collapse" id="donations">
                                   <li><a href="/finance-erp/modules/ramadan_donations/distributions/add_distribution.php"
                                                 class="<?= $current_page == 'add_distribution.php' ? 'active' : ''; ?>">Add Distribution</a></li>
                                   <li><a href="/finance-erp/modules/ramadan_donations/distributions/distribution_list.php"
                                                 class="<?= $current_page == 'distribution_list.php' ? 'active' : ''; ?>">List Distribution</a></li>
                            </ul>
                     </li>

                     <!-- Payment Vouchers -->
                     <li>
                            <a data-bs-toggle="collapse" href="#pv" role="button">Payment Vouchers ▼</a>
                            <ul class="collapse" id="pv">
                                   <li><a href="/finance-erp/modules/payment_vouchers/list_vouchers.php"
                                                 class="<?= $current_page == 'list_vouchers.php' ? 'active' : ''; ?>">List Vouchers</a></li>
                                   <li><a href="/finance-erp/modules/payment_vouchers/add_voucher.php"
                                                 class="<?= $current_page == 'add_voucher.php' ? 'active' : ''; ?>">Add Voucher</a></li>
                                   <li><a href="/finance-erp/modules/payment_vouchers/ap_aging_report.php"
                                                 class="<?= $current_page == 'ap_aging_report.php' ? 'active' : ''; ?>">A/P Aging Report</a></li>
                                   <li><a href="/finance-erp/modules/payment_vouchers/petty_cash_transactions_list.php"
                                                 class="<?= $current_page == 'petty_cash_transactions_list.php' ? 'active' : ''; ?>">Petty Cash Transactions List</a></li>
                            </ul>
                     </li>

                     <!-- Profiles -->
                     <li>
                            <a data-bs-toggle="collapse" href="#profiles" role="button">Profiles ▼</a>
                            <ul class="collapse" id="profiles">
                                   <li><a href="/finance-erp/modules/profiles/add_supplier.php"
                                                 class="<?= $current_page == 'add_supplier.php' ? 'active' : ''; ?>">Add Supplier</a></li>
                                   <li><a href="/finance-erp/modules/profiles/list_suppliers.php"
                                                 class="<?= $current_page == 'list_suppliers.php' ? 'active' : ''; ?>">List Suppliers</a></li>
                            </ul>
                     </li>

                     <!-- Purchase Orders -->
                     <li>
                            <a data-bs-toggle="collapse" href="#po" role="button">Purchase Orders ▼</a>
                            <ul class="collapse" id="po">
                                   <li><a href="/finance-erp/modules/purchase_orders/add_po.php"
                                                 class="<?= $current_page == 'add_po.php' ? 'active' : ''; ?>">Add PO</a></li>
                                   <li><a href="/finance-erp/modules/purchase_orders/list_po.php"
                                                 class="<?= $current_page == 'list_po.php' ? 'active' : ''; ?>">List POs</a></li>
                            </ul>
                     </li>

                     <!-- Debit Notes -->
                     <li>
                            <a data-bs-toggle="collapse" href="#dn" role="button">Debit Notes ▼</a>
                            <ul class="collapse" id="dn">
                                   <li><a href="/finance-erp/modules/debit_notes/add_debit_note.php"
                                                 class="<?= $current_page == 'add_debit_note.php' ? 'active' : ''; ?>">Add Debit Note</a></li>
                                   <li><a href="/finance-erp/modules/debit_notes/list_debit_notes.php"
                                                 class="<?= $current_page == 'list_debit_notes.php' ? 'active' : ''; ?>">List Debit Notes</a></li>
                            </ul>
                     </li>

                     <!-- Categories -->
                     <li>
                            <a data-bs-toggle="collapse" href="#cat" role="button">Categories ▼</a>
                            <ul class="collapse" id="cat">
                                   <a data-bs-toggle="collapse" href="#ast" role="button">Assets ▼</a>
                                   <ul class="collapse" id="ast">
                                          <li><a href="/finance-erp/modules/categories/assets/add_asset.php"
                                                        class="<?= $current_page == 'add_asset.php' ? 'active' : ''; ?>">Add Assets</a></li>
                                          <li><a href="/finance-erp/modules/categories/assets/list_assets.php"
                                                        class="<?= $current_page == 'list_assets.php' ? 'active' : ''; ?>">List Assets</a></li>
                                          <li><a href="/finance-erp/modules/categories/assets/depreciation.php"
                                                        class="<?= $current_page == 'depreciation.php' ? 'active' : ''; ?>">Depreciation </a></li>
                                          <li><a href="/finance-erp/modules/categories/assets/asset_register.php"
                                                        class="<?= $current_page == 'asset_register.php' ? 'active' : ''; ?>"> Asset Register </a></li>
                                   </ul>
                                   <a data-bs-toggle="collapse" href="#lib" role="button">Liabilities ▼</a>
                                   <ul class="collapse" id="lib">
                                          <li><a href="/finance-erp/modules/categories/Liabilities/add_liability.php"
                                                        class="<?= $current_page == 'add_liability.php' ? 'active' : ''; ?>">Add Liability</a></li>
                                          <li><a href="/finance-erp/modules/categories/Liabilities/list_liabilities.php"
                                                        class="<?= $current_page == 'list_liabilities.php' ? 'active' : ''; ?>">List Liabilities</a></li>
                                          <li><a href="/finance-erp/modules/categories/Liabilities/loan_schedule.php"
                                                        class="<?= $current_page == 'loan_schedule.php' ? 'active' : ''; ?>">Loan Schedule </a></li>
                                   </ul>

                                   <a data-bs-toggle="collapse" href="#exp" role="button">Expenses ▼</a>
                                   <ul class="collapse" id="exp">
                                          <li><a href="/finance-erp/modules/categories/expenses/add_expense.php"
                                                        class="<?= $current_page == 'add_expense.php' ? 'active' : ''; ?>">Add Expense</a></li>
                                          <li><a href="/finance-erp/modules/categories/expenses/list_expenses.php"
                                                        class="<?= $current_page == 'list_liabilities.php' ? 'active' : ''; ?>">List Liabilities</a></li>
                                          <li><a href="/finance-erp/modules/categories/expenses/add_expense_categories.php"
                                                        class="<?= $current_page == 'add_expense_categories.php' ? 'active' : ''; ?>">Add Expense category </a></li>
                                          <li><a href="/finance-erp/modules/categories/expenses/list_expense_categories.php"
                                                        class="<?= $current_page == 'list_expense_categories.php' ? 'active' : ''; ?>">List Expense category </a></li>
                                   </ul>
                            </ul>
                     </li>





                     <!-- Bank Reconciliation -->
                     <li>
                            <a data-bs-toggle="collapse" href="#bank" role="button">Bank Reconciliation ▼</a>
                            <ul class="collapse" id="bank">
                                   <li><a href="/finance-erp/modules/bank_reconciliation/ap_bank_reco.php"
                                                 class="<?= $current_page == 'ap_bank_reco.php' ? 'active' : ''; ?>">Add Reconciliation</a></li>
                                   <li><a href="/finance-erp/modules/bank_reconciliation/list_bank_reco.php"
                                                 class="<?= $current_page == 'list_bank_reco.php' ? 'active' : ''; ?>">List Reconciliations</a></li>
                            </ul>
                     </li>


                     <li>
                            <a data-bs-toggle="collapse" href="#Ramadan" role="button">Ramadan Reports ▼</a>
                            <ul class="collapse" id="Ramadan">
                                   <li><a href="/finance-erp/modules/ramadan_reports/cash_bank_summary.php"
                                                 class="<?= $current_page == 'cash_bank_summary.php' ? 'active' : ''; ?>">Cash Bank Summary</a></li>

                                   <li><a href="/finance-erp/modules/ramadan_reports/donor_beneficiary_report.php"
                                                 class="<?= $current_page == 'donor_beneficiary_report.php' ? 'active' : ''; ?>">Donor Beneficiary Report</a></li>

                                   <li><a href="/finance-erp/modules/ramadan_reports/ramadan_summary.php"
                                                 class="<?= $current_page == 'ramadan_summary.php' ? 'active' : ''; ?>">Ramadan Summary</a></li>
                            </ul>
                     </li>

                     
                     <!-- Reports -->
                     <li>
                            <a data-bs-toggle="collapse" href="#rep" role="button">Reports ▼</a>
                            <ul class="collapse" id="rep">
                                   <li><a href="/finance-erp/modules/reports/ap_payment_report.php"
                                                 class="<?= $current_page == 'ap_payment_report.php' ? 'active' : ''; ?>">A/P Payment Report</a></li>

                                   <li><a href="/finance-erp/modules/reports/supplier_balance_report.php"
                                                 class="<?= $current_page == 'supplier_balance_report.php' ? 'active' : ''; ?>">Supplier Balance Report</a></li>

                                   <li><a href="/finance-erp/modules/reports/ap_tax_report.php"
                                                 class="<?= $current_page == 'ap_tax_report.php' ? 'active' : ''; ?>">A/P Tax Report</a></li>
                            </ul>
                     </li>



              <?php endif; ?>


              <!-- ================= ACCOUNTANT MENU ================= -->
              <?php if ($user_role == 'Accountant'): ?>

                     <li><a href="/finance-erp/modules/ap_dashboard.php"
                                   class="<?= $current_page == 'ap_dashboard.php' ? 'active' : ''; ?>">A/P Dashboard</a></li>

                     <li><a href="/finance-erp/modules/payment_vouchers/list_vouchers.php"
                                   class="<?= $current_page == 'list_vouchers.php' ? 'active' : ''; ?>">Payment Vouchers</a></li>

                     <li><a href="/finance-erp/modules/accounting_core/journal_entries.php"
                                   class="<?= $current_page == 'journal_entries.php' ? 'active' : ''; ?>">Accounting Core</a></li>

              <?php endif; ?>

       </ul>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>