<?php
if(session_status() == PHP_SESSION_NONE){
    session_start();
}

// Check if user is logged in
if(!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])){
    header("Location: /finance-erp/login.php");
    exit();
}

// Define role variables
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$username = $_SESSION['username'] ?? '';
$full_name = $_SESSION['full_name'] ?? '';

// Function to check access
function has_access($allowed_roles = []){
    global $user_role;
    return in_array($user_role, $allowed_roles);
}
