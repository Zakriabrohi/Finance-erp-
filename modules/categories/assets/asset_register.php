<?php
// asset_register.php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/auth_check.php';

// Role check
$user_role = $_SESSION['user_role'] ?? '';
if (!in_array($user_role, ['Admin', 'Accountant', 'Auditor'])) {
    echo "<div class='content'><h2>Access Denied</h2></div>";
    exit;
}

// Helper function for depreciation
function calculateDepreciation($cost, $useful_life, $purchase_date) {
    $depreciation_rate = $useful_life > 0 ? round(100 / $useful_life, 2) : 0;
    $years_used = max(0, date('Y') - date('Y', strtotime($purchase_date)));
    $accumulated = round($cost * ($depreciation_rate / 100) * $years_used, 2);
    $net_value = round($cost - $accumulated, 2);
    return [$depreciation_rate, $accumulated, $net_value];
}

// Fetch all assets
$result = $conn->query("SELECT * FROM assets ORDER BY purchase_date ASC");
if (!$result) die("Error fetching assets: " . $conn->error);
?>

<?php require '../../../includes/header.php'; ?>
<?php require '../../../includes/sidebar_ap.php'; ?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
.content-wrapper { margin-left:240px; padding:25px; }
.card { border-radius:8px; box-shadow:0 6px 18px rgba(0,0,0,0.06); }
.table th, .table td { vertical-align: middle; }
</style>

<div class="content-wrapper">
    <div class="card p-4">
        <h4 class="mb-3">Asset Register</h4>

        <table class="table table-bordered table-hover">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Asset Name</th>
                    <th>Category</th>
                    <th>Purchase Date</th>
                    <th>Cost</th>
                    <th>Useful Life (yrs)</th>
                    <th>Depreciation Rate (%)</th>
                    <th>Accumulated Depreciation</th>
                    <th>Net Book Value</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php $sn=1; while($asset = $result->fetch_assoc()):
                    list($dep_rate, $accum_dep, $net_val) = calculateDepreciation($asset['cost'], $asset['useful_life'], $asset['purchase_date']);
                ?>
                <tr>
                    <td><?=$sn++?></td>
                    <td><?=htmlspecialchars($asset['asset_name'])?></td>
                    <td><?=htmlspecialchars($asset['asset_category'])?></td>
                    <td><?=$asset['purchase_date']?></td>
                    <td><?=number_format($asset['cost'],2)?></td>
                    <td><?=$asset['useful_life']?></td>
                    <td><?=$dep_rate?></td>
                    <td><?=number_format($accum_dep,2)?></td>
                    <td><?=number_format($net_val,2)?></td>
                    <td><?=$asset['status']?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <button class="btn btn-sm btn-secondary mt-3" onclick="window.print()">🖨 Print Register</button>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<?php require '../../../includes/footer.php'; ?>
