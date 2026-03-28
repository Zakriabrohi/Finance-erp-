<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar_ap.php';

$data = $conn->query("
    SELECT d.*, b.beneficiary_name
    FROM distributions d
    JOIN beneficiaries b ON d.beneficiary_id=b.beneficiary_id
    ORDER BY d.distribution_id DESC
");
?>

<div class="content-wrapper">
    <div class="container-fluid">
        <h4 class="mb-4">📋 Distribution List</h4>

        <a href="add_distribution.php" class="btn btn-success mb-3">➕ Add Distribution</a>

        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Date</th>
                    <th>Beneficiary</th>
                    <th>Type</th>
                    <th>Amount</th>
                    <th width="220">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($r = $data->fetch_assoc()): ?>
                    <tr>
                        <td><?= $r['distribution_date']; ?></td>
                        <td><?= $r['beneficiary_name']; ?></td>
                        <td><?= $r['distribution_type']; ?></td>
                        <td><?= number_format($r['amount'], 2); ?></td>
                        <td>
                            <a href="view_distribution.php?id=<?= $r['distribution_id']; ?>" class="btn btn-info btn-sm">View</a>
                            <a href="distribution_receipt.php?id=<?= $r['distribution_id']; ?>" class="btn btn-primary btn-sm">Receipt</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>