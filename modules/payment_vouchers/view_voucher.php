<?php
ob_start();
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) die("Invalid Voucher ID");

/*
|--------------------------------------------------------------------------
| Fetch Voucher + Supplier + PO TOTAL
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT 
        v.*,
        s.supplier_name,
        p.po_number,
        p.total_estimate
    FROM payment_vouchers v
    LEFT JOIN suppliers s ON v.supplier_id = s.supplier_id
    LEFT JOIN purchase_orders p ON v.po_id = p.po_id
    WHERE v.voucher_id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$voucher = $result->fetch_assoc();
$stmt->close();

if (!$voucher) die("Voucher not found");

/*
|--------------------------------------------------------------------------
| Values
|--------------------------------------------------------------------------
*/
$voucher_number = htmlspecialchars($voucher['voucher_number']);
$payment_date   = htmlspecialchars($voucher['payment_date']);
$status         = htmlspecialchars($voucher['status']);
$supplier_name  = htmlspecialchars($voucher['supplier_name']);
$po_number      = htmlspecialchars($voucher['po_number']);
$description    = htmlspecialchars($voucher['description']);
$bank_name      = htmlspecialchars($voucher['Bank_name']);
$check_no       = htmlspecialchars($voucher['chack_no']);

/* 🔥 CORE LOGIC */
$total_amount   = (float)$voucher['total_estimate'];     // FROM PO
$paid_amount    = (float)($voucher['paid_amount'] ?? 0); // FROM VOUCHER
$remaining      = max($total_amount - $paid_amount, 0);

/*
|--------------------------------------------------------------------------
| Number to Words (NO intl extension)
|--------------------------------------------------------------------------
*/
function numberToWords($num)
{
    $ones = [
        0 => "Zero",
        1 => "One",
        2 => "Two",
        3 => "Three",
        4 => "Four",
        5 => "Five",
        6 => "Six",
        7 => "Seven",
        8 => "Eight",
        9 => "Nine",
        10 => "Ten",
        11 => "Eleven",
        12 => "Twelve",
        13 => "Thirteen",
        14 => "Fourteen",
        15 => "Fifteen",
        16 => "Sixteen",
        17 => "Seventeen",
        18 => "Eighteen",
        19 => "Nineteen"
    ];
    $tens = [20 => "Twenty", 30 => "Thirty", 40 => "Forty", 50 => "Fifty", 60 => "Sixty", 70 => "Seventy", 80 => "Eighty", 90 => "Ninety"];

    if ($num < 20) return $ones[$num];
    if ($num < 100) return $tens[floor($num / 10) * 10] . ($num % 10 ? " " . $ones[$num % 10] : "");
    if ($num < 1000) return $ones[floor($num / 100)] . " Hundred" . ($num % 100 ? " " . numberToWords($num % 100) : "");
    if ($num < 1000000) return numberToWords(floor($num / 1000)) . " Thousand" . ($num % 1000 ? " " . numberToWords($num % 1000) : "");
    return (string)$num;
}

/* Header & Sidebar */
require_once '../../includes/header.php';
require_once '../../includes/sidebar_ap.php';
?>

<div class="content-wrapper">

    <div class="voucher-container bg-white p-4 rounded shadow-sm" style="max-width:1100px;margin:auto;">

        <!-- Header -->
        <div class="d-flex justify-content-between mb-3">
            <div>
                <h4 class="fw-bold">Payment Voucher</h4>
                <small>Voucher #: <b><?= $voucher_number ?></b> | Date: <b><?= $payment_date ?></b></small>
            </div>
            <div>
                <span class="badge bg-success fs-6 px-3 py-2"><?= $status ?></span>
            </div>

        </div>

        <hr>

        <!-- Details -->
        <div class="mb-3">
            <p><b>Supplier:</b> <?= $supplier_name ?></p>
            <p><b>PO Number:</b> <?= $po_number ?></p>
            <p><b>Description:</b> <?= $description ?></p>
            <p><b>Bank Name:</b> <?= $bank_name ?: '-' ?></p>
            <p><b>Check No:</b> <?= $check_no ?: '-' ?></p>
        </div>

        <!-- Table -->
        <table class="table table-bordered">
            <thead class="table-light">
                <tr>
                    <th>S.No</th>
                    <th>Bill No</th>
                    <th>Bill Date</th>
                    <th>Description</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td><?= $po_number ?></td>
                    <td><?= $payment_date ?></td>
                    <td><?= $description ?></td>
                    <td class="text-end"><?= number_format($paid_amount, 2) ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Summary -->
        <div class="mt-3">
            <p><b>Total Amount (PO):</b> <?= number_format($total_amount, 2) ?></p>
            <p><b>Paid Amount:</b> <?= number_format($paid_amount, 2) ?></p>
            <p class="text-danger fw-bold"><b>Remaining Amount:</b> <?= number_format($remaining, 2) ?></p>
        </div>

        <p><b>Amount (in words):</b> <?= numberToWords((int)$total_amount) ?> Only</p>

        <!-- Sign -->
        <div class="row mt-4">
            <div class="col text-center border-top pt-2">Prepared By</div>
            <div class="col text-center border-top pt-2">Approved By</div>
        </div>

        <!-- Buttons -->
        <div class="mt-4">
            <a href="list_vouchers.php" class="btn btn-secondary">Back</a>
            <button onclick="window.print()" class="btn btn-primary">Print</button>
        </div>

    </div>
</div>

<?php require_once '../../includes/footer.php';
ob_end_flush(); ?>