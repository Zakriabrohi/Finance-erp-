<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/ramadan_sidebar.php';

$id = $_GET['id'] ?? 0;

if ($id == 0) {
    header("Location: donation_list.php");
    exit;
}

// Get donation + donor data
$sql = "SELECT d.*, donors.donor_name, donors.phone, donors.email, donors.address
        FROM donations d
        LEFT JOIN donors ON donors.donor_id = d.donor_id
        WHERE d.donation_id = ?";

$stmt = $conn->prepare($sql);

// DEBUG: SHOW ERROR IF PREPARE FAILS
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$donation = $result->fetch_assoc();

if (!$donation) {
    header("Location: donation_list.php");
    exit;
}

// AUTO GENERATE RECEIPT NUMBER
$receiptNo = 'DR' . str_pad($donation['donation_id'], 4, '0', STR_PAD_LEFT);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Donation Receipt</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }

        .receipt-title {
            text-align: center;
            font-size: 28px;
            font-weight: bold;
            color: #556B2F;
            margin-bottom: 20px;
        }

        .header-section {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .header-left {
            font-size: 14px;
            line-height: 1.4;
        }

        .header-right {
            text-align: right;
            font-size: 14px;
            line-height: 1.4;
        }

        .line-green {
            border-top: 3px solid #a3b87d;
            margin-top: 10px;
            margin-bottom: 25px;
        }

        .donor-box {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }

        .donor-label {
            background: #7b8b4a;
            color: white;
            padding: 5px 12px;
            font-weight: bold;
            margin-right: 10px;
        }

        .donor-name {
            border-bottom: 1px solid #000;
            padding: 2px 0;
            width: 300px;
        }

        .description-title {
            background: #d7e5c6;
            padding: 10px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .lines {
            border-bottom: 1px solid #000;
            height: 18px;
            margin-bottom: 8px;
        }

        .bottom-section {
            display: flex;
            justify-content: space-between;
            margin-top: 25px;
        }

        .total-box {
            border: 1px solid #000;
            width: 350px;
            display: flex;
        }

        .total-left {
            background: #d7e5c6;
            padding: 12px;
            width: 60%;
            font-weight: bold;
        }

        .total-right {
            padding: 12px;
            width: 40%;
        }

        .signature {
            margin-top: 20px;
            font-size: 14px;
        }

        .signature-line {
            width: 250px;
            border-bottom: 1px solid #000;
            margin-top: 5px;
        }

        .thanks {
            margin-top: 40px;
            text-align: center;
            background: #e6e6e0;
            padding: 12px;
            font-weight: bold;
        }

        .logo {
            font-size: 60px;
            font-family: 'Arial';
            color: #2b6ab8;
            font-weight: bold;
            margin-top: 10px;
        }
        .logo span {
            color: #f5c400;
        }

        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
<div class="content-wrapper">

<div class="no-print" style="text-align:right; margin-bottom:10px;">
    <button onclick="downloadPDF();" style="padding:8px 15px; font-size:14px; background-color: #556B2F; color: white; border: none; cursor: pointer; border-radius: 4px; margin-right: 5px;">Download PDF</button>
    <button onclick="window.print();" style="padding:8px 15px; font-size:14px; cursor: pointer;">Print Receipt</button>
</div>

<div id="receipt-content">
<div class="receipt-title">Donation Receipt</div>

<div class="header-section">
    <div class="header-left">
        <b>Donor Details</b><br>
        <b>Name:</b> <?= htmlspecialchars($donation['donor_name']) ?><br>
        <b>Address:</b> <?= nl2br(htmlspecialchars($donation['address'])) ?><br>
        <b>Phone:</b> <?= htmlspecialchars($donation['phone']) ?><br>
        <b>Email:</b> <?= htmlspecialchars($donation['email']) ?><br>
        <b>Donation Amount:</b> <?= number_format($donation['amount'], 2) ?><br>
    </div>

    <div class="header-right">
        <b>Date:</b> <?= date("F d, Y", strtotime($donation['donation_date'])) ?><br>
        <b>Receipt#:</b> <?= $receiptNo ?><br>
        <b>Donation Type:</b> <?= $donation['donation_type'] ?>
    </div>
</div>

<div class="line-green"></div>

<div class="donor-box">
    <div class="donor-label">Donor:</div>
    <div class="donor-name"><?= htmlspecialchars($donation['donor_name']) ?></div>
</div>

<?php if ($donation['donation_type'] == 'Bank'): ?>
    <div style="margin-bottom:15px;">
        <b>Bank Details:</b><br>
        Bank Name: <?= htmlspecialchars($donation['bank_name']) ?><br>
        Cheque No: <?= htmlspecialchars($donation['cheque_no']) ?><br>
    </div>
<?php endif; ?>

<div class="description-title">Description</div>

<?php for ($i = 0; $i < 10; $i++): ?>
    <div class="lines"></div>
<?php endfor; ?>

<div class="bottom-section">
    <div class="total-box">
        <div class="total-left">
            Total Amount Received<br>
            Received By
        </div>
        <div class="total-right">
            <?= number_format($donation['amount'], 2) ?>
        </div>
    </div>

    <div class="logo"> 
        <img src="../../../assets/images/SDF.png" alt="" class="page-logo" width="140px" height="130px" style="margin:20px ;">
    </div>
</div>

<div class="signature">
    Authorized Signature
    <div class="signature-line"></div>
</div>

<div class="thanks">
    THANK you for your generosity
</div>
</div>
</div>

<script>
    function downloadPDF() {
        const element = document.getElementById('receipt-content');
        const options = {
            margin:       10,
            filename:     'Donation_Receipt_<?= $receiptNo ?>.pdf',
            image:        { type: 'jpeg', quality: 0.98 },
            html2canvas:  { scale: 2 },
            jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
        };
        html2pdf().set(options).from(element).save();
    }
</script>

</body>
</html>