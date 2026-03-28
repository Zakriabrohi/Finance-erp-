<?php
include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/auth_check.php');
include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/config/config.php');
include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/header.php');
include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/sidebar_ar.php'); // <--- CONNECT SIDEBAR

if (!isset($_GET['type']) || !isset($_GET['id'])) {
    die("Invalid Request!");
}

$type = $_GET['type'];   // client / supplier
$id   = intval($_GET['id']);

if ($type == "client") {
    $stmt = $conn->prepare("SELECT * FROM clients WHERE client_id = ?");
} else if ($type == "supplier") {
    $stmt = $conn->prepare("SELECT * FROM suppliers WHERE supplier_id = ?");
} else {
    die("Invalid Type!");
}

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Record Not Found!");
}

$data = $result->fetch_assoc();
$stmt->close();
?>

<style>
    /* Layout */
    .content-wrapper {
        margin-left: 260px;
        padding: 40px;
        margin-top: 70px;
        font-family: 'Segoe UI', sans-serif;
    }

    .profile-card {
        background: #fff;
        padding: 35px;
        border-radius: 14px;
        box-shadow: 0px 5px 18px rgba(0, 0, 0, 0.10);
        max-width: 900px;
        margin: auto;
        border-top: 5px solid #1976D2;
    }

    /* Header */
    .profile-header {
        text-align: center;
        margin-bottom: 30px;
    }

    .profile-header h2 {
        font-size: 28px;
        font-weight: 600;
        color: #333;
    }

    /* Info Grid */
    .info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 25px 40px;
    }

    .info-box {
        background: #f9f9f9;
        padding: 15px 18px;
        border-radius: 10px;
        border-left: 4px solid #1976D2;
    }

    .field-title {
        font-size: 13px;
        font-weight: 600;
        color: #555;
        text-transform: uppercase;
        margin-bottom: 5px;
    }

    .field-value {
        font-size: 15px;
        color: #222;
        font-weight: 500;
    }

    /* Back Button */
    .btn-back {
        display: inline-block;
        margin-top: 35px;
        background: #1976D2;
        color: white;
        padding: 10px 20px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 14px;
        transition: 0.2s;
    }

    .btn-back:hover {
        background: #125a9c;
    }
</style>

<div class="content-wrapper">
    <div class="profile-card">

        <div class="profile-header">
            <h2><?= ucfirst($type) ?> Profile</h2>
        </div>

        <div class="info-grid">

            <?php if ($type == "client"): ?>

                <div class="info-box">
                    <div class="field-title">Client Name</div>
                    <div class="field-value"><?= htmlspecialchars($data['client_name']) ?></div>
                </div>
                <div class="info-box">
                    <div class="field-title">Contact Number</div>
                    <div class="field-value"><?= htmlspecialchars($data['contact_number']) ?></div>
                </div>
                <div class="info-box">
                    <div class="field-title">Email</div>
                    <div class="field-value"><?= htmlspecialchars($data['email']) ?></div>
                </div>
                <div class="info-box"  >
                    <div class="field-title">Address</div>
                    <div class="field-value"><?= htmlspecialchars($data['address']) ?></div>
                </div>
                <!-- <div class="info-box">
                    <div class="field-title">Company</div>
                    <div class="field-value"><?= htmlspecialchars($data['company_name']) ?></div>
                </div> -->
                <!-- <div class="info-box">
                    <div class="field-title">Opening Balance</div>
                    <div class="field-value"><?= number_format($data['opening_balance'], 2) ?></div>
                </div> -->






            <?php else: ?>

                <div class="info-box">
                    <div class="field-title">Supplier Name</div>
                    <div class="field-value"><?= htmlspecialchars($data['supplier_name']) ?></div>
                </div>

                <!-- <div class="info-box">
                    <div class="field-title">Company</div>
                    <div class="field-value"><?= htmlspecialchars($data['company_name']) ?></div>
                </div> -->

                <div class="info-box">
                    <div class="field-title">Contact Number</div>
                    <div class="field-value"><?= htmlspecialchars($data['contact_number']) ?></div>
                </div>

                <div class="info-box">
                    <div class="field-title">Email</div>
                    <div class="field-value"><?= htmlspecialchars($data['email']) ?></div>
                </div>

           
                <!-- <div class="info-box">
                    <div class="field-title">Opening Balance</div>
                    <div class="field-value"><?= number_format($data['opening_balance'], 2) ?></div>
                </div> -->

                <div class="info-box" >
                    <div class="field-title">Address</div>
                    <div class="field-value"><?= htmlspecialchars($data['address']) ?></div>
                </div>

            <?php endif; ?>

        </div>

        <a href="<?= ($type == 'client' ? 'list_clients.php' : 'list_suppliers.php') ?>" class="btn-back">
            ← Back to List
        </a>

    </div>
</div>

<?php include($_SERVER['DOCUMENT_ROOT'] . '/finance-erp/includes/footer.php'); ?>