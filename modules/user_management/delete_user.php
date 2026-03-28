<?php
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/auth_check.php');
if($user_role != 'Admin'){ die("Access Denied"); }

include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/config/config.php');

if(!isset($_GET['id'])){ header("Location: list_users.php"); exit(); }
$user_id = intval($_GET['id']);

$stmt = $conn->prepare("DELETE FROM users WHERE user_id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->close();

header("Location: list_users.php?success=3");
exit();
