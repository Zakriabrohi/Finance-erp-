<?php
require_once('../../config/config.php');

// Get all distinct categories from budgets
$query = "SELECT DISTINCT category FROM budgets ORDER BY category ASC";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Category List</title>
</head>
<body>
    <h2>Category List</h2>
    <table border="1" cellpadding="5" cellspacing="0">
        <tr>
            <th>#</th>
            <th>Category</th>
            <th>Action</th>
        </tr>
        <?php
        $i = 1;
        while($row = mysqli_fetch_assoc($result)){
            echo "<tr>";
            echo "<td>{$i}</td>";
            echo "<td>{$row['category']}</td>";
            echo "<td><a href='category_view.php?category=".urlencode($row['category'])."'>View</a></td>";
            echo "</tr>";
            $i++;
        }
        ?>
    </table>
</body>
</html>
