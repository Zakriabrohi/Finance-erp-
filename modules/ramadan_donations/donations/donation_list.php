<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/ramadan_sidebar.php';

// Search handling
$search = $_GET['search'] ?? '';

$sql = "SELECT d.*, donors.donor_name 
        FROM donations d 
        LEFT JOIN donors ON donors.donor_id = d.donor_id
        WHERE donors.donor_name LIKE '%$search%' 
           OR d.donation_type LIKE '%$search%'
           OR d.amount LIKE '%$search%'
           OR d.donation_date LIKE '%$search%'
           OR d.purpose LIKE '%$search%'
        ORDER BY d.donation_id DESC";

$result = $conn->query($sql);
?>

<div class="content-wrapper">
    <div class="container-fluid">
        <h3 class="mb-4">Donation List</h3>

        <!-- Search -->
        <form method="GET" class="mb-3">
            <div class="row">
                <div class="col-md-6">
                    <input type="text" name="search" class="form-control" placeholder="Search by Donor Name / Type / Amount / Date / Purpose" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary">Search</button>
                </div>
                <div class="col-md-4 text-end">
                    <a href="add_donation.php" class="btn btn-success">Add Donation</a>
                </div>
            </div>
        </form>

        <!-- Table -->
        <div class="card">
            <div class="card-body table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Donor Name</th>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Purpose</th>
                            <th>Amount</th>
                            <th>Bank / Item</th>
                            <th>Cheque No</th>
                            <th>Remarks</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php $i = 1; ?>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td><?php echo htmlspecialchars($row['donor_name']); ?></td>
                                    <td><?php echo $row['donation_date']; ?></td>
                                    <td><?php echo $row['donation_type']; ?></td>
                                    <td><?php echo htmlspecialchars($row['purpose']); ?></td>
                                    <td><?php echo number_format($row['amount'], 2); ?></td>
                                    <td>
                                        <?php
                                        if ($row['donation_type'] == 'Bank') {
                                            echo htmlspecialchars($row['bank_name']);
                                        } elseif ($row['donation_type'] == 'InKind') {
                                            echo htmlspecialchars($row['item_description']);
                                        } else {
                                            echo "-";
                                        }
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['cheque_no']); ?></td>
                                    <td><?php echo htmlspecialchars($row['remarks']); ?></td>
                                    <td>
                                        <a href="view_donation.php?id=<?php echo $row['donation_id']; ?>" class="btn btn-info btn-sm">View</a>
                                        <a href="donation_receipt.php?id=<?= $row['donation_id'] ?>" class="btn btn-success btn-sm">Receipt</a>
                                        <a href="edit_donation.php?id=<?php echo $row['donation_id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                        <a href="delete_donation.php?id=<?php echo $row['donation_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this donation?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center">No Donations Found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>