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
$errors = [];
$success = "";

// Fetch donor
$stmt = $conn->prepare("SELECT * FROM donors WHERE donor_id = ?");
$stmt->bind_param("i", $donor_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: donor_list.php");
    exit;
}

$donor = $result->fetch_assoc();

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $donor_name = trim($_POST['donor_name']);
    $phone      = trim($_POST['phone']);
    $email      = trim($_POST['email']);
    $address    = trim($_POST['address']);
    $donor_type = $_POST['donor_type'];
    $status     = $_POST['status'];

    // NEW fields
    $contact_person_name = trim($_POST['contact_person_name']);
    $ntn_number          = trim($_POST['ntn_number']);

    if ($donor_name == '') {
        $errors[] = "Donor name is required";
    }

    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address";
    }

    // If Organization selected, make these required
    if ($donor_type == 'Organization') {
        if ($contact_person_name == '') {
            $errors[] = "Contact Person Name is required for Organization";
        }
        if ($ntn_number == '') {
            $errors[] = "NTN Number is required for Organization";
        }
    }

    if (empty($errors)) {
        $update = $conn->prepare("
            UPDATE donors SET
                donor_name = ?,
                phone = ?,
                email = ?,
                address = ?,
                donor_type = ?,
                status = ?,
                contact_person_name = ?,
                ntn_number = ?
            WHERE donor_id = ?
        ");

        $update->bind_param(
            "ssssssssi",
            $donor_name,
            $phone,
            $email,
            $address,
            $donor_type,
            $status,
            $contact_person_name,
            $ntn_number,
            $donor_id
        );

        if ($update->execute()) {
            $success = "Donor updated successfully";
        } else {
            $errors[] = "Update failed";
        }
    }
}
?>

<div class="content-wrapper">
    <div class="container-fluid">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold">✏️ Edit Donor</h4>
            <a href="donor_list.php" class="btn btn-secondary btn-sm">Back</a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success; ?></div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $e): ?>
                        <li><?= $e; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-body">

                <form method="POST">

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Donor Name *</label>
                            <input type="text" name="donor_name" class="form-control"
                                   value="<?= htmlspecialchars($donor['donor_name']); ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Donor Type</label>
                            <select id="donor_type" name="donor_type" class="form-select">
                                <option value="Individual" <?= $donor['donor_type']=='Individual'?'selected':''; ?>>Individual</option>
                                <option value="Organization" <?= $donor['donor_type']=='Organization'?'selected':''; ?>>Organization</option>
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control"
                                   value="<?= htmlspecialchars($donor['phone']); ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control"
                                   value="<?= htmlspecialchars($donor['email']); ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="3"><?= htmlspecialchars($donor['address']); ?></textarea>
                    </div>

                    <!-- Organization Fields -->
                    <div id="organizationFields" style="display:none;">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Contact Person Name</label>
                                <input type="text" name="contact_person_name" class="form-control"
                                       value="<?= htmlspecialchars($donor['contact_person_name']); ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">NTN Number</label>
                                <input type="text" name="ntn_number" class="form-control"
                                       value="<?= htmlspecialchars($donor['ntn_number']); ?>">
                            </div>
                        </div>
                    </div>
                    <!-- End Organization Fields -->

                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="1" <?= $donor['status']==1?'selected':''; ?>>Active</option>
                            <option value="0" <?= $donor['status']==0?'selected':''; ?>>Inactive</option>
                        </select>
                    </div>

                    <div class="text-end">
                        <button class="btn btn-primary px-4">Update Donor</button>
                    </div>

                </form>

            </div>
        </div>

    </div>
</div>

<script>
    const donorType = document.getElementById('donor_type');
    const orgFields = document.getElementById('organizationFields');

    function toggleOrgFields() {
        if (donorType.value === 'Organization') {
            orgFields.style.display = 'block';
        } else {
            orgFields.style.display = 'none';
        }
    }

    donorType.addEventListener('change', toggleOrgFields);

    // show/hide on page load
    toggleOrgFields();
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
