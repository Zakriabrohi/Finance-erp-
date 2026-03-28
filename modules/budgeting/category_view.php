<?php
require_once "../../config/config.php";

if (!isset($_GET['category'])) {
    echo "No category selected.";
    exit;
}

$category = mysqli_real_escape_string($conn, $_GET['category']);

// 1️⃣ Get all POs for this category
$po_sql = "SELECT po.po_id, po.po_number, po.po_date, po.total_estimate, s.supplier_name
           FROM purchase_orders po
           LEFT JOIN suppliers s ON s.supplier_id = po.supplier_id
           WHERE po.category = '$category'
           ORDER BY po.po_date ASC";

$po_result = mysqli_query($conn, $po_sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Category Details - <?= htmlspecialchars($category) ?></title>
    <style>
        table { width:100%; border-collapse: collapse; }
        th, td { border:1px solid #333; padding:5px; text-align:center; }
        th { background:#eee; }
    </style>
</head>
<body>

<h2>Category: <?= htmlspecialchars($category) ?></h2>

<table>
    <tr>
        <th>PO Number</th>
        <th>Supplier</th>
        <th>PO Date</th>
        <th>PO Amount</th>
        <th>Payments</th>
        <th>Taxes</th>
    </tr>

<?php
if(mysqli_num_rows($po_result) > 0){
    while($po = mysqli_fetch_assoc($po_result)){
        // Get payments for this PO
        $pv_sql = "SELECT payment_date, payment_method, amount 
                   FROM payment_vouchers 
                   WHERE po_id = {$po['po_id']}";
        $pv_res = mysqli_query($conn, $pv_sql);
        $payments = [];
        while($pv = mysqli_fetch_assoc($pv_res)){
            $payments[] = $pv['payment_date']." / ".$pv['payment_method']." / ".number_format($pv['amount'],2);
        }
        $payments_str = $payments ? implode("<br>", $payments) : "-";

        // Get tax for this PO
        $tax_sql = "SELECT tax_amount, tax_rate 
                    FROM tax_records 
                    WHERE related_module='Voucher' 
                    AND reference_id IN (SELECT voucher_id FROM payment_vouchers WHERE po_id={$po['po_id']})";
        $tax_res = mysqli_query($conn, $tax_sql);
        $taxes = [];
        while($tr = mysqli_fetch_assoc($tax_res)){
            $taxes[] = number_format($tr['tax_amount'],2)." / ".$tr['tax_rate']."%";
        }
        $tax_str = $taxes ? implode("<br>", $taxes) : "0";

        echo "<tr>
            <td>{$po['po_number']}</td>
            <td>{$po['supplier_name']}</td>
            <td>{$po['po_date']}</td>
            <td>".number_format($po['total_estimate'],2)."</td>
            <td>{$payments_str}</td>
            <td>{$tax_str}</td>
        </tr>";
    }
}else{
    echo "<tr><td colspan='6'>No Records Found</td></tr>";
}
?>
</table>

</body>
</html>
