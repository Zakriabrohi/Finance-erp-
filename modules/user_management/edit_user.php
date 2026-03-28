<?php
include('../../includes/auth_check.php');
if($user_role != 'Admin'){ die("Access Denied"); }

include('../../config/config.php');

if(!isset($_GET['id']) || empty($_GET['id'])){
    header("Location: list_users.php");
    exit();
}

$user_id = intval($_GET['id']);

// Fetch existing user
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id=?");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if(!$user){
    header("Location: list_users.php");
    exit();
}

$fmsg = "";

// Handle update
if(isset($_POST['update_user'])){
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];

    if($username == ""){
        $fmsg = "Username is required!";
    } else {
        if($password != ""){
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET username=?, password=?, full_name=?, email=?, role=? WHERE user_id=?");
            $stmt->bind_param("sssssi", $username, $hashed_password, $full_name, $email, $role, $user_id);
        } else {
            // Keep existing password
            $stmt = $conn->prepare("UPDATE users SET username=?, full_name=?, email=?, role=? WHERE user_id=?");
            $stmt->bind_param("ssssi", $username, $full_name, $email, $role, $user_id);
        }

        if($stmt->execute()){
            $stmt->close();
            header("Location: list_users.php?success=2");
            exit();
        } else {
            $fmsg = "Failed to update user: ".$conn->error;
            $stmt->close();
        }
    }
}
?>

<?php include('../../includes/header.php'); ?>
<?php include('../../includes/sidebar_ar.php'); ?>

<style>
.content-wrapper { margin-left: 260px; padding: 30px; margin-top: 70px; }
.form-panel { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); max-width: 700px; margin:auto; }
.form-control { width:100%; padding:12px; margin-bottom:15px; border-radius:8px; border:1px solid #ccc; }
label { font-weight:600; display:block; margin-bottom:6px; }
.btn-save { background: linear-gradient(135deg, #0d6efd, #0b5ed7); color:#fff; border:none; border-radius:12px; padding:12px 30px; font-size:16px; font-weight:600; cursor:pointer; }
.btn-save:hover { background: linear-gradient(135deg, #0a58ca, #084298); transform:translateY(-2px); box-shadow:0 6px 16px rgba(0,0,0,0.25);}
.alert-error { background:#f8d7da; color:#842029; padding:10px; border-radius:8px; margin-bottom:15px; }
.page-title { font-size:28px; font-weight:700; margin-bottom:25px; }
</style>

<div class="content-wrapper">
    <div class="page-title">✏️ Edit User</div>

    <?php if($fmsg): ?>
        <div class="alert-error"><?= htmlspecialchars($fmsg) ?></div>
    <?php endif; ?>

    <div class="form-panel">
        <form method="post">
            <label>Username *</label>
            <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" required>

            <label>Password (leave blank to keep current)</label>
            <input type="password" name="password" class="form-control">

            <label>Full Name</label>
            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>">

            <label>Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>">

            <label>Role</label>
            <select name="role" class="form-control">
                <option value="Admin" <?= $user['role']=='Admin'?'selected':'' ?>>Admin</option>
                <option value="Accountant" <?= $user['role']=='Accountant'?'selected':'' ?>>Accountant</option>
                <option value="Auditor" <?= $user['role']=='Auditor'?'selected':'' ?>>Auditor</option>
                <option value="Client" <?= $user['role']=='Client'?'selected':'' ?>>Client</option>
            </select>

            <div class="text-end">
                <button type="submit" name="update_user" class="btn-save">💾 Update User</button>
            </div>
        </form>
    </div>
</div>

<?php include('../../includes/footer.php'); ?>
