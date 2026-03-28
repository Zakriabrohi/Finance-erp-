<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';
 
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['context'])) {
    $_SESSION['finance_context'] = $_GET['context'];
}

/* =============================
   HANDLE DELETE REQUEST
============================= */
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];

    // Delete quotation items first (to maintain foreign key integrity)
    $conn->query("DELETE FROM quotation_items WHERE quotation_id='$delete_id'");

    // Delete quotation master
    $conn->query("DELETE FROM quotations WHERE id='$delete_id'");

    // Redirect to avoid re-submission
    header("Location: list_quotation.php?deleted=1");
    exit;
}

/* =============================
   FETCH QUOTATIONS
============================= */
$data = $conn->query("SELECT * FROM quotations ORDER BY id DESC");

require_once '../../includes/header.php';
require_once '../../includes/sidebar_ar.php';
include '../../includes/context_sidebar.php';

?>

<div class="content-wrapper" style="margin-left:240px; padding:25px;">

    <div class="card shadow p-4">

        <div class="d-flex justify-content-between mb-3">
            <h2 class="mb-0">Quotation List</h2>
            <a href="add_quotation.php" class="btn btn-primary">+ Add New Quotation</a>
        </div>

        <!-- Success Alerts -->
        <?php if (isset($_GET['success'])) { ?>
            <div class="alert alert-success">Quotation added successfully!</div>
        <?php } ?>
        <?php if (isset($_GET['updated'])) { ?>
            <div class="alert alert-success">Quotation updated successfully!</div>
        <?php } ?>
        <?php if (isset($_GET['deleted'])) { ?>
            <div class="alert alert-success">Quotation deleted successfully!</div>
        <?php } ?>

        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Quotation No</th>
                    <th>Client</th>
                    <th>phone</th>
                    <th>Date</th>   
                    <th>Amount</th>
                    <th>Address</th>
                
                    <th width="180">Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php while($r = $data->fetch_assoc()) { ?>
                    <tr>
                        <td><?= $r['id'] ?></td>
                        <td><?= $r['quotation_number'] ?></td>
                        <td><?= $r['client_name'] ?></td>
                        <td><?= $r['phone'] ?></td>
                        <td><?= $r['quotation_date'] ?></td>
                        <td><?= number_format($r['total'], 2) ?></td>
                        <td><?= $r['address'] ?></td>
                        <td>
                            <a href="view_quotation.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-info">View</a>
                            <a href="edit_quotation.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                            <button class="btn btn-sm btn-danger delete-btn" data-id="<?= $r['id'] ?>">Delete</button>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>

        </table>
    </div>

</div>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.querySelectorAll('.delete-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const id = this.getAttribute('data-id');
        Swal.fire({
            title: 'Are you sure?',
            text: "This will permanently delete the quotation!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                // Delete using same page
                window.location.href = 'list_quotation.php?delete_id=' + id;
            }
        });
    });
});
</script>

<?php require '../../includes/footer.php'; ?>
