<?php
// SERVER-SAFE CURRENT PAGE DETECTION
$current_page = basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

/* PAGE GROUPS */
$donor_pages = ['add_donor.php','donor_list.php'];
$donation_pages = ['add_donation.php','donation_list.php'];
$beneficiary_pages = ['add_beneficiary.php','beneficiary_list.php'];
$distribution_pages = ['add_distribution.php','distribution_list.php'];
$report_pages = [
    'cash_bank_summary.php',
    'donor_beneficiary_report.php',
    'ramadan_summary.php'
];
?>

<!-- Bootstrap CSS (required) -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Bootstrap Bundle JS (REQUIRED for collapse) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<div class="sidebar bg-light border-end" style="min-height:100vh;width:260px;">
    <ul class="nav flex-column p-2">

        <!-- DASHBOARD -->
        <li class="nav-item mb-1">
            <a class="nav-link <?= $current_page == 'ramadan_dashboard.php' ? 'active fw-bold text-primary' : '' ?>"
               href="/finance-erp/modules/dashboard/ramadan_dashboard.php">
                📊 Ramadan Dashboard
            </a>
        </li>

        <!-- DONORS -->
        <li class="nav-item mt-2">
            <a class="nav-link d-flex justify-content-between align-items-center"
               data-bs-toggle="collapse"
               href="#donorsMenu"
               role="button"
               aria-expanded="<?= in_array($current_page,$donor_pages) ? 'true':'false' ?>">
                👤 Donors <span>▼</span>
            </a>
            <div class="collapse <?= in_array($current_page,$donor_pages) ? 'show' : '' ?>" id="donorsMenu">
                <ul class="nav flex-column ms-3">
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page=='add_donor.php'?'active fw-bold':'' ?>"
                           href="/finance-erp/modules/ramadan_donations/donors/add_donor.php">
                            ➕ Add Donor
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page=='donor_list.php'?'active fw-bold':'' ?>"
                           href="/finance-erp/modules/ramadan_donations/donors/donor_list.php">
                            📋 Donor List
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <!-- DONATIONS -->
        <li class="nav-item mt-2">
            <a class="nav-link d-flex justify-content-between align-items-center"
               data-bs-toggle="collapse"
               href="#donationsMenu"
               role="button"
               aria-expanded="<?= in_array($current_page,$donation_pages) ? 'true':'false' ?>">
                💰 Donations <span>▼</span>
            </a>
            <div class="collapse <?= in_array($current_page,$donation_pages) ? 'show' : '' ?>" id="donationsMenu">
                <ul class="nav flex-column ms-3">
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page=='add_donation.php'?'active fw-bold':'' ?>"
                           href="/finance-erp/modules/ramadan_donations/donations/add_donation.php">
                            ➕ Add Donation
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page=='donation_list.php'?'active fw-bold':'' ?>"
                           href="/finance-erp/modules/ramadan_donations/donations/donation_list.php">
                            📋 Donation List
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <!-- BENEFICIARIES -->
        <li class="nav-item mt-2">
            <a class="nav-link d-flex justify-content-between align-items-center"
               data-bs-toggle="collapse"
               href="#beneficiaryMenu"
               role="button"
               aria-expanded="<?= in_array($current_page,$beneficiary_pages) ? 'true':'false' ?>">
                🤝 Beneficiaries <span>▼</span>
            </a>
            <div class="collapse <?= in_array($current_page,$beneficiary_pages) ? 'show' : '' ?>" id="beneficiaryMenu">
                <ul class="nav flex-column ms-3">
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page=='add_beneficiary.php'?'active fw-bold':'' ?>"
                           href="/finance-erp/modules/ramadan_donations/beneficiaries/add_beneficiary.php">
                            ➕ Add Beneficiary
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page=='beneficiary_list.php'?'active fw-bold':'' ?>"
                           href="/finance-erp/modules/ramadan_donations/beneficiaries/beneficiary_list.php">
                            📋 Beneficiary List
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <!-- DISTRIBUTIONS -->
        <li class="nav-item mt-2">
            <a class="nav-link d-flex justify-content-between align-items-center"
               data-bs-toggle="collapse"
               href="#distributionMenu"
               role="button"
               aria-expanded="<?= in_array($current_page,$distribution_pages) ? 'true':'false' ?>">
                📦 Distributions <span>▼</span>
            </a>
            <div class="collapse <?= in_array($current_page,$distribution_pages) ? 'show' : '' ?>" id="distributionMenu">
                <ul class="nav flex-column ms-3">
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page=='add_distribution.php'?'active fw-bold':'' ?>"
                           href="/finance-erp/modules/ramadan_donations/distributions/add_distribution.php">
                            ➕ Add Distribution
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page=='distribution_list.php'?'active fw-bold':'' ?>"
                           href="/finance-erp/modules/ramadan_donations/distributions/distribution_list.php">
                            📋 Distribution List
                        </a>
                    </li>
                </ul>
            </div>
        </li>


        
        <!-- Ramadan Vocher -->
        <li class="nav-item mt-2">
            <a class="nav-link d-flex justify-content-between align-items-center"
               data-bs-toggle="collapse"
               href="#vocherMenu"
               role="button"
               aria-expanded="<?= in_array($current_page,$distribution_pages) ? 'true':'false' ?>">
                📦 Voucher <span>▼</span>
            </a>
            <div class="collapse <?= in_array($current_page,$distribution_pages) ? 'show' : '' ?>" id="vocherMenu">
                <ul class="nav flex-column ms-3">
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page=='add_voucher.php'?'active fw-bold':'' ?>"
                           href="/finance-erp/modules/ramadan_donations/donation_voucher/add_voucher.php">
                            ➕ Add Voucher
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page=='voucher_list.php'?'active fw-bold':'' ?>"
                           href="/finance-erp/modules/ramadan_donations/donation_voucher/voucher_list.php">
                            📋 Voucher List
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <!-- Ramadan Vocher -->
        <li class="nav-item mt-2">
            <a class="nav-link d-flex justify-content-between align-items-center"
               data-bs-toggle="collapse"
               href="#expenseMenu"
               role="button"
               aria-expanded="<?= in_array($current_page,$distribution_pages) ? 'true':'false' ?>">
                📦 Expense <span>▼</span>
            </a>
            <div class="collapse <?= in_array($current_page,$distribution_pages) ? 'show' : '' ?>" id="expenseMenu">
                <ul class="nav flex-column ms-3">
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page=='ramadan_expense_add.php'?'active fw-bold':'' ?>"
                           href="/finance-erp/modules/ramadan_donations/ramadan_expense/ramadan_expense_add.php">
                            ➕ Add Voucher
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page=='expense_list.php'?'active fw-bold':'' ?>"
                           href="/finance-erp/modules/ramadan_donations/ramadan_expense/expense_list.php">
                            📋 Expense List
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <!-- REPORTS -->
        <li class="nav-item mt-2">
            <a class="nav-link d-flex justify-content-between align-items-center"
               data-bs-toggle="collapse"
               href="#reportMenu"
               role="button"
               aria-expanded="<?= in_array($current_page,$report_pages) ? 'true':'false' ?>">
                📑 Ramadan Reports <span>▼</span>
            </a>
            <div class="collapse <?= in_array($current_page,$report_pages) ? 'show' : '' ?>" id="reportMenu">
                <ul class="nav flex-column ms-3">
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page=='cash_bank_summary.php'?'active fw-bold':'' ?>"
                           href="/finance-erp/modules/ramadan_reports/cash_bank_summary.php">
                            💵 Cash & Bank Summary
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page=='donor_beneficiary_report.php'?'active fw-bold':'' ?>"
                           href="/finance-erp/modules/ramadan_reports/donor_beneficiary_report.php">
                            🔄 Donor / Beneficiary Report
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page=='ramadan_summary.php'?'active fw-bold':'' ?>"
                           href="/finance-erp/modules/ramadan_reports/ramadan_summary.php">
                            🕌 Ramadan Summary
                        </a>
                    </li>
                </ul>
            </div>
        </li>

    </ul>
</div>
