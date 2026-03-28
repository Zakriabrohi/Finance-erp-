<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

// Include header & sidebar
include('../../includes/header.php');
include('../../includes/sidebar_ap.php');

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    die("Invalid Requisition ID");
}

// Fetch requisition details
$result = $conn->query("SELECT * FROM work_requisitions WHERE id=$id");
$items = [];
$department_name = $requisitioner_name = $request_date = $need_date = "";
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
        $department_name = $row['department_name'];
        $requisitioner_name = $row['requisitioner_name'];
        $request_date = $row['request_date'];
        $need_date = $row['need_date'];
        $Justification_for_purchase = $row['Justification_for_purchase'];
        $special_instructions = $row['special_instructions'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>View Work Requisition</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .table-bordered th,
        .table-bordered td {
            border: 1px solid black !important;
        }

        .signature-box {
            border-top: 1px solid black;
            text-align: center;
            padding-top: 5px;
            height: 60px;
        }

        .justification,
        .instructions {
            border: 1px solid black;
            min-height: 50px;
            padding: 5px;
            margin-bottom: 10px;
        }

        .challan-header img {
            max-height: 100px;
            width: auto;
        }
        .print-btn {
    background:#007bff; color:white; border:none;
    padding:8px 20px; border-radius:6px;
}

.btn-back {
    background:#6c757d; color:white;
    padding:6px 15px; border-radius:5px;
    text-decoration:none;
}

@media print {
    .sidebar, .top-header, .footer, .print-btn, .btn-back {
        display:none !important;
    }
    body { background:#fff; }
    .invoice-wrapper { box-shadow:none; margin:0; padding:0; }
}
    </style>
</head>

<body>
    <div class="content-wrapper">
        <div class="main-content">   
  
            <div class="challan-header">
                <div>
                 <div style="display:flex; justify-content:space-between; align-items:center;">
    <img src="../../assets/images/logo of foundation second option circle-02.png" alt="Company Logo">

    <div>
        <a href="list_requisition.php" class="btn-back">← Back</a>
        <button class="print-btn" onclick="window.print()">🖨 Print</button>
    </div>
</div>


                     <h4><strong>PURCHASE / WORK REQUISITION</strong></h4>
                </div>
                
            </div>
            <div class="text-center mb-3">
            </div>

            <table class="table table-bordered">
                <tr>
                    <td><strong>Department Name:</strong> <?= $department_name ?></td>
                    <td><strong>Requisition No:</strong> PR<?= str_pad($id, 4, '0', STR_PAD_LEFT) ?></td>
                </tr>
                <tr>
                    <td><strong>Requisitioner Name:</strong> <?= $requisitioner_name ?></td>
                    <td>
                        <strong>Request Date:</strong> <?= $request_date ?><br>
                        <strong>Need Date:</strong> <?= $need_date ?>
                    </td>
                </tr>
            </table>

            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Item No</th>
                        <th>Quantity</th>
                        <th>Item</th>
                        <th>Item Description (Cat#, Color, Size)</th>
                        <th>Unit Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $grand_total = 0;
                    foreach ($items as $item) {
                        $total = $item['quantity'] * $item['price'];
                        $grand_total += $total;
                        echo "<tr>
                    <td>{$item['item_no']}</td>
                    <td>{$item['quantity']}</td>
                    <td>{$item['item_name']}</td>
                    <td>{$item['item_description']}</td>
                    <td>" . number_format($item['price'], 2) . "</td>
                    <td>" . number_format($total, 2) . "</td>
                </tr>";
                    }
                    ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="5" class="text-end">Total</th>
                        <th><?= number_format($grand_total, 2) ?></th>
                    </tr>
                </tfoot>
            </table>
            <td>
                <div class="justification"><strong>Justification for Purchase: </strong> <?= $Justification_for_purchase  ?> </div>
                <div class="instructions"><strong>Special Instructions:</strong><?= $special_instructions ?> </div>
            </td>
            <div class="row text-center mt-5">
                <div class="col-md-3 signature-box">Requisitioner Signature</div>
                <div class="col-md-3 signature-box">Admin Head</div>
                <div class="col-md-3 signature-box">Chief Executive Officer</div>
                <div class="col-md-3 signature-box">Head of Finance</div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>