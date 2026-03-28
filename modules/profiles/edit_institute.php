<?php
// edit_institute.php
include('../../config/config.php');
include('../../includes/auth_check.php');

$success = "";
$error = "";

// Get institute ID from GET
$institute_id = (int)($_GET['id'] ?? 0);

if ($institute_id <= 0) {
    die("Invalid Institute ID");
}

// Fetch existing institute data
$stmt = $conn->prepare("SELECT * FROM institutes WHERE institute_id = ? LIMIT 1");
$stmt->bind_param("i", $institute_id);
$stmt->execute();
$result = $stmt->get_result();
$institute = $result->fetch_assoc();
$stmt->close();

if (!$institute) {
    die("Institute not found");
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $institute_name   = trim($_POST['institute_name'] ?? '');
    $contact_number   = trim($_POST['contact_number'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $address          = trim($_POST['address'] ?? '');

    if (empty($institute_name)) {
        $error = "Institute Name is required!";
    } else {
        $stmt = $conn->prepare("
            UPDATE institutes SET
            institute_name = ?,
            contact_number = ?,
            email = ?,
            address = ?
            WHERE institute_id = ?
        ");
        $stmt->bind_param("ssssi",
            $institute_name,
            $contact_number,
            $email,
            $address,
            $institute_id
        );

        if ($stmt->execute()) {
            $success = "Institute updated successfully!";
            // Refresh data
            $institute['institute_name'] = $institute_name;
            $institute['contact_number'] = $contact_number;
            $institute['email'] = $email;
            $institute['address'] = $address;
        } else {
            $error = "Database Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

include('../../includes/header.php');
include('../../includes/sidebar_ar.php');
?>

<div style="height:80px;"></div>
<div class="main-content" style="margin-left:220px; padding:20px; min-height:100vh;">
    <div style="max-width:600px; margin:auto; background:#fff; padding:30px; border-radius:8px; 
        box-shadow:0 4px 15px rgba(0,0,0,0.1);">

        <center><img src="../../assets/images/logo.png" alt="Logo" class="page-logo" width="110px" height="100px" style="margin:20px ;"></center>
        <h2 style="text-align:center;">Edit Institute</h2>

        <?php if (!empty($success)): ?>
            <div style="background:#c8e6c9; color:#256029; padding:10px; border-radius:5px; margin-bottom:15px; text-align:center;">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div style="background:#ffcdd2; color:#b71c1c; padding:10px; border-radius:5px; margin-bottom:15px; text-align:center;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div style="margin-bottom:15px;">
                <label>INS</label>
                <input type="text" value="<?= htmlspecialchars($institute['INS']) ?>" disabled
                       style="width:100%; padding:10px; border:1px solid #ccc; border-radius:5px;">
            </div>

            <div style="margin-bottom:15px;">
                <label>Institute Name *</label>
                <input type="text" name="institute_name" required 
                       value="<?= htmlspecialchars($institute['institute_name']) ?>"
                       style="width:100%; padding:10px; border:1px solid #ccc; border-radius:5px;">
            </div>

            <div style="margin-bottom:15px;">
                <label>Contact Number</label>
                <input type="text" name="contact_number" 
                       value="<?= htmlspecialchars($institute['contact_number']) ?>"
                       style="width:100%; padding:10px; border:1px solid #ccc; border-radius:5px;">
            </div>

            <div style="margin-bottom:15px;">
                <label>Email</label>
                <input type="email" name="email" 
                       value="<?= htmlspecialchars($institute['email']) ?>"
                       style="width:100%; padding:10px; border:1px solid #ccc; border-radius:5px;">
            </div>

            <div style="margin-bottom:15px;">
                <label>Address</label>
                <textarea name="address" rows="3"
                          style="width:100%; padding:10px; border:1px solid #ccc; border-radius:5px;"><?= htmlspecialchars($institute['address']) ?></textarea>
            </div>

            <button type="submit"
                    style="width:100%; padding:12px; background:#4CAF50; color:white; border:none; 
                    border-radius:5px; cursor:pointer; font-size:16px;">
                Update Institute
            </button>

        </form>
    </div>
</div>

<?php include('../../includes/footer.php'); ?>
