<?php
// list_assets.php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/auth_check.php';

// Role check
$user_role = $_SESSION['user_role'] ?? '';
if (!in_array($user_role, ['Admin', 'Accountant'])) {
    echo "<div class='content'><h2>Access Denied</h2></div>";
    exit;
}

// Get selected category from URL
$selected_category = $_GET['category'] ?? '';

// Fetch all categories for buttons
$categories_res = $conn->query("SELECT DISTINCT asset_category FROM assets ORDER BY asset_category ASC");

// Fetch assets (filtered if category selected)
if ($selected_category) {
    $stmt = $conn->prepare("SELECT * FROM assets WHERE asset_category = ? ORDER BY purchase_date DESC");
    $stmt->bind_param("s", $selected_category);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT * FROM assets ORDER BY purchase_date DESC");
    if (!$result) die("Error fetching assets: ".$conn->error);
}

// Header & sidebar
require_once '../../../includes/header.php';
require_once '../../../includes/sidebar_ap.php';
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
.content-wrapper { margin-left:240px; padding:25px; }
.card { border-radius:8px; box-shadow:0 6px 18px rgba(0,0,0,0.06); }
.table td, .table th { vertical-align: middle; }
.category-btn { margin:2px; }
</style>

<div class="content-wrapper">
    <div class="card p-4">
        <h4 class="mb-3">Assets List</h4>
        
        <?php if(isset($_GET['msg']) && $_GET['msg'] == 'asset_created'): ?>
            <div class="alert alert-success">Asset added successfully!</div>
        <?php endif; ?>

        <a href="add_asset.php" class="btn btn-success mb-3">➕ Add New Asset</a>

        <!-- Category Filter Buttons -->
        <div class="mb-3">
            <a href="list_assets.php" class="btn btn-outline-primary category-btn <?= $selected_category=='' ? 'active' : '' ?>">All</a>
            <?php while($c = $categories_res->fetch_assoc()): ?>
                <a href="list_assets.php?category=<?= urlencode($c['asset_category']) ?>"
                   class="btn btn-outline-primary category-btn <?= $selected_category == $c['asset_category'] ? 'active' : '' ?>">
                   <?= htmlspecialchars($c['asset_category']) ?>
                </a>
            <?php endwhile; ?>
        </div>

        <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead class="table-light">
                <tr>
                    <th>product_id</th>
                    <th>Asset Name</th>
                    <th>Category</th>
                    <th>Useful Life (yrs)</th>
                    <th>Depreciation Rate (%)</th>
                    <th>Depreciation Rate Amount per Year</th>
                    <th>Accumulated Depreciation</th>
                    <th>Net Book Value</th>     
                    <th>Cost</th>
                    <th>Purchase Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if($result->num_rows == 0): ?>
                <tr><td colspan="12" class="text-center">No assets found.</td></tr>
            <?php else: ?>
                <?php   while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?=htmlspecialchars($row['product_id']) ?></td>
                    <td><?=htmlspecialchars($row['asset_name'])?></td>
                    <td><?=htmlspecialchars($row['asset_category'])?></td>
                    <td><?=number_format($row['useful_life'],0)?></td>
                    <td><?=number_format($row['depreciation_rate'],2)?>%</td>
                    <td><?=number_format($row['depreciation_rate_amount'],2)?></td>
                    <td><?=number_format($row['accumulated_depreciation'],2)?></td>
                    <td><?=number_format($row['net_book_value'],2)?></td>  
                    <td><?=number_format($row['cost'],2)?></td>     
                    <td><?=htmlspecialchars($row['purchase_date'])?></td>
                    <td><?=htmlspecialchars($row['status'])?></td>
                    <td>
                        <a href="edit_asset.php?id=<?=$row['asset_id']?>" class="btn btn-sm btn-primary"> Edit</a>
                        <a href="delete_asset.php?id=<?=$row['asset_id']?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<?php require '../../../includes/footer.php'; ?>
