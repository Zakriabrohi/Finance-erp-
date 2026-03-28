<?php
// config first (no output before possible header redirect)
include('../../config/config.php');

$success = "";
$error = "";

// AUTO GENERATE UNIQUE ID FUNCTION
function generateUniqueID($conn, $table, $column, $prefix)
{
    $result = $conn->query("SELECT $column FROM $table WHERE $column LIKE '" . $conn->real_escape_string($prefix) . "\_%' ORDER BY $column DESC LIMIT 1");
    if ($result && $row = $result->fetch_assoc()) {
        if (preg_match('/_(\d+)$/', $row[$column], $match)) $lastNumber = (int)$match[1];
        else $lastNumber = 0;
        $nextID = $lastNumber + 1;
    } else $nextID = 1;
    return $prefix . "_" . $nextID;
}

// POST handling BEFORE header include
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $profile_type   = $_POST['profile_type'] ?? '';
    $client_name    = trim($_POST['client_name'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? null);
    $cnic_no        = trim($_POST['cnic_no'] ?? null);
    $email          = trim($_POST['email'] ?? null);
    $address        = trim($_POST['address'] ?? null);

    if (empty($profile_type) || !in_array($profile_type, ['client', 'supplier'])) {
        $error = "Please select a valid profile type.";
    } elseif (empty($client_name)) {
        $error = "Name is required!";
    } else {
        $conn->begin_transaction();
        try {
            if ($profile_type === "client") {

                // AUTO GENERATE CNI_x
                $tries = 0;
                do {
                    $CNI = generateUniqueID($conn, "clients", "CNI", "CNI");
                    $chk = $conn->prepare("SELECT 1 FROM clients WHERE CNI = ? LIMIT 1");
                    $chk->bind_param("s", $CNI);
                    $chk->execute();
                    $chk->store_result();
                    $exists = $chk->num_rows > 0;
                    $chk->close();
                    $tries++;
                } while ($exists && $tries < 5);

                if ($exists) throw new Exception("Unable to generate unique CNI. Try again.");

                $stmt = $conn->prepare("INSERT INTO clients (CNI, client_name, contact_number, email, address , cnic_no) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssss", $CNI, $client_name, $contact_number, $email, $address ,$cnic_no  );
                if (!$stmt->execute()) throw new Exception("Database Error: " . $stmt->error);
                $stmt->close();
                $conn->commit();
                header("location:list_clients.php");
                exit;
            }

            if ($profile_type === "supplier") {
                $tries = 0;
                do {
                    $S_id = generateUniqueID($conn, "suppliers", "S_id", "SNI");
                    $chk = $conn->prepare("SELECT 1 FROM suppliers WHERE S_id = ? LIMIT 1");
                    $chk->bind_param("s", $S_id);
                    $chk->execute();
                    $chk->store_result();
                    $exists = $chk->num_rows > 0;
                    $chk->close();
                    $tries++;
                } while ($exists && $tries < 5);

                if ($exists) throw new Exception("Unable to generate unique Supplier ID. Try again.");

                $stmt = $conn->prepare("INSERT INTO suppliers (S_id, supplier_name, contact_number, email, address, cnic_no) VALUES (?, ?, ?, ?, ?, ?)");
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

    .form-group {
        margin-bottom: 15px;
    }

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

    button.btn-submit:hover {
        background: #125a9c;
    }

    .alert-success {
        background: #c8e6c9;
        color: #256029;
        padding: 10px;
        border-radius: 5px;
        margin-bottom: 15px;
        text-align: center;
    }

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