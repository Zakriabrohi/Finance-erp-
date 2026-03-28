<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';
// require_admin();

$alerts = $conn->query("SELECT *, (committed_amount - allocated_amount) AS over_budget FROM budgets WHERE committed_amount > allocated_amount");
?>
<?php require_once '../../includes/header.php'; ?>
<?php require_once '../../includes/sidebar.php'; ?>
 <style>
  .app-content {
    margin-left: 260px; /* Matches sidebar width */
    padding: 20px;
  }

  @media (max-width: 992px) {
    .app-content {
        margin-left: 0;
    }
  }
 </style>
<div class="app-content">

<div class="container mt-4">
<h4>Budget Alerts</h4>
<?php if($alerts->num_rows>0): ?>
<table class="table table-bordered">
<tr>
<th>Category</th>
<th>Department</th>
<th>Month-Year</th>
<th>Allocated</th>
<th>Committed</th>
<th>Over Budget</th>
</tr>
<?php while($a=$alerts->fetch_assoc()): ?>
<tr>
<td><?= $a['category'] ?></td>
<td><?= $a['department'] ?></td>
<td><?= $a['period_month'].'-'.$a['period_year'] ?></td>
<td><?= number_format($a['allocated_amount'],2) ?></td>
<td><?= number_format($a['committed_amount'],2) ?></td>
<td><?= number_format($a['over_budget'],2) ?></td>
</tr>
<?php endwhile; ?>
</table>
<?php else: ?>
<p>No budget alerts</p>
<?php endif; ?>
</div>
</div>
