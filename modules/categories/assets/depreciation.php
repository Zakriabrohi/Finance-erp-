<?php
// depreciation.php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/auth_check.php';

// ======================
// ROLE CHECK
// ======================
$user_role = $_SESSION['user_role'] ?? '';
if (!in_array($user_role, ['Admin', 'Accountant'])) {
    echo "<div class='content'><h2>Access Denied</h2></div>";
    exit;
}

/*
|--------------------------------------------------------------------------
| CORRECT & PROFESSIONAL DEPRECIATION FUNCTION
|--------------------------------------------------------------------------
| Uses SYSTEM DATE (Laptop / Server time)
| Straight-line method
| Time based (days → years)
| Automatically increases depreciation every year
*/
function calculateDepreciation($cost, $useful_life, $purchase_date)
{
    if ($useful_life <= 0 || $cost <= 0) {
        return [0, 0, $cost];
    }

    // Straight line depreciation rate
    $depreciation_rate = round(100 / $useful_life, 2);

    $purchase = new DateTime($purchase_date);
    $today    = new DateTime(); // SYSTEM DATE (Laptop / Server)

    // If purchase date is in future
    if ($purchase > $today) {
        return [$depreciation_rate, 0, $cost];
    }

    // Days used
    $days_used = $purchase->diff($today)->days;

    // Convert days to years (accurate)
    $years_used = $days_used / 365;

    // Accumulated depreciation
    $accumulated = $cost * ($depreciation_rate / 100) * $years_used;

    // Never exceed cost
    if ($accumulated > $cost) {
        $accumulated = $cost;
    }

    $accumulated = round($accumulated, 2);
    $net_value   = round($cost - $accumulated, 2);

    return [$depreciation_rate, $accumulated, $net_value];
}

// ======================
// FETCH ASSETS
// ======================
$result = $conn->query("SELECT * FROM assets ORDER BY purchase_date ASC");
if (!$result) {
    die("Error fetching assets: " . $conn->error);
}

// ======================
// UPDATE ASSET (MANUAL EDIT)
// ======================
$update_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_asset'])) {

    $asset_id      = intval($_POST['asset_id']);
    $cost          = floatval($_POST['cost']);
    $useful_life   = intval($_POST['useful_life']);
    $purchase_date = $_POST['purchase_date'];
    $status        = $_POST['status'];

    list($dep_rate, $accum_dep, $net_val) =
        calculateDepreciation($cost, $useful_life, $purchase_date);

    $stmt = $conn->prepare("
        UPDATE assets 
        SET 
            cost = ?,
            useful_life = ?,
            depreciation_rate = ?,
            accumulated_depreciation = ?,
            net_book_value = ?,
            purchase_date = ?,
            status = ?
        WHERE asset_id = ?
    ");

    $stmt->bind_param(
        "iddddssi",
        $cost,
        $useful_life,
        $dep_rate,
        $accum_dep,
        $net_val,
        $purchase_date,
        $status,
        $asset_id
    );

    if ($stmt->execute()) {
        $update_msg = "Asset depreciation updated successfully (Auto by system date)";
    } else {
        $update_msg = "Update failed: " . $stmt->error;
    }
}
?>

<?php require '../../../includes/header.php'; ?>
<?php require '../../../includes/sidebar_ap.php'; ?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
.content-wrapper { margin-left:240px; padding:25px; }
.card {
    border-radius:10px;
    box-shadow:0 6px 20px rgba(0,0,0,0.08);
}
.table th, .table td {
    vertical-align: middle;
    font-size: 14px;
}
</style>

<div class="content-wrapper">
    <div class="card p-4">
        <h4 class="mb-3">Assets Depreciation (Auto – System Time)</h4>

        <?php if ($update_msg): ?>
            <div class="alert alert-info"><?= htmlspecialchars($update_msg) ?></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Asset Name</th>
                        <th>Category</th>
                        <th>Cost</th>
                        <th>Useful Life (yrs)</th>
                        <th>Depreciation %</th>
                        <th>Accumulated Depreciation</th>
                        <th>Net Book Value</th>
                        <th>Purchase Date</th>
                        <th>Status</th>
                        <th>Update</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $sn = 1;
                while ($asset = $result->fetch_assoc()):
                    list($dep_rate, $accum_dep, $net_val) =
                        calculateDepreciation(
                            $asset['cost'],
                            $asset['useful_life'],
                            $asset['purchase_date']
                        );
                ?>
                    <tr>
                        <td><?= $sn++ ?></td>
                        <td><?= htmlspecialchars($asset['asset_name']) ?></td>
                        <td><?= htmlspecialchars($asset['asset_category']) ?></td>
                        <td><?= number_format($asset['cost'], 2) ?></td>
                        <td><?= $asset['useful_life'] ?></td>
                        <td><?= $dep_rate ?>%</td>
                        <td><?= number_format($accum_dep, 2) ?></td>
                        <td><?= number_format($net_val, 2) ?></td>
                        <td><?= date('d-m-Y', strtotime($asset['purchase_date'])) ?></td>
                        <td>
                            <span class="badge bg-<?= $asset['status']=='Disposed'?'secondary':'success' ?>">
                                <?= $asset['status'] ?>
                            </span>
                        </td>
                        <td>
                            <form method="post" class="d-grid gap-1">
                                <input type="hidden" name="asset_id" value="<?= $asset['asset_id'] ?>">

                                <input type="number" step="0.01" name="cost"
                                       class="form-control form-control-sm"
                                       value="<?= $asset['cost'] ?>" required>

                                <input type="number" name="useful_life"
                                       class="form-control form-control-sm"
                                       value="<?= $asset['useful_life'] ?>" required>

                                <input type="date" name="purchase_date"
                                       class="form-control form-control-sm"
                                       value="<?= $asset['purchase_date'] ?>" required>

                                <select name="status" class="form-select form-select-sm">
                                    <option value="Active" <?= $asset['status']=='Active'?'selected':'' ?>>Active</option>
                                    <option value="Disposed" <?= $asset['status']=='Disposed'?'selected':'' ?>>Disposed</option>
                                </select>

                                <button type="submit" name="update_asset"
                                        class="btn btn-sm btn-primary">
                                    Update
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <small class="text-muted">
            ✔ Depreciation auto-calculated using system date (Laptop / Server time)<br>
            ✔ No manual year entry required<br>
            ✔ Straight-line method (Accounting standard)
        </small>
    </div>
</div>

<?php require '../../../includes/footer.php'; ?>
