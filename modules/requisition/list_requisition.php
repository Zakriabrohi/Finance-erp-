<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';

// Include header & sidebar
include('../../includes/header.php');
include('../../includes/sidebar_ap.php');

// Delete functionality
if(isset($_GET['delete_id'])) {
    $id = (int)$_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM work_requisitions WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    echo "<div class='alert alert-success mt-3'>Requisition deleted successfully ✅</div>";
}

// Fetch all requisitions
$result = $conn->query("
    SELECT id, department_name, requisitioner_name, request_date, need_date, 
           SUM(quantity*price) as total_amount
    FROM work_requisitions
    GROUP BY id, department_name, requisitioner_name, request_date, need_date
    ORDER BY id DESC
");
?>
 
</head>
<body>

<div class="content-wrapper">    
<div class="main-content">
    <h2 class="mb-4">Work Requisitions List</h2>

    <a href="work_requisition.php" class="btn btn-primary mb-3">Add New Requisition</a>

    <table class="table table-bordered table-striped">
        <thead class="table-light">
            <tr>
                <th>S.No</th>
                <th>Department</th>
                <th>Requisitioner</th>
                <th>Request Date</th>
                <th>Need Date</th>
                <th>Total Amount</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $sn = 1;
            if($result->num_rows > 0){
                while($row = $result->fetch_assoc()){
                    echo "<tr>
                        <td>{$sn}</td>
                        <td>{$row['department_name']}</td>
                        <td>{$row['requisitioner_name']}</td>
                        <td>{$row['request_date']}</td>
                        <td>{$row['need_date']}</td>
                        <td>".number_format($row['total_amount'],2)."</td>
                        <td>
                            <a href='view_requisition.php?id={$row['id']}' class='btn btn-sm btn-info'>View</a>
                            <a href='edit_requisition.php?id={$row['id']}' class='btn btn-sm btn-warning'>Edit</a>
                            <a href='list_requisition.php?delete_id={$row['id']}' onclick='return confirm(\"Are you sure?\")' class='btn btn-sm btn-danger'>Delete</a>
                        </td>
                    </tr>";
                    $sn++;
                }
            } else {
                echo "<tr><td colspan='7' class='text-center'>No requisitions found</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
