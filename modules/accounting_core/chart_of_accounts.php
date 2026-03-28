<?php
require_once '../../includes/auth_check.php';
require_once '../../config/config.php';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';

/* =========================
   FETCH ALL ACCOUNTS WITH PARENT NAMES
========================= */
$sql = "
    SELECT 
        a.account_id,
        a.account_code,
        a.account_name,
        a.account_type,
        a.parent_account,
        a.is_active,
        p.account_name AS parent_name
    FROM chart_of_accounts a
    LEFT JOIN chart_of_accounts p 
        ON a.parent_account = p.account_id
    ORDER BY a.account_code ASC
";

$result  = $conn->query($sql);
$accounts = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>

<div class="content-wrapper" style="margin-left:240px; padding:25px; font-family:Arial, sans-serif;">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Chart of Accounts</h2>
        <a href="add_account.php" class="btn btn-success">+ Add Account</a>
    </div>

    <div class="alert alert-info small">
        <strong>Standard Account Codes:</strong>
        <br>
        1000–1999 = Assets | 2000–2999 = Liabilities |
        3000–3999 = Equity | 4000–4999 = Income |
        5000–5999 = Expenses
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle text-center mb-0">
                <thead class="table-primary">
                    <tr>
                        <th>Account Code</th>
                        <th>Account Name</th>
                        <th>Type</th>
                        <th>Parent Account</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($accounts)): ?>
                        <?php foreach ($accounts as $a): ?>
                            <tr>
                                <td><?= htmlspecialchars($a['account_code']) ?></td>
                                <td class="text-start">
                                    <?= $a['parent_account'] ? '↳ ' : '' ?>
                                    <?= htmlspecialchars($a['account_name']) ?>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">
                                        <?= htmlspecialchars($a['account_type']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= $a['parent_name'] ? htmlspecialchars($a['parent_name']) : '-' ?>
                                </td>
                                <td>
                                    <?= $a['is_active']
                                        ? '<span class="badge bg-success">Active</span>'
                                        : '<span class="badge bg-danger">Inactive</span>' ?>
                                </td>
                                <td>
                                    <a href="edit_account.php?id=<?= $a['account_id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                                    <a href="delete_account.php?id=<?= $a['account_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-muted">No accounts found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<style>
.table th, .table td {
    font-size: 0.95rem;
    vertical-align: middle;
}
.table-hover tbody tr:hover {
    background-color: #f4f6f8;
}
.badge {
    font-size: 0.85rem;
}
</style>

<?php require_once '../../includes/footer.php'; ?>
