<?php
include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/auth_check.php');
include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/config/config.php'); // $conn

$fmsg = "";

// Validate client ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: list_clients.php");
    exit();
}

$client_id = intval($_GET['id']);

// Fetch client data
$stmt = $conn->prepare("SELECT * FROM clients WHERE client_id = ?");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$result = $stmt->get_result();
$client = $result->fetch_assoc();
$stmt->close();

if (!$client) {
    header("Location: list_clients.php");
    exit();
}

// Ensure address & cnic_no are strings
$client['address']  = $client['address'] ?? '';
$client['cnic_no']  = $client['cnic_no'] ?? '';

// Handle form submission
if (isset($_POST['update_client'])) {
    $client_name    = trim($_POST['client_name'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $email          = trim($_POST['email'] ?? '');
    $address        = trim($_POST['address'] ?? '');
    $cnic_no        = trim($_POST['cnic_no'] ?? '');

    $update_stmt = $conn->prepare("
        UPDATE clients 
        SET client_name=?, contact_number=?, email=?, address=?, cnic_no=?
        WHERE client_id=?
    ");

    if (!$update_stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $update_stmt->bind_param(
        "sssssi",
        $client_name,
        $contact_number,
        $email,
        $address,
        $cnic_no,
        $client_id
    );

    $update_stmt->execute();

    if ($update_stmt->affected_rows >= 0) {
        header("Location: list_clients.php?updated=1");
        exit;
    } else {
        $fmsg = "Client update failed.";
    }
}
include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/header.php');
include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/sidebar_ar.php');
?>

<style>
.content-wrapper { margin-left: 260px; padding: 30px; margin-top: 70px; font-family: 'Segoe UI', sans-serif; }
.card { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); max-width: 700px; margin:auto; }
.form-group { margin-bottom: 15px; }
.form-group label { font-weight:bold; display:block; margin-bottom:5px; }
.form-group input, .form-group textarea { width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px; }
.btn-submit { background:#1976D2; color:white; padding:12px; border:none; border-radius:6px; cursor:pointer; font-size:16px; width:100%; transition:0.2s; }
.btn-submit:hover { background:#125a9c; }
.alert-error { background:#ffcdd2; color:#b71c1c; padding:10px; border-radius:5px; margin-bottom:15px; text-align:center; }
.btn-back { display:inline-block; margin-top:15px; background:#1976D2; color:white; padding:10px 20px; border-radius:6px; text-decoration:none; font-size:14px; transition:0.2s; }
.btn-back:hover { background:#125a9c; }
</style>

<div class="content-wrapper">
    <div class="card">
        <h2>Edit Client</h2>

        <?php if($fmsg != ""): ?>
            <div class="alert-error"><?= htmlspecialchars($fmsg) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Client ID (cannot edit)</label>
                <input type="text" value="<?= htmlspecialchars($client['client_id']) ?>" disabled>
            </div>

            <div class="form-group">
                <label>Client Name *</label>
                <input type="text" name="client_name" value="<?= htmlspecialchars($client['client_name']) ?>" required>
            </div>

            <div class="form-group">
                <label>Contact Number</label>
                <input type="text" name="contact_number" value="<?= htmlspecialchars($client['contact_number']) ?>">
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="text" name="email" value="<?= htmlspecialchars($client['email']) ?>">
            </div>

            <div class="form-group">
                <label>CNIC Number</label>
                <input type="text" name="cnic_no" value="<?= htmlspecialchars($client['cnic_no']) ?>">
            </div>

            <div class="form-group">
                <label>Address</label>
                <textarea name="address"><?= htmlspecialchars($client['address']) ?></textarea>
            </div>

            <button type="submit" name="update_client" class="btn-submit">Update Client</button>
            <a href="list_clients.php" class="btn-back">← Back to List</a>
        </form>
    </div>
</div>

<?php include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/footer.php'); ?>
