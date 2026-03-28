<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar_ar.php';

$id = $_GET['id'] ?? 0;

// Fetch donors for dropdown
$donorQuery = $conn->query("SELECT donor_id, donor_name FROM donors WHERE status = 1 ORDER BY donor_name ASC");

// Fetch donation
$sql = "SELECT * FROM donations WHERE donation_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$donation = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $donor_id = $_POST['donor_id'];
    $donation_date = $_POST['donation_date'];
    $donation_type = $_POST['donation_type'];
    $amount = $_POST['amount'];
    $remarks = $_POST['remarks'];

    $bank_name = $_POST['bank_name'] ?? null;
    $cheque_no = $_POST['cheque_no'] ?? null;
    $item_description = $_POST['item_description'] ?? null;

    $update = $conn->prepare("
        UPDATE donations SET
        donor_id = ?, donation_date = ?, donation_type = ?, amount = ?, bank_name = ?, cheque_no = ?, item_description = ?, remarks = ?
        WHERE donation_id = ?
    ");

    $update->bind_param("issdssssi", $donor_id, $donation_date, $donation_type, $amount, $bank_name, $cheque_no, $item_description, $remarks, $id);

    if ($update->execute()) {
        echo "<script>alert('Donation updated successfully'); window.location='donation_list.php';</script>";
    } else {
        echo "Error: " . $conn->error;
    }
}
?>

<div class="content-wrapper">
    <div class="container-fluid">
        <h3 class="mb-4">Edit Donation</h3>

        <div class="card">
            <div class="card-body">
                <form method="POST">
                    <div class="row">

                        <div class="col-md-6">
                            <label>Donor</label>
                            <select name="donor_id" class="form-select" required>
                                <option value="">-- Select Donor --</option>
                                <?php while ($d = $donorQuery->fetch_assoc()): ?>
                                    <option value="<?php echo $d['donor_id']; ?>" <?php if ($d['donor_id'] == $donation['donor_id']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($d['donor_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label>Donation Date</label>
                            <input type="date" name="donation_date" class="form-control" value="<?php echo $donation['donation_date']; ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label>Donation Type</label>
                            <select name="donation_type" id="donation_type" class="form-select" required>
                                <option value="">-- Select Type --</option>
                                <option value="Cash" <?php if ($donation['donation_type']=='Cash') echo 'selected'; ?>>Cash</option>
                                <option value="Bank" <?php if ($donation['donation_type']=='Bank') echo 'selected'; ?>>Bank</option>
                                <option value="Inkind" <?php if ($donation['donation_type']=='Inkind') echo 'selected'; ?>>Inkind</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label>Amount</label>
                            <input type="number" step="0.01" name="amount" class="form-control" value="<?php echo $donation['amount']; ?>" required>
                        </div>

                        <!-- BANK FIELDS -->
                        <div class="col-md-6 bank_fields" style="display: none;">
                            <label>Bank Name</label>
                            <select class="form-select" name="bank_name" id="bank_name">
                                <option value="">-- Select Bank --</option>
                                <option <?php if($donation['bank_name'] == "National Bank of Pakistan (NBP)") echo "selected"; ?>>National Bank of Pakistan (NBP)</option>
                                <option <?php if($donation['bank_name'] == "Allied Bank Limited (ABL)") echo "selected"; ?>>Allied Bank Limited (ABL)</option>
                                <option <?php if($donation['bank_name'] == "Askari Bank Limited") echo "selected"; ?>>Askari Bank Limited</option>
                                <option <?php if($donation['bank_name'] == "Bank Alfalah Limited") echo "selected"; ?>>Bank Alfalah Limited</option>
                                <option <?php if($donation['bank_name'] == "Bank Al-Habib Limited") echo "selected"; ?>>Bank Al-Habib Limited</option>
                                <option <?php if($donation['bank_name'] == "Faysal Bank Limited") echo "selected"; ?>>Faysal Bank Limited</option>
                                <option <?php if($donation['bank_name'] == "Habib Bank Limited (HBL)") echo "selected"; ?>>Habib Bank Limited (HBL)</option>
                                <option <?php if($donation['bank_name'] == "Meezan Bank Limited") echo "selected"; ?>>Meezan Bank Limited</option>
                                <option <?php if($donation['bank_name'] == "Standard Chartered Bank (Pakistan)") echo "selected"; ?>>Standard Chartered Bank (Pakistan)</option>
                                <option <?php if($donation['bank_name'] == "United Bank Limited (UBL)") echo "selected"; ?>>United Bank Limited (UBL)</option>
                                <option <?php if($donation['bank_name'] == "BankIslami Pakistan Limited") echo "selected"; ?>>BankIslami Pakistan Limited</option>
                                <option <?php if($donation['bank_name'] == "MCB Islamic Bank Limited") echo "selected"; ?>>MCB Islamic Bank Limited</option>
                            </select>
                        </div>

                        <div class="col-md-6 bank_fields" style="display: none;">
                            <label>Cheque No</label>
                            <input type="text" name="cheque_no" class="form-control" value="<?php echo $donation['cheque_no']; ?>">
                        </div>

                        <!-- INKIND FIELDS -->
                        <div class="col-md-6 inkind_fields" style="display: none;">
                            <label>Item Description</label>
                            <input type="text" name="item_description" class="form-control" value="<?php echo $donation['item_description']; ?>">
                        </div>

                        <div class="col-md-12">
                            <label>Remarks</label>
                            <textarea name="remarks" class="form-control"><?php echo $donation['remarks']; ?></textarea>
                        </div>

                        <div class="col-md-12 mt-3">
                            <button class="btn btn-success">Update Donation</button>
                            <a href="donation_list.php" class="btn btn-secondary">Cancel</a>
                        </div>

                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleFields() {
    var type = document.getElementById('donation_type').value;

    document.querySelectorAll('.bank_fields').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.inkind_fields').forEach(el => el.style.display = 'none');

    if (type === 'Bank') {
        document.querySelectorAll('.bank_fields').forEach(el => el.style.display = 'block');
    }
    if (type === 'Inkind') {
        document.querySelectorAll('.inkind_fields').forEach(el => el.style.display = 'block');
    }
}
document.getElementById('donation_type').addEventListener('change', toggleFields);
toggleFields();
</script>
