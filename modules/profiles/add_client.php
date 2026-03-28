<?php
// config first
include('../../config/config.php');

$success = "";
$error = "";

// SAFE UNIQUE CNI GENERATOR
function generateUniqueCNI($conn) {
    $res = $conn->query("
        SELECT MAX(CAST(SUBSTRING_INDEX(CNI,'_',-1) AS UNSIGNED)) AS last_num 
        FROM clients
        WHERE CNI LIKE 'CNI_%'
    ");
    $row = $res->fetch_assoc();
    $lastNumber = $row['last_num'] ? (int)$row['last_num'] : 0;
    $nextNumber = $lastNumber + 1;
    return "CNI_" . $nextNumber;
}

// SAFE UNIQUE SUPPLIER ID GENERATOR
function generateUniqueSID($conn) {
    $res = $conn->query("
        SELECT MAX(CAST(SUBSTRING_INDEX(S_id,'_',-1) AS UNSIGNED)) AS last_num 
        FROM suppliers
        WHERE S_id LIKE 'SNI_%'
    ");
    $row = $res->fetch_assoc();
    $lastNumber = $row['last_num'] ? (int)$row['last_num'] : 0;
    $nextNumber = $lastNumber + 1;
    return "SNI_" . $nextNumber;
}

// POST handling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $profile_type   = $_POST['profile_type'] ?? '';
    $client_name    = trim($_POST['client_name'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $cnic_no        = trim($_POST['cnic_no'] ?? '');
    $email          = trim($_POST['email'] ?? '');
    $address        = trim($_POST['address'] ?? '');

    if (empty($profile_type) || !in_array($profile_type, ['client', 'supplier'])) {
        $error = "Please select a valid profile type.";
    } elseif (empty($client_name)) {
        $error = "Name is required!";
    } else {
        $conn->begin_transaction();
        try {
            if ($profile_type === "client") {
                $CNI = generateUniqueCNI($conn);

                $stmt = $conn->prepare("
                    INSERT INTO clients (CNI, client_name, contact_number, email, address, cnic_no)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->bind_param("ssssss", $CNI, $client_name, $contact_number, $email, $address, $cnic_no);
                if (!$stmt->execute()) throw new Exception("Database Error: " . $stmt->error);
                $stmt->close();
                $conn->commit();
                header("location:list_clients.php");
                exit;
            }

            if ($profile_type === "supplier") {
                $S_id = generateUniqueSID($conn);

                $stmt = $conn->prepare("
                    INSERT INTO suppliers (S_id, supplier_name, contact_number, email, address, cnic_no)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->bind_param("ssssss", $S_id, $client_name, $contact_number, $email, $address, $cnic_no);
                if (!$stmt->execute()) throw new Exception("Database Error: " . $stmt->error);
                $stmt->close();
                $conn->commit();
                header("location:list_suppliers.php");
                exit;
            }

        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

// Include header and sidebar
include('../../includes/header.php');
include('../../includes/sidebar_ar.php');
?>

<style>
.content-wrapper {
    margin-left: 260px;
    padding: 40px;
    margin-top: 70px;
    font-family: 'Segoe UI', sans-serif;
}
.card {
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    max-width: 600px;
    margin: auto;
}
.card h2 {
    text-align: center;
    margin-bottom: 25px;
    color: #333;
}
.form-group { margin-bottom: 15px; }
.form-group label {
    display: block;
    font-weight: 600;
    margin-bottom: 5px;
    color: #555;
}
.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 14px;
}
button.btn-submit {
    width: 100%;
    padding: 12px;
    background: #1976D2;
    color: #fff;
    border: none;
    border-radius: 6px;
    font-size: 16px;
    cursor: pointer;
    transition: 0.2s;
}
button.btn-submit:hover { background: #125a9c; }
.alert-error {
    background: #ffcdd2;
    color: #b71c1c;
    padding: 10px;
    border-radius: 5px;
    margin-bottom: 15px;
    text-align: center;
}
</style>

<div class="content-wrapper">
    <div class="card">
        <h2>Add Profile</h2>

        <?php if (!empty($error)): ?>
            <div class="alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Profile Type *</label>
                <select name="profile_type" required>
                    <option value="">-- Select Type --</option>
                    <option value="client">Client Profile</option>
                    <option value="client">INSTITUTE</option>
                    <option value="supplier">Supplier Profile</option>
                </select>
            </div>

            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="client_name" required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email">
            </div>

            <div class="form-group">
                <label>Contact Number</label>
                <input type="text" name="contact_number">
            </div>

            <div class="form-group">
                <label>CNIC Number</label>
                <input type="text" name="cnic_no">
            </div>

            <div class="form-group">
                <label>Address</label>
                <textarea name="address" rows="3"></textarea>
            </div>

            <button type="submit" class="btn-submit">Save Profile</button>
        </form>
    </div>
</div>

<?php include('../../includes/footer.php'); ?>
