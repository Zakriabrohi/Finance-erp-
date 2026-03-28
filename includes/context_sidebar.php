<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$context = $_SESSION['finance_context'] ?? 'AP'; // default AP

if ($context === 'AR') {
    include $_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/sidebar_ar.php';
} else {
    include $_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/sidebar_ap.php';
}

