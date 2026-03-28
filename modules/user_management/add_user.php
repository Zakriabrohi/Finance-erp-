<?php
include('../../includes/auth_check.php');
if($user_role != 'Admin'){ die("Access Denied"); }

include('../../config/config.php');

$smsg = $fmsg = "";

if(isset($_POST['save_user'])){
    $username = trim($_POST['username']);
    $password = trim($_POST['password']); // plain text
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];

    if($username == "" || $password == ""){
        $fmsg = "Username and Password are required!";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (username,password,full_name,email,role) VALUES (?,?,?,?,?)");
        $stmt->bind_param("sssss",$username,$password,$full_name,$email,$role);

        if($stmt->execute()){
            $new_user_id = $stmt->insert_id; // get newly created user ID
            $stmt->close();

            // If role is Client, link to existing client profile without user_id
            if($role == 'Client'){
                $client_check = $conn->query("SELECT client_id FROM clients WHERE user_id IS NULL ORDER BY created_at ASC LIMIT 1");
                if($client_check && $client_check->num_rows > 0){
                    $client = $client_check->fetch_assoc();
                    $conn->query("UPDATE clients SET user_id={$new_user_id} WHERE client_id={$client['client_id']}");
                } else {
                    $fmsg = "User created, but no client profile found. Please create a client first.";
                    header("Location: list_users.php?success=2");
                    exit();
                }
            }

            header("Location: list_users.php?success=1");
            exit();
        } else {
            $fmsg = "Error: " . $conn->error;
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
.btn-save { background: linear-gradient(135deg, #4caf50, #28a745); color:#fff; border:none; border-radius:12px; padding:12px 30px; font-size:16px; font-weight:600; cursor:pointer; }
.btn-save:hover { background: linear-gradient(135deg, #45b047, #239636); transform:translateY(-2px); box-shadow:0 6px 16px rgba(0,0,0,0.25);}
.alert-error { background:#f8d7da; color:#842029; padding:10px; border-radius:8px; margin-bottom:15px; }
.page-title { font-size:28px; font-weight:700; margin-bottom:25px; }
</style>

<div class="content-wrapper">
    <div class="page-title">➕ Add New User</div>

    <?php if($fmsg): ?>
        <div class="alert-error"><?= htmlspecialchars($fmsg) ?></div>
    <?php endif; ?>

    <div class="form-panel">
        <form method="post">
            <label>Username *</label>
            <input type="text" name="username" class="form-control" required>

            <label>Password *</label>
            <input type="password" name="password" class="form-control" required>

            <label>Full Name</label>
            <input type="text" name="full_name" class="form-control">

            <label>Email</label>
            <input type="email" name="email" class="form-control">

            <label>Role</label>
            <select name="role" class="form-control">
                <option value="Admin">Admin</option>
                <option value="Accountant">Accountant</option>
                <option value="Auditor">Auditor</option>
            </select>

            <div class="text-end">
                <button type="submit" name="save_user" class="btn-save">💾 Save User</button>
            </div>
        </form>
    </div>
</div>

<?php include('../../includes/footer.php'); ?>
