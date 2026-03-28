<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar_ar.php';

$id = $_GET['id'] ?? 0;

$sql = "SELECT d.*, donors.donor_name 
        FROM donations d 
        LEFT JOIN donors ON donors.donor_id = d.donor_id
        WHERE d.donation_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$donation = $result->fetch_assoc();
?>

<div class="content-wrapper">
    <div class="container-fluid">
        <h3 class="mb-4">View Donation</h3>

        <div class="card">
            <div class="card-body">
                <p><strong>Donor:</strong> <?php echo htmlspecialchars($donation['donor_name']); ?></p>
                <p><strong>Date:</strong> <?php echo $donation['donation_date']; ?></p>
                <p><strong>Type:</strong> <?php echo $donation['donation_type']; ?></p>
                <p><strong>Amount:</strong> <?php echo number_format($donation['amount'], 2); ?></p>
                <p><strong>Bank / Item:</strong> 
                    <?php 
                    if ($donation['donation_type'] == 'Bank') echo $donation['bank_name'];
                    else if ($donation['donation_type'] == 'Inkind') echo $donation['item_description'];
                    else echo '-';
                    ?>
                </p>
                <p><strong>Cheque No:</strong> <?php echo $donation['cheque_no']; ?></p>
                <p><strong>Remarks:</strong> <?php echo htmlspecialchars($donation['remarks']); ?></p>

                <a href="donation_list.php" class="btn btn-primary">Back</a>
            </div>
        </div>
    </div>
</div>
