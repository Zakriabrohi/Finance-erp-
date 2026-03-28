<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar_ap.php';

$id = $_GET['id'] ?? 0;

$stmt = $conn->prepare("
SELECT d.*, b.beneficiary_name
FROM distributions d
JOIN beneficiaries b ON d.beneficiary_id=b.beneficiary_id
WHERE d.distribution_id=?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
?>

<div class="content-wrapper">
<div class="container-fluid">
<h4 class="mb-4">📄 Distribution Details</h4>

<table class="table table-bordered">
<tr><th>Date</th><td><?= $data['distribution_date']; ?></td></tr>
<tr><th>Beneficiary</th><td><?= $data['beneficiary_name']; ?></td></tr>
<tr><th>Type</th><td><?= $data['distribution_type']; ?></td></tr>
<tr><th>Amount</th><td><?= number_format($data['amount'],2); ?></td></tr>
<tr><th>Bank</th><td><?= $data['bank_name'] ?? '-'; ?></td></tr>
<tr><th>Cheque</th><td><?= $data['cheque_no'] ?? '-'; ?></td></tr>
<tr><th>Item</th><td><?= $data['item_description'] ?? '-'; ?></td></tr>
<tr><th>Remarks</th><td><?= $data['remarks']; ?></td></tr>
</table>

<a href="distribution_list.php" class="btn btn-secondary">Back</a>
</div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
