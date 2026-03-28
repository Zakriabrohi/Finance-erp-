<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar_ar.php';

// Search
$search = trim($_GET['search'] ?? '');

$where = '';
if ($search != '') {
    $search = $conn->real_escape_string($search);
    $where = "WHERE donor_name LIKE '%$search%' 
              OR donor_code LIKE '%$search%' 
              OR phone LIKE '%$search%'";
}

$sql = "SELECT * FROM donors $where ORDER BY donor_id DESC";
$result = $conn->query($sql);
?>

<div class="content-wrapper">
    <div class="container-fluid">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold">👥 Donors List</h4>
            <a href="add_donor.php" class="btn btn-success btn-sm">➕ Add Donor</a>
        </div>

        <!-- Search -->
        <form method="GET" class="mb-3">
            <div class="input-group" style="max-width:400px;">
                <input type="text" name="search" class="form-control"
                       placeholder="Search donor..."
                       value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                <button class="btn btn-primary">Search</button>
            </div>
        </form>

        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Donor Code</th>
                            <th>Donor Name</th>
                            <th>Type</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th width="200">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php $i = 1; while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $i++; ?></td>
                                    <td><?= htmlspecialchars($row['donor_code']); ?></td>
                                    <td><?= htmlspecialchars($row['donor_name']); ?></td>
                                    <td><?= $row['donor_type']; ?></td>
                                    <td><?= htmlspecialchars($row['phone']); ?></td>
                                    <td>
                                        <?php if ($row['status'] == 1): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="view_donor.php?id=<?= $row['donor_id']; ?>" 
                                           class="btn btn-info btn-sm">View</a>

                                        <a href="edit_donor.php?id=<?= $row['donor_id']; ?>" 
                                           class="btn btn-warning btn-sm">Edit</a>

                                        <a href="donor_ledger.php?id=<?= $row['donor_id']; ?>" 
                                           class="btn btn-dark btn-sm">Ledger</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    No donors found
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
