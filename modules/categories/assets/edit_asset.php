<?php
// edit_asset.php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/auth_check.php';

// Role check
$user_role = $_SESSION['user_role'] ?? '';
if (!in_array($user_role, ['Admin', 'Accountant'])) {
    echo "<div class='content'><h2>Access Denied</h2></div>";
    exit;
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrf_token = $_SESSION['csrf_token'];

// Helper
function safe_post($k, $d=null) { return $_POST[$k] ?? $d; }

// Get asset ID
$asset_id = intval($_GET['id'] ?? 0);
if ($asset_id <= 0) {
    die("Invalid asset ID");
}

// Fetch asset
$stmt = $conn->prepare("SELECT * FROM assets WHERE asset_id=?");
$stmt->bind_param("i", $asset_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 0) die("Asset not found");
$asset = $result->fetch_assoc();

// Save updates
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_asset'])) {
    if (!hash_equals($_SESSION['csrf_token'], safe_post('csrf_token',''))) {
        die("Invalid CSRF token.");
    }

    $asset_name = trim(safe_post('asset_name',''));
    $asset_category = trim(safe_post('asset_category',''));
    $purchase_date = trim(safe_post('purchase_date',''));
    $cost = floatval(safe_post('cost',0));
    $useful_life = intval(safe_post('useful_life',0));
    $status = trim(safe_post('status','Active'));

    if ($asset_name === '') $errors[] = "Asset name is required.";
    if ($asset_category === '') $errors[] = "Asset category is required.";
    if (empty($purchase_date)) $errors[] = "Purchase date is required.";
    if ($cost <= 0) $errors[] = "Cost must be greater than 0.";
    if ($useful_life <= 0) $errors[] = "Useful life must be greater than 0.";

    // Depreciation Calculations
    $depreciation_rate = $useful_life > 0 ? round(100 / $useful_life, 2) : 0;
    $years_used = max(0, date('Y') - date('Y', strtotime($purchase_date)));
    $accumulated_depreciation = round($cost * ($depreciation_rate/100) * $years_used, 2);
    $net_book_value = round($cost - $accumulated_depreciation, 2);

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE assets SET asset_name=?, asset_category=?, purchase_date=?, cost=?, useful_life=?, status=?, depreciation_rate=?, accumulated_depreciation=?, net_book_value=? WHERE asset_id=?");
        $stmt->bind_param("sssdissddd",
            $asset_name, $asset_category, $purchase_date, $cost, $useful_life, $status, $depreciation_rate, $accumulated_depreciation, $net_book_value, $asset_id
        );
        if ($stmt->execute()) {
            header("Location: list_assets.php?msg=asset_updated");
            exit;
        } else $errors[] = "Update failed: ".$stmt->error;
    }
}

// Fetch categories for dropdown
$categories_res = $conn->query("SELECT DISTINCT asset_category FROM assets ORDER BY asset_category ASC");

// Header & sidebar
require_once '../../../includes/header.php';
require_once '../../../includes/sidebar_ap.php';
?>

<div class="content-wrapper">
    <div class="card p-4">
        <h4 class="mb-3">Edit Asset</h4>

        <?php if(!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf_token)?>">

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label>Asset Name</label>
                    <input type="text" name="asset_name" class="form-control" value="<?=htmlspecialchars($asset['asset_name'])?>" required>
                </div>
                <div class="col-md-4">
                    <label>Asset Category</label>
                    <select name="asset_category" class="form-select" required>
                        <option value="">Select Category</option>
                        <?php while($c = $categories_res->fetch_assoc()): ?>
                            <option value="<?=htmlspecialchars($c['asset_category'])?>" <?= $asset['asset_category']==$c['asset_category']?'selected':'' ?>>
                                <?=htmlspecialchars($c['asset_category'])?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label>Status</label>
                    <select name="status" class="form-select">
                        <option value="Active" <?=$asset['status']=='Active'?'selected':''?>>Active</option>
                        <option value="Disposed" <?=$asset['status']=='Disposed'?'selected':''?>>Disposed</option>
                    </select>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label>Purchase Date</label>
                    <input type="date" name="purchase_date" class="form-control" value="<?=$asset['purchase_date']?>" required>
                </div>
                <div class="col-md-3">
                    <label>Cost</label>
                    <input type="number" name="cost" class="form-control" step="0.01" value="<?=$asset['cost']?>" required>
                </div>
                <div class="col-md-3">
                    <label>Useful Life (years)</label>
                    <input type="number" name="useful_life" class="form-control" value="<?=$asset['useful_life']?>" min="1" required>
                </div>
                <div class="col-md-3">
                    <label>Depreciation Rate (%)</label>
                    <input type="text" id="depreciation_rate" class="form-control" value="<?=$asset['depreciation_rate']?>" readonly>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label>Accumulated Depreciation</label>
                    <input type="text" id="accumulated_depreciation" class="form-control" value="<?=$asset['accumulated_depreciation']?>" readonly>
                </div>
                <div class="col-md-3">
                    <label>Net Book Value</label>
                    <input type="text" id="net_book_value" class="form-control" value="<?=$asset['net_book_value']?>" readonly>
                </div>
            </div>

            <button type="submit" name="update_asset" class="btn btn-primary w-100">💾 Update Asset</button>
        </form>
    </div>
</div>

<script>
const costInput = document.querySelector('input[name="cost"]');
const lifeInput = document.querySelector('input[name="useful_life"]');
const purchaseInput = document.querySelector('input[name="purchase_date"]');

function recalcDepreciation(){
    const cost = parseFloat(costInput.value) || 0;
    const life = parseInt(lifeInput.value) || 1;
    const purchase = new Date(purchaseInput.value);
    if (!purchase.getFullYear()) return;

    const depreciation_rate = life > 0 ? (100 / life) : 0;
    const now = new Date();
    let years_used = now.getFullYear() - purchase.getFullYear();
    if (years_used < 0) years_used = 0;

    const accumulated = cost * (depreciation_rate/100) * years_used;
    const nbv = cost - accumulated;

    document.getElementById('depreciation_rate').value = depreciation_rate.toFixed(2);
    document.getElementById('accumulated_depreciation').value = accumulated.toFixed(2);
    document.getElementById('net_book_value').value = nbv.toFixed(2);
}

[costInput, lifeInput, purchaseInput].forEach(i=>i.addEventListener('input', recalcDepreciation));
</script>

<?php require '../../../includes/footer.php'; ?>
