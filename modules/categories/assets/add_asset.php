<?php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/auth_check.php';
require_once '../../accounting_core/journal_helper.php'; // <-- journal helper

/* ===== ROLE CHECK ===== */
if (!in_array($_SESSION['user_role'] ?? '', ['Admin', 'Accountant'])) {
    die('Access Denied');
}

/* ===== CSRF ===== */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrf_token = $_SESSION['csrf_token'];

function safe_post($k, $d = null)
{
    return $_POST[$k] ?? $d;
}

$errors = [];

/* ===== ADD CATEGORY ===== */
if (isset($_POST['add_category'])) {
    if (!hash_equals($_SESSION['csrf_token'], safe_post('csrf_token'))) die("CSRF Error");

    $new_category = trim(safe_post('new_category'));
    if ($new_category !== '') {
        $stmt = $conn->prepare(
            "INSERT INTO category_assets (category)
             SELECT ? WHERE NOT EXISTS
             (SELECT 1 FROM category_assets WHERE category = ?)"
        );
        $stmt->bind_param("ss", $new_category, $new_category);
        $stmt->execute();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

/* ===== SAVE ASSETS ===== */
if (isset($_POST['save_asset'])) {
    if (!hash_equals($_SESSION['csrf_token'], safe_post('csrf_token'))) die("CSRF Error");

    $asset_name     = trim(safe_post('asset_name'));
    $asset_category = safe_post('category');
    $purchase_date  = safe_post('purchase_date');
    $useful_life    = (int)safe_post('useful_life');
    $quantity       = (int)safe_post('quantity');
    $price          = (float)safe_post('price');
    $status         = safe_post('status', 'Active');
    $created_by     = $_SESSION['user_id'];
    $created_at     = date('Y-m-d H:i:s');

    if ($asset_name === '') $errors[] = 'Asset name required';
    if ($asset_category === '') $errors[] = 'Category required';
    if ($purchase_date === '') $errors[] = 'Purchase date required';
    if ($useful_life <= 0) $errors[] = 'Useful life must be > 0';
    if ($quantity <= 0) $errors[] = 'Quantity must be > 0';
    if ($price <= 0) $errors[] = 'Price must be > 0';

    if (!$errors) {

        $conn->begin_transaction();
        try {

            // Calculate depreciation
            $purchase = new DateTime($purchase_date);
            $today    = new DateTime();
            $diff     = $purchase->diff($today);
            $years_used = min($diff->y, $useful_life);
            $dep_rate   = round(100 / $useful_life, 2);
            $yearly_dep = round(($price * $dep_rate) / 100, 0);
            $accumulated_dep = $yearly_dep * $years_used;
            $nbv = max(0, $price - $accumulated_dep);

            // Generate product IDs
            $prefix = strtoupper(substr($asset_category, 0, 2) . '_' . substr($asset_name, 0, 2) . '_');
            $stmt_last = $conn->prepare("SELECT product_id FROM assets WHERE product_id LIKE ? ORDER BY product_id DESC LIMIT 1");
            $like = $prefix . '%';
            $stmt_last->bind_param("s", $like);
            $stmt_last->execute();
            $res = $stmt_last->get_result();
            $last_num = 0;
            if ($row = $res->fetch_assoc()) {
                $parts = explode('_', $row['product_id']);
                $last_num = (int)$parts[2];
            }

            // Insert assets
            $stmt = $conn->prepare("
                INSERT INTO assets (
                    asset_name, asset_category, purchase_date, cost, useful_life,
                    status, created_at, net_book_value, accumulated_depreciation,
                    depreciation_rate, depreciation_rate_amount, product_id, quantity, price
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            if (!$stmt) throw new Exception($conn->error);

            $first_asset_id = 0;

            for ($i = 1; $i <= $quantity; $i++) {
                $unique_name = $asset_name . '-' . str_pad($i, 3, '0', STR_PAD_LEFT);
                $product_id  = $prefix . str_pad($last_num + $i, 5, '0', STR_PAD_LEFT);
                $row_qty = 1;

                $stmt->bind_param(
                    "sssdissdddissd",
                    $unique_name,
                    $asset_category,
                    $purchase_date,
                    $price,
                    $useful_life,
                    $status,
                    $created_at,
                    $nbv,
                    $accumulated_dep,
                    $dep_rate,
                    $yearly_dep,
                    $product_id,
                    $row_qty,
                    $price
                );
                $stmt->execute();

                // ✅ CAPTURE FIRST ASSET ID
                if ($i === 1) {
                    $first_asset_id = $stmt->insert_id;
                }
            }

            $stmt->close();

            if (!$first_asset_id) {
                throw new Exception("Asset insert failed");
            }


            /* ===== JOURNAL ENTRY ===== */
            /* ===== JOURNAL ENTRY ===== */
            $total_cost = $price * $quantity;

            /* Get account names */
            $asset_account_name = getAccountNameByCode($conn, '1500'); // Fixed Assets
            $cash_account_name  = getAccountNameByCode($conn, '1000'); // Cash

            if (!$asset_account_name || !$cash_account_name) {
                throw new Exception("Chart of account missing (1500 or 1000)");
            }

            $journal_lines = [
                [
                    'account_name' => $asset_account_name,
                    'debit'        => $total_cost,
                    'credit'       => 0,
                    'remark'       => 'Asset Purchase'
                ],
                [
                    'account_name' => $cash_account_name,
                    'debit'        => 0,
                    'credit'       => $total_cost,
                    'remark'       => 'Asset Purchase Payment'
                ]
            ];

            createJournalEntry(
                $conn,
                'Asset Purchase',
                (int)$first_asset_id,
                $purchase_date,
                "Purchase of {$quantity} × {$asset_name}",
                (int)$created_by,
                $journal_lines
            );


            $conn->commit();
            header("Location: list_assets.php?success=assets_added");
            exit;
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = "Error: " . $e->getMessage();
        }
    }
}

/* ===== FETCH CATEGORIES ===== */
$sql = $conn->query("SELECT * FROM category_assets ORDER BY category ASC");
?>

<?php require '../../../includes/header.php'; ?>
<?php require '../../../includes/sidebar_ap.php'; ?>

<div class="content-wrapper" style="margin-left:240px;padding:25px;">
    <div class="card p-4">

        <h4>Add Assets (Bulk)</h4>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul>
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <div class="row g-3">
                <div class="col-md-4">
                    <label>Asset Name</label>
                    <input type="text" name="asset_name" class="form-control" required>
                </div>

                <div class="col-md-3">
                    <label>Category</label>
                    <select name="category" class="form-select" required>
                        <option value="">-- Select --</option>
                        <?php while ($c = $sql->fetch_assoc()): ?>
                            <option value="<?= htmlspecialchars($c['category']) ?>"><?= htmlspecialchars($c['category']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label>Status</label>
                    <select name="status" class="form-select">
                        <option value="Active">Active</option>
                        <option value="Disposed">Disposed</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label>Purchase Date</label>
                    <input type="date" name="purchase_date" class="form-control" required>
                </div>

                <div class="col-md-3">
                    <label>Useful Life (Years)</label>
                    <input type="number" name="useful_life" class="form-control" min="1" required>
                </div>

                <div class="col-md-3">
                    <label>Quantity</label>
                    <input type="number" id="quantity" name="quantity" class="form-control" min="1" required>
                </div>

                <div class="col-md-3">
                    <label>Price per Asset</label>
                    <input type="number" id="price" name="price" class="form-control" step="0.01" required>
                </div>

                <div class="col-md-3">
                    <label>Total Price</label>
                    <input type="number" id="total_price" class="form-control" readonly>
                </div>
            </div>

            <hr>
            <button type="submit" name="save_asset" class="btn btn-primary w-100">
                Save Assets & Create Journal
            </button>
        </form>

        <hr>

        <form method="post" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <div class="col-md-3">
                <label>Add Category</label>
                <input type="text" name="new_category" class="form-control" required>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" name="add_category" class="btn btn-secondary w-100">
                    Add Category
                </button>
            </div>
        </form>

    </div>
</div>

<script>
    const qty = document.getElementById('quantity');
    const price = document.getElementById('price');
    const total = document.getElementById('total_price');

    function calcTotal() {
        const q = parseFloat(qty.value) || 0;
        const p = parseFloat(price.value) || 0;
        total.value = (q * p).toFixed(2);
    }

    qty.addEventListener('input', calcTotal);
    price.addEventListener('input', calcTotal);
</script>

<?php require '../../../includes/footer.php'; ?>