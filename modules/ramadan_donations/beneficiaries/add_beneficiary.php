<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar_ap.php';

$errors = [];
$success = "";

/* =========================
   AUTO GENERATE CODE
========================= */
$codeResult = $conn->query("SELECT MAX(beneficiary_id) AS last_id FROM beneficiaries");
$row = $codeResult->fetch_assoc();
$nextId = $row['last_id'] + 1;
$beneficiary_code = 'BEN-' . str_pad($nextId, 4, '0', STR_PAD_LEFT);

/* =========================
   HANDLE FORM SUBMIT
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $beneficiary_code = $_POST['beneficiary_code']; // readonly
    $beneficiary_name = trim($_POST['beneficiary_name']);
    $phone            = trim($_POST['phone']);
    $cnic             = trim($_POST['cnic']);
    $address          = trim($_POST['address']);
    $category         = trim($_POST['category']);
    $status           = $_POST['status'];

    /* ---------- Validation ---------- */
    if ($beneficiary_name == '') {
        $errors[] = "Beneficiary name is required";
    }

    /* ---------- Insert ---------- */
    if (empty($errors)) {

        $stmt = $conn->prepare("
            INSERT INTO beneficiaries 
            (beneficiary_code, beneficiary_name, phone, cnic, address, category, status)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        if ($stmt) {
            $stmt->bind_param(
                "ssssssi",
                $beneficiary_code,
                $beneficiary_name,
                $phone,
                $cnic,
                $address,
                $category,
                $status
            );

            if ($stmt->execute()) {
                $success = "Beneficiary added successfully";

                // regenerate next code
                $nextId++;
                $beneficiary_code = 'BEN-' . str_pad($nextId, 4, '0', STR_PAD_LEFT);
                $_POST = [];
            } else {
                $errors[] = "Database error: " . $stmt->error;
            }
        } else {
            $errors[] = "Prepare failed: " . $conn->error;
        }
    }
}
?>
<div class="content-wrapper">

<div class="container-fluid">
    <h4 class="mb-4">➕ Add Beneficiary</h4>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?= $e ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="row">

            <!-- AUTO CODE -->
            <div class="col-md-4 mb-3">
                <label>Beneficiary Code *</label>
                <input type="text" name="beneficiary_code"
                       class="form-control"
                       value="<?= $beneficiary_code ?>"
                       readonly>
            </div>

            <div class="col-md-4 mb-3">
                <label>Beneficiary Name *</label>
                <input type="text" name="beneficiary_name"
                       class="form-control"
                       value="<?= $_POST['beneficiary_name'] ?? '' ?>">
            </div>

            <div class="col-md-4 mb-3">
                <label>Phone</label>
                <input type="text" name="phone"
                       class="form-control"
                       value="<?= $_POST['phone'] ?? '' ?>">
            </div>

            <div class="col-md-4 mb-3">
                <label>CNIC</label>
                <input type="text" name="cnic"
                       class="form-control"
                       value="<?= $_POST['cnic'] ?? '' ?>">
            </div>

            <div class="col-md-4 mb-3">
                <label>Category</label>
                <input type="text" name="category"
                       class="form-control"
                       value="<?= $_POST['category'] ?? '' ?>"
                       placeholder="Poor / Orphan / Medical">
            </div>

            <div class="col-md-12 mb-3">
                <label>Address</label>
                <textarea name="address" class="form-control" rows="2"><?= $_POST['address'] ?? '' ?></textarea>
            </div>

            <div class="col-md-3 mb-3">
                <label>Status</label>
                <select name="status" class="form-select">
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                </select>
            </div>

        </div>

        <button type="submit" class="btn btn-success">💾 Save</button>
        <a href="beneficiary_list.php" class="btn btn-secondary">← Back</a>
    </form>
</div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
