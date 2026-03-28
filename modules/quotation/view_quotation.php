<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';


if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['context'])) {
    $_SESSION['finance_context'] = $_GET['context'];
}
 
if (!isset($_GET['id'])) {
    die("Invalid quotation ID");
}

$id = $_GET['id'];

// Fetch main quotation
$sql = $conn->prepare("SELECT * FROM quotations WHERE id = ?");
$sql->bind_param("i", $id);
$sql->execute();
$quotation = $sql->get_result()->fetch_assoc();

if (!$quotation) {
    die("Quotation not found");
}

// Fetch quotation items
$items_query = $conn->prepare("SELECT * FROM quotation_items WHERE quotation_id = ?");
$items_query->bind_param("i", $id);
$items_query->execute();
$items = $items_query->get_result();
?>

<?php
require '../../includes/header.php';
require '../../includes/sidebar_ar.php';
include '../../includes/context_sidebar.php';

?>

<div class="content-wrapper" style="margin-left:240px; padding:25px;">

    <div class="card shadow p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="mb-0">Quotation Details</h2>
            <div>
                <button onclick="window.print()" class="btn btn-secondary">Print</button>
                <a href="list_quotation.php" class="btn btn-primary">Back</a>
            </div>
        </div>

        <hr>

        <!-- QUOTATION INFO -->
        <div class="row mb-4">
            <div class="col-md-4">
                <h5 class="text-muted">Quotation No:</h5>
                <p><?= $quotation['quotation_number'] ?></p>
            </div>

            <div class="col-md-4">
                <h5 class="text-muted">Client Name:</h5>
                <p><?= $quotation['client_name'] ?></p>
            </div>

            <div class="col-md-4">
                <h5 class="text-muted">Quotation Date:</h5>
                <p><?= $quotation['quotation_date'] ?></p>
            </div>

            <div class="col-md-4">
                <h5 class="text-muted"> Phone:</h5>
                <p><?= $quotation['phone'] ?></p>
            </div>

            <div class="col-md-4">
                <h5 class="text-muted"> Address :</h5>
                <p><?= $quotation['address'] ?></p>
            </div>
        </div>

        <!-- LINE ITEMS -->
        <h4 class="mt-4">Items</h4>
        <table class="table table-bordered mt-2">
            <thead class="table-light">
                <tr>
                    <th>Description</th>
                    <th width="120">Qty</th>
                    <th width="150">Rate</th>
                    <th width="150">Amount</th>
                </tr>
            </thead>

            <tbody>
                <?php
                $subtotal = 0;
                while ($item = $items->fetch_assoc()) {
                    $subtotal += $item['subtotal'];
                ?>
                    <tr>
                        <td><?= $item['description'] ?></td>
                        <td><?= $item['qty'] ?></td>
                        <td><?= number_format($item['rate'], 2) ?></td>
                        <td><?= number_format($item['subtotal'], 2) ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <!-- TOTAL SECTION -->
        <div class="row justify-content-end mt-4">
            <div class="col-md-4">

                <div class="d-flex justify-content-between mb-2">
                    <strong>Subtotal:</strong>
                    <span><?= number_format($subtotal, 2) ?></span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <strong>Tax (<?= $quotation['tax'] ?>%):</strong>
                    <span>
                        <?= number_format(($subtotal * $quotation['tax'] / 100), 2) ?>
                    </span>
                </div>

                <hr>

                <div class="d-flex justify-content-between">
                    <strong>Total:</strong>
                    <strong><?= number_format($quotation['total'], 2) ?></strong>
                </div>

            </div>
        </div>

    </div>

</div>

<?php require '../../includes/footer.php'; ?>