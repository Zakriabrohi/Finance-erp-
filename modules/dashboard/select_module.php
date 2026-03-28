<?php

include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/auth_check.php');
include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/config/config.php');
// include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/header.php');
// include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/sidebar.php');
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDC Finance Software | Welcome</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            /* Professional Finance Colors */
            --finance-blue: #2c5aa0;
            --finance-green: #1a936f;
            --finance-gold: #d4af37;
            --finance-dark: #1e2a47;
            --finance-light: #f8f9fa;
            --finance-gray: #6c757d;
            --finance-success: #28a745;
            --finance-warning: #ffc107;
            --dollar-color: #1f6e0bff;

            /* Gradients */
            --gradient-primary: linear-gradient(135deg, #2c5aa0, #3a7bd5);
            --gradient-success: linear-gradient(135deg, #1a936f, #28a745);
            --gradient-gold: linear-gradient(135deg, #077317ff, #f4d03f);

            /* Shadows */
            --shadow-light: 0 2px 10px rgba(0, 0, 0, 0.08);
            --shadow-medium: 0 5px 20px rgba(0, 0, 0, 0.12);
            --shadow-heavy: 0 10px 30px rgba(0, 0, 0, 0.15);
            --shadow-glow: 0 0 30px rgba(44, 90, 160, 0.2);

            /* Transitions */
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            min-height: 100vh;
            color: var(--finance-dark);
            position: relative;
            overflow-x: hidden;
        }

        /* Welcome Page Container */
        .welcome-page {
            min-height: 100vh;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        /* Logo Section */
        .logo-section {
            text-align: center;
            margin-bottom: 40px;
            opacity: 0;
            animation: fadeInDown 0.8s ease 0.3s forwards;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logo-container {
            display: inline-block;
            margin-bottom: 20px;
            position: relative;
        }

        .logo-wrapper {
            width: 120px;
            height: 120px;
            background: white;
            border-radius: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: var(--shadow-heavy);
            border: 3px solid var(--finance-blue);
            transition: var(--transition);
            margin: 0 auto 25px;
        }

        .logo-wrapper:hover {
            transform: scale(1.05) rotate(5deg);
            box-shadow: var(--shadow-glow);
            border-color: var(--finance-green);
        }

        .page-logo {
            width: 130px;

            height: 120px;
            object-fit: contain;
        }

        .brand-title {
            font-size: 2.8rem;
            font-weight: 800;
            color: var(--finance-dark);
            margin-bottom: 10px;
            position: relative;
            display: inline-block;
        }

        .brand-title::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: var(--gradient-gold);
            border-radius: 2px;
        }

        .brand-subtitle {
            font-size: 1.2rem;
            color: var(--finance-gray);
            font-weight: 500;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* Main Content */
        .main-content {
            max-width: 1200px;
            width: 100%;
            margin: 0 auto;
        }

        /* Welcome Message */
        .welcome-message {
            text-align: center;
            margin-bottom: 50px;
            opacity: 0;
            animation: fadeInUp 0.8s ease 0.6s forwards;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .welcome-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--finance-dark);
            margin-bottom: 20px;
        }

        .welcome-text {
            font-size: 1.1rem;
            color: var(--finance-gray);
            max-width: 700px;
            margin: 0 auto;
            line-height: 1.7;
        }

        /* Modules Grid */
        .modules-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }

        /* Finance Module Cards */
        .finance-module-card {
            background: white;
            border-radius: 24px;
            padding: 40px;
            box-shadow: var(--shadow-medium);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            border: 2px solid transparent;
            cursor: pointer;
            opacity: 0;
            transform: translateY(30px);
        }

        .finance-module-card:nth-child(1) {
            animation: slideUpCard 0.8s ease 0.9s forwards;
        }

        .finance-module-card:nth-child(2) {
            animation: slideUpCard 0.8s ease 1.1s forwards;
        }

        @keyframes slideUpCard {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .finance-module-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-heavy);
        }

        .ar-module:hover {
            border-color: var(--finance-green);
        }

        .ap-module:hover {
            border-color: var(--finance-blue);
        }

        /* Module Header */
        .module-header {
            display: flex;
            align-items: center;
            gap: 25px;
            margin-bottom: 30px;
        }

        .module-icon {
            width: 80px;
            height: 80px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: white;
            position: relative;
            overflow: hidden;
            flex-shrink: 0;
        }

        .module-icon::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transform: translateX(-100%);
            transition: transform 0.8s ease;
        }

        .finance-module-card:hover .module-icon::after {
            transform: translateX(100%);
        }

        .ar-icon {
            background: var(--gradient-success);
            box-shadow: 0 10px 20px rgba(26, 147, 111, 0.2);
        }

        .ap-icon {
            background: var(--gradient-primary);
            box-shadow: 0 10px 20px rgba(44, 90, 160, 0.2);
        }

        .module-title {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--finance-dark);
            margin-bottom: 5px;
        }

        .module-abbr {
            display: inline-block;
            padding: 4px 15px;
            background: var(--finance-light);
            color: var(--finance-dark);
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-left: 10px;
        }

        .module-description {
            color: var(--finance-gray);
            font-size: 1rem;
            line-height: 1.6;
        }

        /* Module Features */
        .module-features {
            margin: 25px 0 35px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 0;
            color: var(--finance-dark);
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .feature-item:last-child {
            border-bottom: none;
        }

        .feature-icon {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            flex-shrink: 0;
        }

        .ar-feature .feature-icon {
            background: rgba(26, 147, 111, 0.1);
            color: var(--finance-green);
        }

        .ap-feature .feature-icon {
            background: rgba(44, 90, 160, 0.1);
            color: var(--finance-blue);
        }

        .feature-text {
            flex: 1;
            font-size: 0.95rem;
            font-weight: 500;
        }

        /* Finance Button */
        .finance-btn {
            width: 100%;
            padding: 18px;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            position: relative;
            overflow: hidden;
            z-index: 1;
        }

        .finance-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transform: translateX(-100%);
            transition: transform 0.6s ease;
        }

        .finance-btn:hover::before {
            transform: translateX(100%);
        }

        .ar-btn {
            background: var(--gradient-success);
            color: white;
            box-shadow: 0 5px 15px rgba(26, 147, 111, 0.3);
        }

        .ar-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(26, 147, 111, 0.4);
        }

        .ap-btn {
            background: var(--gradient-primary);
            color: white;
            box-shadow: 0 5px 15px rgba(44, 90, 160, 0.3);
        }

        .ap-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(44, 90, 160, 0.4);
        }

        .ramdan-btn {
            margin-left: 300px;
            background: var(--finance-green);
            color: white;
            box-shadow: 0 5px 15px rgba(200, 255, 2, 0.3);
        }

        .ramdan-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(44, 90, 160, 0.4);
        }

        /* Dollar Animation Container */
        .dollar-container {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
            border-radius: 24px;
        }

        .dollar-particle {
            position: absolute;
            font-weight: 900;
            color: var(--dollar-color);
            font-size: 2.2rem;
            opacity: 0;
            text-shadow: 0 0 20px rgba(14, 97, 26, 0.5);
            z-index: -1;
            user-select: none;
        }

        /* Background Dollar Animation */
        .bg-dollars {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }

        .bg-dollar {
            position: absolute;
            color: rgba(3, 56, 16, 0.2);
            font-weight: 900;
            font-size: 2.5rem;
            animation: floatBgDollar 25s linear infinite;
            opacity: 0.3;
        }

        @keyframes floatBgDollar {
            0% {
                transform: translateY(100vh) rotate(0deg) scale(1);
                opacity: 0;
            }

            10% {
                opacity: 0.3;
            }

            90% {
                opacity: 0.3;
            }

            100% {
                transform: translateY(-100px) rotate(360deg) scale(1.2);
                opacity: 0;
            }
        }

        /* Page Footer */
        .page-footer {
            text-align: center;
            padding: 30px 0;
            margin-top: 40px;
            opacity: 0;
            animation: fadeIn 0.8s ease 1.3s forwards;
        }

        .footer-text {
            color: var(--finance-gray);
            font-size: 0.9rem;
        }

        .footer-links {
            display: flex;
            justify-content: center;
            gap: 25px;
            margin-top: 15px;
        }

        .footer-link {
            color: var(--finance-blue);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            transition: var(--transition);
        }

        .footer-link:hover {
            color: var(--finance-green);
            text-decoration: underline;
        }

        /* Responsive Design */
        @media (max-width: 1100px) {
            .modules-grid {
                grid-template-columns: 1fr;
                max-width: 600px;
                margin-left: auto;
                margin-right: auto;
            }
        }

        @media (max-width: 768px) {
            .welcome-page {
                padding: 15px;
            }

            .logo-wrapper {
                width: 100px;
                height: 100px;
            }

            .page-logo {
                width: 70px;
                height: 70px;
            }

            .brand-title {
                font-size: 2.2rem;
            }

            .brand-subtitle {
                font-size: 1.1rem;
            }

            .welcome-title {
                font-size: 2rem;
            }

            .modules-grid {
                gap: 30px;
            }

            .finance-module-card {
                padding: 30px;
            }

            .module-header {
                flex-direction: column;
                text-align: center;
                gap: 20px;
            }

            .module-icon {
                width: 70px;
                height: 70px;
                font-size: 2rem;
            }

            .module-title {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 576px) {
            .modules-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .finance-module-card {
                padding: 25px 20px;
            }

            .brand-title {
                font-size: 1.8rem;
            }

            .welcome-title {
                font-size: 1.6rem;
            }
        }

        /* Loading Animation */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 1;
            transition: opacity 0.5s ease;
        }

        .loading-content {
            text-align: center;
            /* font-size: 40px */
        }

        .loading-logo {
            width: 450px;
            height: 450px;
            margin-bottom: 20px;
            animation: pulse 1.5s ease-in-out infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.1);
            }
        }

        .loading-text {
            color: var(--finance-blue);
            font-size: 1.1rem;
            font-weight: 600;
            font-size: 40px
        }
    </style>
</head>

<body>
    <!-- Loading Screen -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-content">
            <img src="../../assets/images/only sdcouncil.png" alt="Loading Logo" class="loading-logo">
            <div class="loading-text">Initializing SDC Finance System...</div>
        </div>
    </div>

    <!-- Background Dollars -->
    <div class="bg-dollars" id="bgDollars"></div>

    <!-- Welcome Page -->
    <div class="welcome-page">
        <!-- Logo and Brand -->
        <div class="logo-section">
            <div class="logo-container">
                <div class="logo-wrapper">
                    <img src="../../assets/images/only sdcouncil.png" alt="SDC Finance Logo" class="page-logo">
                </div>
            </div>
            <h1 class="brand-title">SDC Finance Software</h1>
            <p class="brand-subtitle">Professional Financial Management System for Modern Businesses</p>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Welcome Message -->
            <div class="welcome-message">
                <h2 class="welcome-title">Welcome to Your Financial Dashboard</h2>
                <p class="welcome-text">
                    Select a module below to manage your financial operations efficiently.
                    Our comprehensive tools help you streamline accounts receivable and payable processes.
                </p>
            </div>

            <!-- Modules Grid -->
            <div class="modules-grid">
                <!-- AR Module -->
                <div class="finance-module-card ar-module" id="arModule">
                    <div class="dollar-container" id="arDollars"></div>

                    <div class="module-header">
                        <div class="module-icon ar-icon">
                            <i class="fas fa-file-invoice-dollar"></i>
                        </div>
                        <div class="module-info">
                            <h3 class="module-title">
                                Accounts Receivable
                                <span class="module-abbr">AR</span>
                            </h3>
                            <p class="module-description">
                                Manage customer invoices, payments, and receivables tracking
                            </p>
                        </div>
                    </div>

                    <div class="module-features">
                        <div class="feature-item ar-feature">
                            <div class="feature-icon">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="feature-text">Invoice Generation & Management</div>
                        </div>
                        <div class="feature-item ar-feature">
                            <div class="feature-icon">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="feature-text">Customer Payment Processing</div>
                        </div>
                        <div class="feature-item ar-feature">
                            <div class="feature-icon">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="feature-text">Aging Reports & Analysis</div>
                        </div>
                        <div class="feature-item ar-feature">
                            <div class="feature-icon">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="feature-text">Client Profile Management</div>
                        </div>
                    </div>

                    <button class="finance-btn ar-btn" id="apBtn" onclick="window.location.href='/finance-erp/modules/dashboard/ar_dashboard.php'">
                        <i class="fas fa-sign-in-alt"></i>
                        Enter Accounts Receivable
                    </button>
                </div>

                <!-- AP Module -->
                <div class="finance-module-card ap-module" id="apModule">
                    <div class="dollar-container" id="apDollars"></div>

                    <div class="module-header">
                        <div class="module-icon ap-icon">
                            <i class="fas fa-hand-holding-usd"></i>
                        </div>
                        <div class="module-info">
                            <h3 class="module-title">
                                Accounts Payable
                                <span class="module-abbr">AP</span>
                            </h3>
                            <p class="module-description">
                                Handle vendor invoices, payments, and expense management
                            </p>
                        </div>
                    </div>

                    <div class="module-features">
                        <div class="feature-item ap-feature">
                            <div class="feature-icon">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="feature-text">Vendor Invoice Processing</div>
                        </div>
                        <div class="feature-item ap-feature">
                            <div class="feature-icon">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="feature-text">Purchase Order Management</div>
                        </div>
                        <div class="feature-item ap-feature">
                            <div class="feature-icon">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="feature-text">Payment Scheduling & Automation</div>
                        </div>
                        <div class="feature-item ap-feature">
                            <div class="feature-icon">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="feature-text">Expense Tracking & Reporting</div>
                        </div>
                    </div>


                    <button class="finance-btn ap-btn" id="apBtn" onclick="window.location.href='/finance-erp/modules/dashboard/ap_dashboard.php'">
                        <i class="fas fa-sign-in-alt"></i>
                        Enter Accounts Payable
                    </button>
                </div>


                <button class="finance-btn ramdan-btn" onclick="window.location.href='/finance-erp/modules/dashboard/ramadan_dashboard.php'">
                    <i class="fas fa-sign-in-alt"></i>
                    Ramadan Donations
                </button>
            </div>


            <!-- Page Footer -->
            <div class="page-footer">
                <div class="footer-text">
                    <p>© 2024 SDC Finance Software. All rights reserved. Version 5.2.1</p>
                    <div class="footer-links">
                        <a href="#" class="footer-link">Privacy Policy</a>
                        <a href="#" class="footer-link">Terms of Service</a>
                        <a href="#" class="footer-link">Support Center</a>
                        <a href="#" class="footer-link">Documentation</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            console.log('SDC Finance Software Initializing...');

            // Hide loading screen
            setTimeout(() => {
                const loadingOverlay = document.getElementById('loadingOverlay');
                loadingOverlay.style.opacity = '0';
                setTimeout(() => {
                    loadingOverlay.style.display = 'none';
                    initializePage();
                }, 500);
            }, 1500);
        });

        function initializePage() {
            // Create background dollars
            createBackgroundDollars();

            // Initialize module interactions
            setupModuleInteractions();

            // Start automatic animations
            startAutomaticAnimations();

            console.log('Page initialized successfully!');
        }

        function createBackgroundDollars() {
            const container = document.getElementById('bgDollars');
            const dollarCount = 50;

            for (let i = 0; i < dollarCount; i++) {
                const dollar = document.createElement('div');
                dollar.className = 'bg-dollar';
                dollar.textContent = '$';

                // Random properties
                const size = 1.5 + Math.random() * 3;
                const left = Math.random() * 100;
                const delay = Math.random() * 20;
                const duration = 15 + Math.random() * 20;
                const opacity = 0.2 + Math.random() * 0.3;

                // Apply styles
                dollar.style.fontSize = `${size}rem`;
                dollar.style.left = `${left}%`;
                dollar.style.animationDelay = `${delay}s`;
                dollar.style.animationDuration = `${duration}s`;
                dollar.style.opacity = `${opacity}`;

                container.appendChild(dollar);
            }
        }

        function setupModuleInteractions() {
            const arModule = document.getElementById('arModule');
            const apModule = document.getElementById('apModule');
            const arBtn = document.getElementById('arBtn');
            const apBtn = document.getElementById('apBtn');

            // AR Module Click
            arBtn.addEventListener('click', function(e) {
                e.preventDefault();
                createDollarAnimation('arDollars', 30);
                showClickFeedback(arModule, '#004731ff');

                setTimeout(() => {
                    console.log('Navigating to AR Dashboard...');
                    // window.location.href = '../dashboard/ar_dashboard.php';
                }, 1500);
            });

            // AP Module Click
            apBtn.addEventListener('click', function(e) {
                e.preventDefault();
                createDollarAnimation('apDollars', 30);
                showClickFeedback(apModule, '#2c5aa0');

                setTimeout(() => {
                    console.log('Navigating to AP Dashboard...');
                    // window.location.href = '../dashboard/ap_dashboard.php';
                }, 1500);
            });

            // Module card clicks
            arModule.addEventListener('click', function(e) {
                if (!e.target.closest('.finance-btn')) {
                    createDollarAnimation('arDollars', 20);
                    showClickFeedback(arModule, '#1a936f');
                }
            });

            apModule.addEventListener('click', function(e) {
                if (!e.target.closest('.finance-btn')) {
                    createDollarAnimation('apDollars', 20);
                    showClickFeedback(apModule, '#2c5aa0');
                }
            });

            // Add hover effects
            const cards = document.querySelectorAll('.finance-module-card');
            const buttons = document.querySelectorAll('.finance-btn');

            cards.forEach(card => {
                card.addEventListener('mouseenter', () => {
                    card.style.transform = 'translateY(-10px)';
                });

                card.addEventListener('mouseleave', () => {
                    card.style.transform = 'translateY(0)';
                });
            });

            buttons.forEach(button => {
                button.addEventListener('mouseenter', () => {
                    button.style.transform = 'translateY(-3px)';
                });

                button.addEventListener('mouseleave', () => {
                    button.style.transform = 'translateY(0)';
                });
            });
        }

        function createDollarAnimation(containerId, count) {
            const container = document.getElementById(containerId);
            const card = container.closest('.finance-module-card');

            // Clear existing animations
            container.innerHTML = '';

            // Create dollar particles
            for (let i = 0; i < count; i++) {
                const dollar = document.createElement('div');
                dollar.className = 'dollar-particle';
                dollar.textContent = '$';

                // Random properties
                const startX = 30 + Math.random() * 40;
                const startY = 85;
                const endX = startX + (Math.random() * 40 - 20);
                const endY = -10;
                const size = 1 + Math.random() * 0.8;
                const rotation = Math.random() * 720;
                const delay = i * 20;
                const duration = 800 + Math.random() * 800;

                // Set initial position
                dollar.style.left = `${startX}%`;
                dollar.style.top = `${startY}%`;
                dollar.style.fontSize = `${2.2 * size}rem`;
                dollar.style.opacity = '0';
                dollar.style.transform = `rotate(0deg) scale(${size})`;

                container.appendChild(dollar);

                // Animate with delay
                setTimeout(() => {
                    dollar.style.opacity = '1';

                    // Create animation
                    const animation = dollar.animate([{
                            transform: `translate(0, 0) rotate(0deg) scale(${size})`,
                            opacity: 1,
                            top: `${startY}%`,
                            left: `${startX}%`
                        },
                        {
                            transform: `translate(${endX - startX}%, ${endY - startY}%) rotate(${rotation}deg) scale(${size * 1.8})`,
                            opacity: 0,
                            top: `${endY}%`,
                            left: `${endX}%`
                        }
                    ], {
                        duration: duration,
                        easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)'
                    });

                    // Remove after animation
                    animation.onfinish = () => {
                        if (dollar.parentNode) {
                            dollar.remove();
                        }
                    };
                }, delay);
            }

            // Add glow effect
            card.style.boxShadow = '0 0 40px rgba(4, 61, 24, 0.4)';
            setTimeout(() => {
                card.style.boxShadow = '';
            }, 1500);
        }

        function showClickFeedback(element, color) {
            element.style.transform = 'translateY(-10px) scale(0.98)';
            element.style.boxShadow = `0 0 40px ${color}60`;

            setTimeout(() => {
                element.style.transform = 'translateY(-10px)';
                setTimeout(() => {
                    element.style.boxShadow = '';
                }, 300);
            }, 300);
        }

        function startAutomaticAnimations() {
            // Random dollar bursts
            setInterval(() => {
                if (Math.random() > 0.7) {
                    const randomContainer = Math.random() > 0.5 ? 'arDollars' : 'apDollars';
                    createDollarAnimation(randomContainer, 10);
                }
            }, 10000);
        }
    </script>
</body>

</html>