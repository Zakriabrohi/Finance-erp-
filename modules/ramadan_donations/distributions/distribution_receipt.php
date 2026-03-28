<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar_ap.php';
$id = $_GET['id'] ?? 0;

$stmt = $conn->prepare("
SELECT d.*, b.beneficiary_name, b.phone, b.address
FROM distributions d
JOIN beneficiaries b ON d.beneficiary_id=b.beneficiary_id
WHERE d.distribution_id=?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$r = $stmt->get_result()->fetch_assoc();
?>

<div class="content-wrapper">
    <div class="container-fluid">

        <!-- ======= RECEIPT DESIGN ======= -->
        <div class="receipt-wrapper">
            <div class="receipt">
                <div class="top">
                    <div class="left">
                        <h4>SDF</h4>
                        <p>Ramadan Donations</p>
                    </div>
                    <div class="center">
                        <div class="title">MONEY RECEIPT</div>
                    </div>
                    <div class="right">
                        <h4>Distribution Receipt</h4>
                        <p>Date: <?= $r['distribution_date']; ?></p>
                    </div>
                </div>

                <div class="body">
                    <div class="row">
                        <div class="col-md-3"> 
                        <div class="label">Received with thanks from</div>
                        </div>
                        <div class="col-md-3"> 
                        <div class="value"><?= $r['beneficiary_name']; ?></div>
                        </div>
                        <div class="col-md-2"> 
                         <div class="label right">Contact No</div>
                        </div>
                        <div class="col-md-3"> 
                        <div class="value"><?= $r['phone'] ?: '-'; ?></div>
                        </div>
                    </div>
                    <br>
                    <div class="row">
                        <div class="col-md-2">
                            <div class="label">By cash / Cheque</div>
                        </div>
                        <div class="col-md-1">
                            <div class="value"><?= $r['distribution_type']; ?></div>
                        </div>

                        <div class="col-md-1">
                            <div class="label right">Bank</div>
                        </div>
                        <div class="col-md-4">
                            <div class="value"><?= $r['bank_name'] ?: '-'; ?></div>
                        </div>

                        <div class="col-md-1">
                            <div class="label right">Date</div>
                        </div>
                        <div class="col-md-2">
                            <div class="value"><?= $r['distribution_date']; ?></div>
                        </div>
                    </div>

                    <br>
                    <div class="row">
                        <div class="label">For the purpose of</div>
                        <div class="value"><?= $r['item_description'] ?: '-'; ?></div>

                        
                    </div>

                    <div class="row amount-row">
                        <div class="label big">Amount</div>
                        <div class="value big">PKR <?= number_format($r['amount'], 2); ?></div>
                    </div>
                </div>

                <div class="footer" >
                    <div class="sign">
                        <p>Received By</p>
                    </div>
                    <div class="sign">
                        <p>Authorized Signature</p>
                    </div>
                </div>
            </div>
        </div>

        <button onclick="window.print()" class="btn btn-primary mt-3">Print</button>
         <a href="/finance-erp/modules/ramadan_donations/distributions/distribution_list.php"><button class="btn btn-primary mt-3"> back </button></a>

    </div>
</div>

<style>
    /* ======= Receipt Style ======= */
    .receipt-wrapper {
        padding: 30px 0;
        display: flex;
        justify-content: center;
    }

    .grid-row {
        display: grid;
        grid-template-columns: 180px 1fr 120px 1fr 120px 1fr;
        column-gap: 10px;
        align-items: center;
    }
.grid-row {
    display: grid;
    grid-template-columns: 180px 1fr 120px 1fr 120px 1fr;
    column-gap: 10px;
    align-items: center;
}

    .receipt {
        width: 850px;
        background: #f7f7e8;
        border: 1px solid #dcd9c7;
        box-shadow: 0 15px 25px rgba(0, 0, 0, 0.1);
        padding: 25px;
        position: relative;
    }

    .top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .left h4,
    .right h4 {
        color: #2a7f3c;
        margin: 0;
    }

    .left p,
    .right p {
        margin: 0;
        font-size: 12px;
        color: #666;
    }

    .center {
        text-align: center;
        flex: 1;
    }

    .title {
        display: inline-block;
        padding: 10px 20px;
        border: 2px solid #2a7f3c;
        border-radius: 5px;
        color: #2a7f3c;
        font-weight: 700;
        font-size: 18px;
    }

    .body {
        margin-top: 10px;
    }

    .row {
        display: flex;
        align-items: center;
        margin: 10px 0;
    }

    .label {
        width: 220px;
        color: #444;
        font-weight: 600;
    }

    .value {
        flex: 1;
        border-bottom: 1px solid #cfcfcf;
        padding: 5px 0;
    }

    .right {
        margin-left: 20px;
    }

    .amount-row {
        margin-top: 25px;
    }

    .big {
        font-size: 20px;
        font-weight: 700;
        color: #2a7f3c;
    }

    .footer {
        margin-top: 30px;
        display: flex;
        justify-content: space-between;
    }

    .sign {
        width: 30%;
        text-align: center;
        border-top: 1px solid #777;
        padding-top: 10px;
        color: #444;
    }
</style>