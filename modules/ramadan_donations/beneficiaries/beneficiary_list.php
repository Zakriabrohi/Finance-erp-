<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar_ap.php';

$result = $conn->query("SELECT * FROM beneficiaries ORDER BY beneficiary_id DESC");
?>

<div class="content-wrapper">
<div class="container-fluid">
    <h4 class="mb-4">👥 Beneficiaries</h4>

    <a href="add_beneficiary.php" class="btn btn-success mb-3">➕ Add Beneficiary</a>

    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Phone</th>
                <th>Category</th>
                <th>Status</th>
                <th width="260">Action</th>
            </tr>
        </thead>
        <tbody>
        <?php while($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $row['beneficiary_code']; ?></td>
                <td><?= $row['beneficiary_name']; ?></td>
                <td><?= $row['phone']; ?></td>
                <td><?= $row['category']; ?></td>
                <td>
                    <?= $row['status'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Inactive</span>'; ?>
                </td>
                <td>
                    <a href="view_beneficiary.php?id=<?= $row['beneficiary_id']; ?>" class="btn btn-info btn-sm">View</a>
                    <a href="beneficiary_ledger.php?id=<?= $row['beneficiary_id']; ?>" class="btn btn-primary btn-sm">Ledger</a>
                    <a href="edit_beneficiary.php?id=<?= $row['beneficiary_id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
