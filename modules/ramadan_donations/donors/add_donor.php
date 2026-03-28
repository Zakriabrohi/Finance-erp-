<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/ramadan_sidebar.php';

$errors = [];
$success = "";

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $donor_name  = trim($_POST['donor_name']);
    $phone       = trim($_POST['phone']);
    $email       = trim($_POST['email']);
    $address     = trim($_POST['address']);
    $donor_type  = $_POST['donor_type'];

    // Safely get Organization fields
    $contact_person_name = isset($_POST['contact_person_name']) ? trim($_POST['contact_person_name']) : '';
    $ntn_number          = isset($_POST['ntn_number']) ? trim($_POST['ntn_number']) : '';

    // Validation
    if ($donor_name == '') {
        $errors[] = "Donor name is required";
    }

    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address";
    }

    // If organization selected, these fields are required
    if ($donor_type == 'Organization') {
        if ($contact_person_name == '') {
            $errors[] = "Contact Person Name is required for Organization";
        }
        if ($ntn_number == '') {
            $errors[] = "NTN Number is required for Organization";
        }
    }

    // Generate donor code
    if (empty($errors)) {
        $codeQuery = $conn->query("SELECT MAX(donor_id) AS last_id FROM donors");
        $row = $codeQuery->fetch_assoc();
        $nextId = $row['last_id'] + 1;
        $donor_code = 'DON-' . str_pad($nextId, 4, '0', STR_PAD_LEFT);

        $stmt = $conn->prepare("
            INSERT INTO donors 
            (donor_code, donor_name, phone, email, address, donor_type, contact_person_name, ntn_number) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "ssssssss",
            $donor_code,
            $donor_name,
            $phone,
            $email,
            $address,
            $donor_type,
            $contact_person_name,
            $ntn_number
        );

        if ($stmt->execute()) {
            $success = "Donor added successfully";

            // Clear values after success (optional)
            $donor_name = $phone = $email = $address = $contact_person_name = $ntn_number = '';
            $donor_type = 'Individual';
        } else {
            $errors[] = "Database error: " . $conn->error;
        }
    }
}
?>

<div class="content-wrapper">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold">➕ Add Donor</h4>
            <a href="donor_list.php" class="btn btn-secondary btn-sm">Back to List</a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success; ?></div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?= $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-body">

                <form method="POST">

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Donor Name <span class="text-danger">*</span></label>
                            <input type="text" name="donor_name" class="form-control" value="<?= htmlspecialchars($donor_name ?? '') ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Donor Type</label>
                            <select id="donor_type" name="donor_type" class="form-select">
                                <option value="Individual" <?= (isset($donor_type) && $donor_type=='Individual') ? 'selected' : '' ?>>Individual</option>
                                <option value="Organization" <?= (isset($donor_type) && $donor_type=='Organization') ? 'selected' : '' ?>>Organization</option>
                            </select>
                        </div>
                    </div>

                    <!-- Organization Fields -->
                    <div id="organizationFields" style="display:<?= (isset($donor_type) && $donor_type=='Organization') ? 'block' : 'none' ?>;">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Contact Person Name</label>
                                <input type="text" name="contact_person_name" id="contact_person_name" class="form-control" value="<?= htmlspecialchars($contact_person_name ?? '') ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">NTN Number</label>
                                <input type="text" name="ntn_number" id="ntn_number" class="form-control" value="<?= htmlspecialchars($ntn_number ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($phone ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email ?? '') ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="3"><?= htmlspecialchars($address ?? '') ?></textarea>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-success px-4">
                            Save Donor
                        </button>
                    </div>

                </form>

            </div>
        </div>

    </div>
</div>

<script>
    const donorType = document.getElementById('donor_type');
    const orgFields = document.getElementById('organizationFields');
    const contactPerson = document.getElementById('contact_person_name');
    const ntnNumber = document.getElementById('ntn_number');

    donorType.addEventListener('change', function() {
        if (this.value === 'Organization') {
            orgFields.style.display = 'block';
            contactPerson.required = true;
            ntnNumber.required = true;
        } else {
            orgFields.style.display = 'none';
            contactPerson.required = false;
            ntnNumber.required = false;
        }
    });
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>