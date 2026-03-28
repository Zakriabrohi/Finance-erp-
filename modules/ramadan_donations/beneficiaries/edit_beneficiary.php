<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar_ap.php';

$id = $_GET['id'] ?? 0;
$errors = [];
$success = "";

$stmt = $conn->prepare("SELECT * FROM beneficiaries WHERE beneficiary_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    echo "<div class='alert alert-danger'>Beneficiary not found</div>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['beneficiary_name']);
    $phone    = trim($_POST['phone']);
    $cnic     = trim($_POST['cnic']);
    $category = trim($_POST['category']);
    $address  = trim($_POST['address']);
    $status   = $_POST['status'];

    if ($name == '') {
        $errors[] = "Name is required";
    }

    if (empty($errors)) {
        $upd = $conn->prepare("
            UPDATE beneficiaries 
            SET beneficiary_name=?, phone=?, cnic=?, category=?, address=?, status=? 
            WHERE beneficiary_id=?
        ");
        $upd->bind_param("sssssii", $name, $phone, $cnic, $category, $address, $status, $id);
        $upd->execute();
        $success = "Beneficiary updated successfully";
    }
}
?>
<div class="content-wrapper">

<div class="container-fluid">
    <h4 class="mb-4">✏️ Edit Beneficiary</h4>

    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><?= implode('<br>', $errors) ?></div><?php endif; ?>

    <form method="POST">
        <div class="row">

            <div class="col-md-4 mb-3">
                <label>Beneficiary Code</label>
                <input type="text" class="form-control" value="<?= $data['beneficiary_code']; ?>" readonly>
            </div>

            <div class="col-md-4 mb-3">
                <label>Name *</label>
                <input type="text" name="beneficiary_name" class="form-control" value="<?= $data['beneficiary_name']; ?>">
            </div>

            <div class="col-md-4 mb-3">
                <label>Phone</label>
                <input type="text" name="phone" class="form-control" value="<?= $data['phone']; ?>">
            </div>

            <div class="col-md-4 mb-3">
                <label>CNIC</label>
                <input type="text" name="cnic" class="form-control" value="<?= $data['cnic']; ?>">
            </div>

            <div class="col-md-4 mb-3">
                <label>Category</label>
                <input type="text" name="category" class="form-control" value="<?= $data['category']; ?>">
            </div>

            <div class="col-md-12 mb-3">
                <label>Address</label>
                <textarea name="address" class="form-control"><?= $data['address']; ?></textarea>
            </div>

            <div class="col-md-3 mb-3">
                <label>Status</label>
                <select name="status" class="form-select">
                    <option value="1" <?= $data['status']==1?'selected':''; ?>>Active</option>
                    <option value="0" <?= $data['status']==0?'selected':''; ?>>Inactive</option>
                </select>
            </div>

        </div>

        <button class="btn btn-success">Update</button>
        <a href="beneficiary_list.php" class="btn btn-secondary">← Back</a>
    </form>
</div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
