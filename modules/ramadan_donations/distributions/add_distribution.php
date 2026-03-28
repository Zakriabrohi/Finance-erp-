<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar_ap.php';

$errors = [];
$success = "";

/* Beneficiaries */
$beneficiaries = $conn->query("SELECT beneficiary_id, beneficiary_name FROM beneficiaries WHERE status=1");

/* Handle submit */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $beneficiary_id     = $_POST['beneficiary_id'];
    $distribution_date  = $_POST['distribution_date'];
    $distribution_type  = $_POST['distribution_type'];
    $amount             = $_POST['amount'] ?? 0;
    $bank_name          = $_POST['bank_name'] ?? null;
    $cheque_no          = $_POST['cheque_no'] ?? null;
    $item_description   = $_POST['item_description'] ?? null;
    $remarks            = $_POST['remarks'];

    if ($beneficiary_id == '') $errors[] = "Beneficiary required";
    if ($distribution_date == '') $errors[] = "Date required";
    if ($distribution_type == '') $errors[] = "Type required";

    if ($distribution_type != 'In-Kind' && $amount <= 0) {
        $errors[] = "Amount required";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("
            INSERT INTO distributions
            (beneficiary_id, distribution_date, distribution_type, amount, bank_name, cheque_no, item_description, remarks)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "issdssss",
            $beneficiary_id,
            $distribution_date,
            $distribution_type,
            $amount,
            $bank_name,
            $cheque_no,
            $item_description,
            $remarks
        );

        if ($stmt->execute()) {
            $success = "Distribution saved successfully";
            $_POST = [];
        } else {
            $errors[] = $stmt->error;
        }
    }
}
?>

<div class="content-wrapper">
<div class="container-fluid">
<h4 class="mb-4">➖ Add Distribution (Aid Given)</h4>

<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
<?php if ($errors): ?><div class="alert alert-danger"><?= implode('<br>', $errors) ?></div><?php endif; ?>

<form method="POST">
<div class="row">

<div class="col-md-4 mb-3">
    <label>Beneficiary *</label>
    <select name="beneficiary_id" class="form-select">
        <option value="">-- Select --</option>
        <?php while($b = $beneficiaries->fetch_assoc()): ?>
            <option value="<?= $b['beneficiary_id']; ?>">
                <?= $b['beneficiary_name']; ?>
            </option>
        <?php endwhile; ?>
    </select>
</div>

<div class="col-md-3 mb-3">
    <label>Date *</label>
    <input type="date" name="distribution_date" class="form-control">
</div>

<div class="col-md-3 mb-3">
    <label>Type *</label>
    <select name="distribution_type" id="distribution_type" class="form-select">
        <option value="">-- Select --</option>
        <option value="Cash">Cash</option>
        <option value="Bank">Bank</option>
        <option value="In-Kind">In-Kind</option>
    </select>
</div>

<div class="col-md-3 mb-3" id="amount_box">
    <label>Amount</label>
    <input type="number" step="0.01" name="amount" class="form-control">
</div>

<div class="col-md-6 mb-3 d-none" id="bank_box">
    <label>Bank Name</label>
    <select class="form-select" name="bank_name" id="bank_name">
        <option value="">-- Select Bank --</option>
        <option>National Bank of Pakistan (NBP)</option>
        <option>Allied Bank Limited (ABL)</option>
        <option>Askari Bank Limited</option>
        <option>Bank Alfalah Limited</option>
        <option>Bank Al-Habib Limited</option>
        <option>Faysal Bank Limited</option>
        <option>Habib Bank Limited (HBL)</option>
        <option>Meezan Bank Limited</option>
        <option>Standard Chartered Bank (Pakistan)</option>
        <option>United Bank Limited (UBL)</option>
        <option>BankIslami Pakistan Limited</option>
        <option>MCB Islamic Bank Limited</option>
    </select>
</div>

<div class="col-md-4 mb-3 d-none" id="cheque_box">
    <label>Cheque / Ref No</label>
    <input type="text" name="cheque_no" class="form-control">
</div>

<div class="col-md-6 mb-3 d-none" id="item_box">
    <label>Item Description</label>
    <input type="text" name="item_description" class="form-control" placeholder="Food / Clothes / etc">
</div>

<div class="col-md-12 mb-3">
    <label>Remarks</label>
    <textarea name="remarks" class="form-control"></textarea>
</div>

</div>

<button class="btn btn-success">Save</button>
<a href="distribution_list.php" class="btn btn-secondary">Back</a>
</form>
</div>
</div>

<script>
document.getElementById('distribution_type').addEventListener('change', function(){
    document.getElementById('bank_box').classList.add('d-none');
    document.getElementById('cheque_box').classList.add('d-none');
    document.getElementById('item_box').classList.add('d-none');
    document.getElementById('amount_box').classList.remove('d-none');

    if(this.value === 'Bank'){
        bank_box.classList.remove('d-none');
        cheque_box.classList.remove('d-none');
    }
    if(this.value === 'In-Kind'){
        item_box.classList.remove('d-none');
        amount_box.classList.add('d-none');
    }
});
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
