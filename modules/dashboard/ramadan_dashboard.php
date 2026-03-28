<?php
include('../../includes/auth_check.php');
include('../../config/config.php');
include('../../includes/header.php');
include('../../includes/ramadan_sidebar.php');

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
                <h2 class="mb-2 mb-md-3">Ramadan dashboard</h2>
            </div>
        </div>

        <!-- Row 1: Action Buttons and Top Stats -->
        <div class="row mb-3 mb-md-4">
            <!-- Action Buttons - Full width on mobile -->
            <div class="col-12 col-lg-12 mb-3 mb-lg-0">
                <div class="d-flex flex-column flex-sm-row flex-wrap gap-2">

                    <a href="/finance-erp/modules/ramadan_donations/donors/add_donor.php" class="flex-fill">
                        <button class="btn btn-success dashboard-btn">
                            <i class="fas fa-user-plus me-2"></i> Add Donor
                        </button>
                    </a>
                    <a href="/finance-erp/modules/ramadan_donations/donations/add_donation.php" class="flex-fill">
                        <button class="btn btn-primary dashboard-btn">
                            <i class="fas fa-user-plus me-2"></i> Add Donations
                        </button>
                    </a>

                    <a href="/finance-erp/modules/ramadan_donations/beneficiaries/add_beneficiary.php" class="flex-fill">
                        <button class="btn btn-danger dashboard-btn">
                            <i class="fas fa-user-plus me-2"></i> Add Beneficiary
                        </button>
                    </a>
                    <a href="/finance-erp/modules/ramadan_donations/distributions/add_distribution.php" class="flex-fill">
                        <button class="btn btn-info dashboard-btn">
                            <i class="fas fa-user-plus me-2"></i> Add Distribution
                        </button>
                    </a>

                </div>
            </div>