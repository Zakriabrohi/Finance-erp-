<?php
ob_start(); // Start output buffering
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

include('../../includes/header.php');
include('../../includes/sidebar_ar.php');

// Handle deletion if ?delete_id= is set
if(isset($_GET['delete_id'])){
    $delete_id = (int)$_GET['delete_id'];
    if($delete_id > 0){
        // Delete items first
        $conn->query("DELETE FROM delivery_challan_items WHERE dc_id = $delete_id");
        // Delete challan
        $conn->query("DELETE FROM delivery_challans WHERE dc_id = $delete_id");
        // Redirect safely after deletion
        header("Location: list_dc.php?msg=deleted");
        exit;
    }
}

// Success messages
$msg = $_GET['msg'] ?? '';
$alert = '';
if($msg == 'added') {
    $alert = "<div class='alert alert-success'>Delivery Challan added successfully!</div>";
} elseif($msg == 'updated') {
    $alert = "<div class='alert alert-success'>Delivery Challan updated successfully!</div>";
} elseif($msg == 'deleted') {
    $alert = "<div class='alert alert-success'>Delivery Challan deleted successfully!</div>";
}

// Fetch delivery challans
$result = $conn->query("SELECT * FROM delivery_challans ORDER BY dc_id DESC");
?>

<style>
.main-content {
    margin-left: 260px;
    margin-top: 70px;
    padding: 20px;
    min-height: calc(100vh - 70px);
    background-color: #f8f9fa;
}
@media (max-width: 768px) {
    .main-content { margin-left:0; margin-top:0; padding:15px; }
}
.table-responsive { margin-top: 20px; }
h2 { font-weight: 600; margin-bottom: 20px; }
</style>

<div class="main-content">
<div class="container-fluid">
    
    <h2>Delivery Challan List</h2>

    <?= $alert ?>

    <div class="table-responsive">
        <table class="table table-bordered table-striped table-hover">
            <thead class="table-dark">
                <tr>
                    <th>S.No</th>
                    <th>Challan No</th>
                    <th>Date</th>
                    <th>PO Number</th>
                    <th>Customer Name</th>
                    <th>Address</th>
                    <th>Contact No</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $i = 1;
            while($row = $result->fetch_assoc()){
                echo "<tr>
                    <td>{$i}</td>
                    <td>{$row['challan_no']}</td>
                    <td>{$row['challan_date']}</td>
                    <td>{$row['po_number']}</td>
                    <td>{$row['customer_name']}</td>
                    <td>{$row['address']}</td>
                    <td>{$row['contact_no']}</td>
                    <td>
                        <a href='view_dc.php?id={$row['dc_id']}' class='btn btn-sm btn-info'>View</a>
                        <a href='edit_dc.php?id={$row['dc_id']}' class='btn btn-sm btn-primary'>Edit</a>
                        <a href='list_dc.php?delete_id={$row['dc_id']}' class='btn btn-sm btn-danger' onclick='return confirm(\"Are you sure you want to delete this challan?\")'>Delete</a>
                    </td>
                </tr>";
                $i++;
            }
            ?>
            </tbody>
        </table>
    </div>
</div>
</div>

<?php
include('../../includes/footer.php');
ob_end_flush(); // Flush output buffer at the end
?>
