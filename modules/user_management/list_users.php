<?php
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/auth_check.php');
if($user_role != 'Admin'){ die("Access Denied"); }

include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/config/config.php');
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/header.php');
include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/sidebar_ar.php');

// Success messages
$success_msg = '';
if(isset($_GET['success'])){
    switch($_GET['success']){
        case 1: $success_msg = "User added successfully!"; break;
        case 2: $success_msg = "User updated successfully!"; break;
        case 3: $success_msg = "User deleted successfully!"; break;
    }
}

// Fetch users
$result = $conn->query("SELECT * FROM users ORDER BY user_id DESC");
?>

<style>
.content-wrapper {
    margin-left: 260px;
    padding: 30px;
    margin-top: 70px;
    min-height: 100vh;
}
.page-title {
    font-size: 28px;
    font-weight: 700;
    margin-bottom: 20px;
}
.btn-save {
    background: linear-gradient(135deg, #4caf50, #28a745);
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 10px 20px;
    font-size: 16px;
    text-decoration: none;
    display: inline-block;
    margin-bottom: 20px;
}
.btn-save:hover {
    background: linear-gradient(135deg, #45b047, #239636);
}
.table-panel {
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
table.table {
    width: 100%;
    border-collapse: collapse;
}
table.table th, table.table td {
    padding: 12px;
    border: 1px solid #ddd;
    vertical-align: middle;
}
table.table th {
    background: #343a40;
    color: #fff;
    text-align: center;
}
table.table td.text-center {
    text-align: center;
}
.btn-icon {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    font-size: 16px;
    transition: all 0.3s ease;
    color: #fff;
    margin-right: 5px;
    text-decoration: none;
}
.btn-edit-icon { background-color: #0d6efd; }
.btn-edit-icon:hover { background-color: #0b5ed7; transform: translateY(-2px); }
.btn-delete-icon { background-color: #dc3545; }
.btn-delete-icon:hover { background-color: #bb2d3b; transform: translateY(-2px); }
.alert-success {
    background-color: #c8e6c9;
    color: #256029;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 20px;
    text-align: center;
}
</style>

<div class="content-wrapper">

    <div class="page-title">👤 User Management</div>

    <?php if($success_msg): ?>
        <div class="alert-success"><?= htmlspecialchars($success_msg) ?></div>
    <?php endif; ?>

    <a href="add_user.php" class="btn-save">➕ Add New User</a>

    <div class="table-panel table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if($result && $result->num_rows>0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td class="text-center"><?= $row['user_id'] ?></td>
                            <td><?= htmlspecialchars($row['username']) ?></td>
                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td><?= htmlspecialchars($row['role']) ?></td>
                            <td class="text-center">
                                <a href="edit_user.php?id=<?= $row['user_id'] ?>" class="btn-icon btn-edit-icon" title="Edit User">✏️</a>
                                <a href="delete_user.php?id=<?= $row['user_id'] ?>" class="btn-icon btn-delete-icon" title="Delete User" onclick="return confirm('Are you sure you want to delete this user?');">🗑</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center">No users found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<?php include($_SERVER['DOCUMENT_ROOT'].'/finance-erp/includes/footer.php'); ?>
