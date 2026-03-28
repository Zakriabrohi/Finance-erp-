<?php
// Finance/modules/accounting_core/account_types.php;
require_once '../../config/config.php';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';

include('../../includes/auth_check.php');
include('../../config/helpers.php');

function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'Admin';
}

// ADD NEW ACCOUNT TYPE
if (isset($_POST['add_type']) && is_admin()) {
    $type = $conn->real_escape_string($_POST['type_name']);

    $check = $conn->query("SELECT DISTINCT account_type FROM chart_of_accounts WHERE account_type = '$type'");
    if ($check->num_rows === 0) {
        $stmt = $conn->prepare("
            INSERT INTO chart_of_accounts (account_code, account_name, account_type, description)
            VALUES (?, ?, ?, ?)
        ");
        $placeholder_code = 'TYPE-' . strtoupper(substr($type, 0, 3)) . rand(100,999);
        $placeholder_name = $type . ' (Category)';
        $desc = 'Auto-created type placeholder';
        $stmt->bind_param("ssss", $placeholder_code, $placeholder_name, $type, $desc);
        $stmt->execute();
        $stmt->close();

        $_SESSION['flash_success'] = "Account type added.";
    } else {
        $_SESSION['flash_error'] = "This type already exists.";
    }

    header("Location: account_types.php");
    exit;
}

// DELETE ACCOUNT TYPE
if (isset($_GET['delete']) && is_admin()) {
    $type = $conn->real_escape_string($_GET['delete']);
    $conn->query("DELETE FROM chart_of_accounts WHERE account_type = '$type'");
    $_SESSION['flash_success'] = "Account type deleted.";
    header("Location: account_types.php");
    exit;
}

// FETCH DISTINCT TYPES
$res = $conn->query("SELECT DISTINCT account_type FROM chart_of_accounts WHERE account_type IS NOT NULL AND account_type <> '' ORDER BY account_type ASC");
$types = [];
while ($row = $res->fetch_assoc()) {
    $types[] = $row['account_type'];
}
?>

<div class="container" style="max-width:700px; margin-left:auto; margin-right:auto; margin-top:80px; position:relative; z-index:1;">
  <h3 class="mb-3">Account Types</h3>

  <?php if(!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success py-1 px-2"><?= $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?></div>
  <?php elseif(!empty($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger py-1 px-2"><?= $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?></div>
  <?php endif; ?>

  <?php if(is_admin()): ?>
  <form method="post" class="d-flex mb-3 gap-2">
    <input name="type_name" class="form-control form-control-sm" placeholder="Type name (e.g. Asset, Liability)" required>
    <button name="add_type" class="btn btn-primary btn-sm">Add</button>
  </form>
  <?php endif; ?>

  <div class="table-responsive">
    <table class="table table-bordered table-sm text-center mb-0">
      <thead class="table-dark small">
        <tr>
          <th>#</th>
          <th>Account Type</th>
          <?php if(is_admin()): ?><th>Action</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php $i=1; foreach($types as $t): ?>
        <tr>
          <td><?= $i++ ?></td>
          <td><?= htmlspecialchars($t) ?></td>
          <?php if(is_admin()): ?>
            <td>
              <a href="account_types.php?delete=<?= urlencode($t) ?>" class="btn btn-sm btn-danger py-0 px-1" onclick="return confirm('Delete this type and all related accounts?')">Delete</a>
            </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($types)): ?>
        <tr>
          <td colspan="<?= is_admin() ? 3 : 2 ?>">No account types found.</td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
