<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/ramadan_sidebar.php';

$donors = $conn->query("SELECT donor_id, donor_name, donor_code FROM donors WHERE status=1 ORDER BY donor_name");

$errors = [];
$success = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $donor_id = $_POST['donor_id'];
    $donation_date = $_POST['donation_date'];
    $donation_type = $_POST['donation_type'];
    $amount = $_POST['amount'];
    $remarks = $_POST['remarks'] ?? '';
    $purpose = $_POST['purpose'] ?? '';

    $bank_name = $_POST['bank_name'] ?? null;
    $cheque_no = $_POST['cheque_no'] ?? null;
    $item_description = $_POST['item_description'] ?? null;

    // validation
    if ($donor_id == 0) $errors[] = "Select donor";
    if ($donation_date == '') $errors[] = "Donation date required";
    if ($purpose == '') $errors[] = "Purpose is required";

    if ($donation_type == 'InKind') {
        if ($item_description == '') $errors[] = "Item description required";
    } elseif ($donation_type == 'Bank') {
        if ($amount <= 0) $errors[] = "Amount must be greater than 0";
        if ($bank_name == '') $errors[] = "Bank name required";
        if ($cheque_no == '') $errors[] = "Cheque/Receipt No required";
    } else {
        if ($amount <= 0) $errors[] = "Amount must be greater than 0";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("
            INSERT INTO donations
            (donor_id, donation_date, donation_type, amount, bank_name, cheque_no, item_description, remarks, purpose)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }

        $stmt->bind_param(
            "issdsssss",
            $donor_id,
            $donation_date,
            $donation_type,
            $amount,
            $bank_name,
            $cheque_no,
            $item_description,
            $remarks,
            $purpose
        );

        if ($stmt->execute()) {
            $success = "Donation saved successfully";
        } else {
            $errors[] = "Database error: " . $stmt->error;
        }
    }
}
?>

<div class="content-wrapper">
    <div class="container-fluid">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold">➕ Receive Donation</h4>
            <a href="donation_list.php" class="btn btn-secondary btn-sm">Donation List</a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success; ?></div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul>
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
                        <div class="col-md-4">
                            <label class="form-label">Donor</label>
                            <select name="donor_id" class="form-select" required>
                                <option value="">Select Donor</option>
                                <?php while ($d = $donors->fetch_assoc()): ?>
                                    <option value="<?= $d['donor_id']; ?>">
                                        <?= $d['donor_code']; ?> - <?= $d['donor_name']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Donation Date</label>
                            <input type="date" name="donation_date" class="form-control" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Donation Type</label>
                            <select name="donation_type" class="form-select" id="donation_type" required>
                                <option value="Cash">Cash</option>
                                <option value="Bank">Bank</option>
                                <option value="InKind">InKind</option>
                            </select>
                        </div>
                    </div>

                    <!-- NEW Purpose Dropdown -->
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Purpose</label>
                            <select name="purpose" class="form-select" required>
                                <option value="">-- Select Purpose --</option>
                                <option value="Zakat">Zakat</option>
                                <option value="Sadqa">Sadqa</option>
                                <option value="Fitra">Fitra</option>
                                <option value="Iftar Drive">Iftar Drive</option>
                                <option value="Ramadan-Rashan-Package">Ramadan-Rashan-Package</option>
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3" id="amountRow">
                        <div class="col-md-6">
                            <label class="form-label">Amount</label>
                            <input type="number" name="amount" class="form-control" step="0.01" min="0">
                        </div>
                    </div>

                    <div class="row mb-3" id="bankRow" style="display:none;">
                        <div class="col-md-6">
                            <label>Bank Name</label>
                            <select class="form-select" name="bank_name" id="bank_name" disabled>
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

                        <div class="col-md-6">
                            <label class="form-label">Cheque / Receipt No</label>
                            <input type="text" name="cheque_no" class="form-control" disabled>
                        </div>
                    </div>

                    <div class="mb-3" id="itemRow" style="display:none;">
                        <label class="form-label">Item Description (Clothes / Food / etc.)</label>
                        <input type="text" name="item_description" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" class="form-control" rows="3"></textarea>
                    </div>

                    <button type="submit" class="btn btn-success">Save Donation</button>
                </form>
            </div>
        </div>

    </div>
</div>

<script>
    function donationTypeChange() {
        const type = document.getElementById('donation_type').value;

        const bankRow = document.getElementById('bankRow');
        const itemRow = document.getElementById('itemRow');
        const amountRow = document.getElementById('amountRow');

        const bankName = document.getElementById('bank_name');
        const chequeNo = document.querySelector('input[name="cheque_no"]');

        if (type === 'InKind') {
            amountRow.style.display = 'none';
            bankRow.style.display = 'none';
            itemRow.style.display = 'block';

            bankName.disabled = true;
            chequeNo.disabled = true;
        } else if (type === 'Bank') {
            amountRow.style.display = 'block';
            bankRow.style.display = 'flex';
            itemRow.style.display = 'none';

            bankName.disabled = false;
            chequeNo.disabled = false;
        } else { // Cash
            amountRow.style.display = 'block';
            bankRow.style.display = 'none';
            itemRow.style.display = 'none';

            bankName.disabled = true;
            chequeNo.disabled = true;
        }
    }

    document.getElementById('donation_type').addEventListener('change', donationTypeChange);
    donationTypeChange();
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>