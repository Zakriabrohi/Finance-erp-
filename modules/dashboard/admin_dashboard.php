<?php
 

session_start();

// If user is not logged in, redirect to login page
if(!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])){
    header("Location: /finance-erp/login.php");
    exit();
}

// Redirect user based on role
switch($_SESSION['user_role']){
    case 'Admin':
        header("Location: /finance-erp/modules/dashboard/select_module.php");
        break;
    case 'Accountant':
        header("Location: /finance-erp/modules/dashboard/accountant_dashboard.php");
        break;
    case 'Auditor':
        header("Location: /finance-erp/modules/dashboard/auditor_dashboard.php");
        break;
    case 'Client':
        header("Location: /finance-erp/modules/dashboard/client_dashboard.php");
        break;
    default:
        // Unknown role, logout for safety
        session_unset();
        session_destroy();
        header("Location: /finance-erp/login.php");
        break;
}
exit();
?>
<?php include('../../includes/footer.php'); ?>
