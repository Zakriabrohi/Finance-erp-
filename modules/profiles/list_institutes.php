<?php
// list_institutes.php
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/auth_check.php');
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/config/config.php');
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/header.php');
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/sidebar_ar.php');

/* DELETE */
$msg = '';
if (isset($_POST['delete_institute_id'])) {
    $institute_id = (int)$_POST['delete_institute_id'];

    $stmt = $conn->prepare("DELETE FROM institutes WHERE institute_id = ?");
    $stmt->bind_param("i", $institute_id);

    if ($stmt->execute()) {
        $msg = "Institute deleted successfully!";
    } else {
        $msg = "Unable to delete institute!";
    }
    $stmt->close();
}

/* SEARCH */
$search = trim($_GET['search'] ?? '');
$safe = $conn->real_escape_string($search);

$searchQuery = "";
if ($safe !== '') {
    $s = "%{$safe}%";
    $searchQuery = "WHERE institute_name LIKE '$s'
                    OR contact_person_name LIKE '$s'
                    OR ntn_number LIKE '$s'
                    OR contact_number LIKE '$s'
                    OR email LIKE '$s'
                    OR INS LIKE '$s'";
}

$result = $conn->query("SELECT * FROM institutes $searchQuery ORDER BY institute_id DESC");
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
.content-wrapper { margin-left: 260px; padding: 30px; margin-top: 70px; }
.card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 3px 12px rgba(0,0,0,0.08); }
.top-bar { display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom:18px; }
@media (max-width:700px){ .top-bar{flex-direction:column;align-items:stretch} }
.table-wrap { overflow-x:auto; }
.btn-edit { background: #6f42c1; color: #fff; padding:6px 10px; border-radius:6px; border:0; }
.btn-edit:hover { opacity:.9; color:#fff; }
.btn-delete { background:#dc3545; color:#fff; padding:6px 10px; border-radius:6px; border:0; }
.table td, .table th { vertical-align: middle; }
</style>

<div class="content-wrapper">

<?php if($msg): ?>
    <div class="alert <?= strpos($msg,'successfully')!==false ? 'alert-success' : 'alert-danger' ?>">
        <?= htmlspecialchars($msg) ?>
    </div>
<?php endif; ?>

<div class="card">
    <img src="../../assets/images/logo.png" width="110" height="100" style="margin:20px;">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h4 class="mb-0">Institutes List</h4>
        <small class="text-muted">Total: <?= $result ? $result->num_rows : 0 ?></small>
    </div>

    <div class="top-bar">
        <a href="add_institute.php" class="btn btn-primary btn-sm">+ Add New Institute</a>

        <form method="GET" class="d-flex">
            <input class="form-control form-control-sm me-2" type="search"
                   name="search"
                   placeholder="Search INS / name / NTN / contact / email"
                   value="<?= htmlspecialchars($search) ?>">
            <button class="btn btn-success btn-sm">Search</button>
        </form>
    </div>

    <div class="table-wrap">
        <table class="table table-striped table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>INS</th>
                    <th>Institute Name</th>
                    <th>Contact Person</th>
                    <th>NTN</th>
                    <th>Contact</th>
                    <th>Email</th>
                    <th style="width:260px">Actions</th>
                </tr>
            </thead>
            <tbody>

            <?php if($result && $result->num_rows>0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int)$row['institute_id'] ?></td>
                        <td><?= htmlspecialchars($row['INS']) ?></td>
                        <td><?= htmlspecialchars($row['institute_name']) ?></td>
                        <td><?= htmlspecialchars($row['contact_person_name']) ?></td>
                        <td><?= htmlspecialchars($row['ntn_number']) ?></td>
                        <td><?= htmlspecialchars($row['contact_number']) ?></td>
                        <td><?= htmlspecialchars($row['email']) ?></td>

                        <td>
                            <div class="d-flex gap-2">
                                <a href="view_profile.php?type=institute&id=<?= (int)$row['institute_id'] ?>"
                                   class="btn btn-sm btn-edit">View</a>

                                <a href="edit_institute.php?id=<?= (int)$row['institute_id'] ?>"
                                   class="btn btn-sm btn-secondary">Edit</a>

                                <form method="POST"
                                      onsubmit="return confirm('Delete this institute?');"
                                      style="margin:0;">
                                    <input type="hidden" name="delete_institute_id"
                                           value="<?= (int)$row['institute_id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-delete">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="text-center text-muted py-3">
                        No institutes found.
                    </td>
                </tr>
            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/footer.php'); ?>