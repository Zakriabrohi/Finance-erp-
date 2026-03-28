<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

include('../../includes/header.php');
include('../../includes/sidebar_ar.php');

$dc_id = (int)($_GET['id'] ?? 0);
if($dc_id <= 0){
    die("Invalid ID");
}

// Fetch delivery challan
$dc_result = $conn->query("SELECT * FROM delivery_challans WHERE dc_id = $dc_id");
if($dc_result->num_rows == 0){
    die("Delivery Challan not found");
}
$dc = $dc_result->fetch_assoc();

// Fetch items
$items_result = $conn->query("SELECT * FROM delivery_challan_items WHERE dc_id = $dc_id");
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
.challan-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}
.challan-header img {
    max-height: 100px; /* Increased logo height */
    width: auto;
}
.challan-table th, .challan-table td { vertical-align: middle !important; }
ul { padding-left: 20px; }
@media print {
    .btn-print, .sidebar, .header { display: none !important; }
    .main-content { margin:0; padding:0; }
}
</style>

<div class="main-content">
    <div class="container-fluid">

        <!-- Header with Large Logo -->
        <div class="challan-header">
            <div>
                <img src="../../assets/images/logo of foundation second option circle-02.png" alt="Company Logo">
            </div>
            <div>
                <h2>Delivery Challan</h2>
            </div>
            <div>
                <button onclick="window.print()" class="btn btn-primary btn-print">Print</button>
            </div>
        </div>

        <!-- Customer & Challan Info -->
        <div class="row mb-3">
            <div class="col-md-6">
                <strong>Challan No:</strong> <?= $dc['challan_no'] ?><br>
                <strong>Date:</strong> <?= $dc['challan_date'] ?><br>
                <strong>PO Number:</strong> <?= $dc['po_number'] ?>
            </div>
            <div class="col-md-6">
                <strong>Customer Name:</strong> <?= $dc['customer_name'] ?><br>
                <strong>Address:</strong> <?= $dc['address'] ?><br>
                <strong>Contact No:</strong> <?= $dc['contact_no'] ?>
            </div>
        </div>

        <!-- Items Table -->
        <table class="table table-bordered table-striped challan-table">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Item Description</th>
                    <th>Quantity</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if($items_result->num_rows > 0){
                    $i=1;
                    $total_qty = 0;
                    while($item = $items_result->fetch_assoc()){
                        echo "<tr>
                            <td>".$i++."</td>
                            <td>".$item['item_description']."</td>
                            <td>".$item['quantity']."</td>
                        </tr>";
                        $total_qty += $item['quantity'];
                    }
                    echo "<tr>
                        <th colspan='2' class='text-end'>Total Quantity</th>
                        <th>$total_qty</th>
                    </tr>";
                } else {
                    echo "<tr><td colspan='3' class='text-center'>No items found</td></tr>";
                }
                ?>
            </tbody>
        </table>

        <!-- Terms & Conditions -->
        <div class="row mt-4">
            <div class="col-md-12">
                <h5>Terms & Conditions</h5>
                <ul>
                    <li><strong>Payment Terms:</strong> Payment due within 30 days of delivery.</li>
                    <li><strong>Delivery Terms:</strong> Goods are delivered at client’s site as per PO.</li>
                    <li><strong>Return / Replacement Policy:</strong> Damaged items must be reported within 7 days.</li>
                    <li><strong>Changes / Modifications Terms:</strong> Any changes in order must be communicated within 48 hours before delivery. Additional charges may apply.</li>
                    <li><strong>Liability:</strong> Company is not responsible for delays due to unforeseen circumstances.</li>
                    <li><strong>Taxes & Charges:</strong> All applicable taxes included as per government rules.</li>
                    <li><strong>Inspection:</strong> Goods should be inspected on delivery and acceptance noted.</li>
                </ul>
            </div>
        </div>

        <!-- Signature Section -->
        <div class="row mt-5">
            <div class="col-md-4 text-center">
                <hr>
                <strong>Prepared By</strong>
            </div>
            <div class="col-md-4 text-center">
                <hr>
                <strong>Checked By</strong>
            </div>
            <div class="col-md-4 text-center">
                <hr>
                <strong>Received By (Customer)</strong>
            </div>
        </div>

    </div>
</div>

<?php include('../../includes/footer.php'); ?>
