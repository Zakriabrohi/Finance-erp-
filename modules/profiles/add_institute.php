<?php
include('../../config/config.php');

$success = "";
$error = "";

/* AUTO GENERATE UNIQUE ID */
function generateUniqueID($conn, $table, $column, $prefix) {
    $result = $conn->query(
        "SELECT $column FROM $table 
         WHERE $column LIKE '".$conn->real_escape_string($prefix)."\_%' 
         ORDER BY $column DESC LIMIT 1"
    );

    if ($result && $row = $result->fetch_assoc()) {
        if (preg_match('/_(\d+)$/', $row[$column], $match)) {
            $lastNumber = (int)$match[1];
        } else {
            $lastNumber = 0;
        }
        $nextID = $lastNumber + 1;
    } else {
        $nextID = 1;
    }

    return $prefix . "_" . $nextID;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $profile_type        = $_POST['profile_type'] ?? '';
    $institute_name      = trim($_POST['institute_name'] ?? '');
    $contact_person_name = trim($_POST['contact_person_name'] ?? '');
    $ntn_number          = trim($_POST['ntn_number'] ?? '');
    $contact_number      = trim($_POST['contact_number'] ?? null);
    $email               = trim($_POST['email'] ?? null);
    $address             = trim($_POST['address'] ?? null);

    if ($profile_type !== 'institute') {
        $error = "Please select a valid profile type.";
    } elseif (empty($institute_name)) {
        $error = "Institute Name is required!";
    } elseif (empty($contact_person_name)) {
        $error = "Contact Person Name is required!";
    } elseif (empty($ntn_number)) {
        $error = "NTN Number is required!";
    } else {

        $conn->begin_transaction();

        try {
            $tries = 0;
            do {
                $INS = generateUniqueID($conn, "institutes", "INS", "INS");
                $chk = $conn->prepare("SELECT 1 FROM institutes WHERE INS = ? LIMIT 1");
                $chk->bind_param("s", $INS);
                $chk->execute();
                $chk->store_result();
                $exists = $chk->num_rows > 0;
                $chk->close();
                $tries++;
            } while ($exists && $tries < 5);

            if ($exists) {
                throw new Exception("Unable to generate unique Institute ID.");
            }

            $res = $conn->query("SELECT MAX(user_id) AS last FROM institutes");
            $row = $res ? $res->fetch_assoc() : null;
            $user_id = ($row && $row['last']) ? ((int)$row['last'] + 1) : 1;

            $stmt = $conn->prepare("
                INSERT INTO institutes
                (INS, institute_name, contact_person_name, ntn_number, contact_number, email, address, user_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "sssssssi",
                $INS,
                $institute_name,
                $contact_person_name,
                $ntn_number,
                $contact_number,
                $email,
                $address,
                $user_id
            );

            $stmt->execute();
            $stmt->close();

            $conn->commit();
            header("location:list_institutes.php?success=Institute Added Successfully");
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

include('../../includes/header.php');
include('../../includes/sidebar_ar.php');
?>

<div style="height:80px;"></div>

<div class="main-content" style="margin-left:220px; padding:20px; min-height:100vh;">
    <div style="max-width:600px; margin:auto; background:#fff; padding:30px; border-radius:8px;
        box-shadow:0 4px 15px rgba(0,0,0,0.1);">

        <center>
            <img src="../../assets/images/logo.png" width="110" height="100" style="margin:20px;">
        </center>

        <h2 style="text-align:center;">Add Institute</h2>

        <?php if ($error): ?>
            <div style="background:#ffcdd2; color:#b71c1c; padding:10px; border-radius:5px; margin-bottom:15px; text-align:center;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div style="margin-bottom:15px;">
                <label>Select Profile Type *</label>
                <select name="profile_type" required
                    style="width:100%; padding:10px; border:1px solid #ccc; border-radius:5px;">
                    <option value="">-- Select Type --</option>
                    <option value="institute">Institute Profile</option>
                </select>
            </div>

            <div style="margin-bottom:15px;">
                <label>Institute Name *</label>
                <input type="text" name="institute_name" required
                    style="width:100%; padding:10px; border:1px solid #ccc; border-radius:5px;">
            </div>

            <div style="margin-bottom:15px;">
                <label>Contact Person Name *</label>
                <input type="text" name="contact_person_name" required
                    style="width:100%; padding:10px; border:1px solid #ccc; border-radius:5px;">
            </div>

            <div style="margin-bottom:15px;">
                <label>NTN Number *</label>
                <input type="text" name="ntn_number" required
                    style="width:100%; padding:10px; border:1px solid #ccc; border-radius:5px;">
            </div>

            <div style="margin-bottom:15px;">
                <label>Contact Number</label>
                <input type="text" name="contact_number"
                    style="width:100%; padding:10px; border:1px solid #ccc; border-radius:5px;">
            </div>

            <div style="margin-bottom:15px;">
                <label>Email</label>
                <input type="email" name="email"
                    style="width:100%; padding:10px; border:1px solid #ccc; border-radius:5px;">
            </div>

            <div style="margin-bottom:15px;">
                <label>Address</label>
                <textarea name="address" rows="3"
                    style="width:100%; padding:10px; border:1px solid #ccc; border-radius:5px;"></textarea>
            </div>

            <button type="submit"
                style="width:100%; padding:12px; background:#4CAF50; color:white; border:none;
                border-radius:5px; cursor:pointer; font-size:16px;">
                Save Institute
            </button>

        </form>
    </div>
</div>

<?php include('../../includes/footer.php'); ?>