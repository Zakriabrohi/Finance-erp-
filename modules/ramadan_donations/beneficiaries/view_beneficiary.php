<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar_ap.php';

$id = $_GET['id'] ?? 0;

$stmt = $conn->prepare("SELECT * FROM beneficiaries WHERE beneficiary_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    echo "<div class='alert alert-danger'>Beneficiary not found</div>";
    exit;
}
?>

<div class="content-wrapper">
<div class="container-fluid">
    <h4 class="mb-4">👤 Beneficiary Details</h4>

    <table class="table table-bordered">
        <tr><th>Code</th><td><?= $data['beneficiary_code']; ?></td></tr>
        <tr><th>Name</th><td><?= $data['beneficiary_name']; ?></td></tr>
        <tr><th>Phone</th><td><?= $data['phone']; ?></td></tr>
        <tr><th>CNIC</th><td><?= $data['cnic']; ?></td></tr>
        <tr><th>Category</th><td><?= $data['category']; ?></td></tr>
        <tr><th>Address</th><td><?= $data['address']; ?></td></tr>
        <tr><th>Status</th><td><?= $data['status'] ? 'Active' : 'Inactive'; ?></td></tr>
        <tr><th>Created At</th><td><?= $data['created_at']; ?></td></tr>
    </table>

    <a href="beneficiary_list.php" class="btn btn-secondary">← Back</a>
</div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
