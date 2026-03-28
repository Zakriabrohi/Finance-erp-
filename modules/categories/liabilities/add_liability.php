<?php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/auth_check.php';

$user_role = $_SESSION['user_role'] ?? '';
if (!in_array($user_role, ['Admin','Accountant'])) {
    die("<h3>Access Denied</h3>");
}

/* CSRF */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf_token'];

$errors = [];
$success = '';

/* Dropdown Data */
$suppliers = $conn->query("SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name");
$banks     = $conn->query("SELECT bank_id, bank_name FROM bank_accounts ORDER BY bank_name");
$accounts  = $conn->query("
    SELECT account_id, account_name 
    FROM chart_of_accounts 
    WHERE account_type = 'Liability'
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Invalid CSRF Token");
    }

    $name        = trim($_POST['liability_name']);
    $category    = $_POST['category'];
    $amount      = floatval($_POST['amount']);
    $due_date    = $_POST['due_date'];
    $status      = $_POST['status'];
    $supplier_id = $_POST['supplier_id'] ?: NULL;
    $bank_id     = $_POST['bank_id'] ?: NULL;
    $account_id  = intval($_POST['account_id']);

    if ($name === '')        $errors[] = "Liability name required";
    if ($amount <= 0)       $errors[] = "Amount must be greater than 0";
    if (!$due_date)         $errors[] = "Due date required";
    if (!$account_id)       $errors[] = "Liability ledger required";

    if ($category === 'Payable' && !$supplier_id) {
        $errors[] = "Supplier required for Payable";
    }
    if ($category === 'Loan' && !$bank_id) {
        $errors[] = "Bank required for Loan";
    }

    if (!$errors) {
        $stmt = $conn->prepare("
            INSERT INTO liabilities
            (liability_name, category, supplier_id, bank_id, account_id,
             amount, due_date, status)
            VALUES (?,?,?,?,?,?,?,?)
        ");
        $stmt->bind_param(
            "ssiiidss",
            $name, $category, $supplier_id, $bank_id,
            $account_id, $amount, $due_date, $status
        );

        if ($stmt->execute()) {
            $success = "Liability added successfully";
        } else {
            $errors[] = $stmt->error;
        }
    }
}
?>

<?php require '../../../includes/header.php'; ?>
<?php require '../../../includes/sidebar_ap.php'; ?>

<div class="content-wrapper" style="margin-left:240px;padding:25px">
<div class="card p-4">

<h4>Add Liability</h4>

<?php if($errors): ?>
<div class="alert alert-danger"><?= implode('<br>', $errors) ?></div>
<?php endif; ?>

<?php if($success): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<form method="post">
<input type="hidden" name="csrf_token" value="<?= $csrf ?>">

<div class="row g-3">

<div class="col-md-6">
<label>Liability Name</label>
<input type="text" name="liability_name" class="form-control" required>
</div>

<div class="col-md-3">
<label>Category</label>
<select name="category" class="form-select" required>
<option value="Payable">Payable</option>
<option value="Loan">Loan</option>
<option value="Other">Other</option>
</select>
</div>

<div class="col-md-3">
<label>Amount</label>
<input type="number" step="0.01" name="amount" class="form-control" required>
</div>

<div class="col-md-4">
<label>Supplier (Payable)</label>
<select name="supplier_id" class="form-select">
<option value="">-- Select Supplier --</option>
<?php while($s=$suppliers->fetch_assoc()): ?>
<option value="<?= $s['supplier_id'] ?>"><?= $s['supplier_name'] ?></option>
<?php endwhile; ?>
</select>
</div>

<div class="col-md-4">
<label>Bank (Loan)</label>
<select name="bank_id" class="form-select">
<option value="">-- Select Bank --</option>
<?php while($b=$banks->fetch_assoc()): ?>
<option value="<?= $b['bank_id'] ?>"><?= $b['bank_name'] ?></option>
<?php endwhile; ?>
</select>
</div>

<div class="col-md-4">
<label>Liability Ledger</label>
<select name="account_id" class="form-select" required>
<option value="">-- Select Ledger --</option>
<?php while($a=$accounts->fetch_assoc()): ?>
<option value="<?= $a['account_id'] ?>"><?= $a['account_name'] ?></option>
<?php endwhile; ?>
</select>
</div>

<div class="col-md-4">
<label>Due Date</label>
<input type="date" name="due_date" class="form-control" required>
</div>

<div class="col-md-4">
<label>Status</label>
<select name="status" class="form-select">
<option value="Open">Open</option>
<option value="Partial">Partial</option>
<option value="Closed">Closed</option>
</select>
</div>

</div>

<div class="mt-4">
<button class="btn btn-primary">Save Liability</button>
<a href="list_liabilities.php" class="btn btn-secondary">Back</a>
</div>

</form>
</div>
</div>

<?php require '../../../includes/footer.php'; ?>
