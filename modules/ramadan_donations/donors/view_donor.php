<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar_ar.php';

if (!isset($_GET['id'])) {
    header("Location: donor_list.php");
    exit;
}

$donor_id = intval($_GET['id']);

$stmt = $conn->prepare("SELECT * FROM donors WHERE donor_id = ?");
$stmt->bind_param("i", $donor_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: donor_list.php");
    exit;
}

$donor = $result->fetch_assoc();
?>

<div class="content-wrapper">
    <div class="container-fluid">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold">👤 Donor Details</h4>
            <a href="donor_list.php" class="btn btn-secondary btn-sm">Back</a>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">

                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Donor Code</div>
                    <div class="col-md-8"><?= htmlspecialchars($donor['donor_code']); ?></div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Donor Name</div>
                    <div class="col-md-8"><?= htmlspecialchars($donor['donor_name']); ?></div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Type</div>
                    <div class="col-md-8"><?= $donor['donor_type']; ?></div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Phone</div>
                    <div class="col-md-8"><?= htmlspecialchars($donor['phone']); ?></div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Email</div>
                    <div class="col-md-8"><?= htmlspecialchars($donor['email']); ?></div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Address</div>
                    <div class="col-md-8"><?= nl2br(htmlspecialchars($donor['address'])); ?></div>
                </div>

                <!-- Organization fields -->
                <?php if ($donor['donor_type'] == 'Organization'): ?>
                    <div class="row mb-3">
                        <div class="col-md-4 fw-bold">Contact Person</div>
                        <div class="col-md-8"><?= htmlspecialchars($donor['contact_person_name']); ?></div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4 fw-bold">NTN Number</div>
                        <div class="col-md-8"><?= htmlspecialchars($donor['ntn_number']); ?></div>
                    </div>
                <?php endif; ?>
                <!-- End Organization fields -->

                <div class="row mb-3">
                    <div class="col-md-4 fw-bold">Status</div>
                    <div class="col-md-8">
                        <?= $donor['status'] == 1 ? 
                            '<span class="badge bg-success">Active</span>' : 
                            '<span class="badge bg-secondary">Inactive</span>'; ?>
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
