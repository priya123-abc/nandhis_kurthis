
<?php

require_once "includes/auth.php";
require_once "config/database.php";

$sql = "SELECT
            sm.*,
            p.product_name,
            a.username
        FROM stock_movements sm
        JOIN products p
            ON sm.product_id = p.product_id
        LEFT JOIN admin a
            ON sm.admin_id = a.admin_id
        ORDER BY sm.created_at DESC";

$stmt = $conn->query($sql);
$movements = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>

<title>Stock Movement History</title>

<style>

body {
    font-family: Arial;
    background: #f5f0e8;
    padding: 30px;
}

.container {
    max-width: 1100px;
    margin: auto;
}

table {
    width: 100%;
    background: white;
    border-collapse: collapse;
}

th, td {
    padding: 14px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

th {
    background: #3b3028;
    color: white;
}

.in {
    color: green;
    font-weight: bold;
}

.out {
    color: red;
    font-weight: bold;
}

.edit-btn {
    background: #8b6f47;
    color: white;
    padding: 7px 12px;
    text-decoration: none;
    border-radius: 4px;
}

.delete-btn {
    background: #c0392b;
    color: white;
    padding: 7px 12px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

</style>

</head>

<body>

<div class="container">

<h2>Stock Movement History</h2>

<table>

<tr>
    <th>Product</th>
    <th>Admin</th>
    <th>Movement</th>
    <th>Quantity</th>
    <th>Notes</th>
    <th>Date</th>
    <th>Action</th>
</tr>

<?php if (count($movements) > 0): ?>

<?php foreach ($movements as $movement): ?>

<tr>

<td>
<?php echo htmlspecialchars($movement["product_name"]); ?>
</td>

<td>
<?php echo htmlspecialchars($movement["username"] ?? "Unknown"); ?>
</td>

<td class="<?php echo $movement["movement_type"] === "IN" ? "in" : "out"; ?>">
<?php echo $movement["movement_type"] === "IN" ? "Stock In" : "Stock Out"; ?>
</td>

<td>
<?php echo (int)$movement["quantity"]; ?>
</td>

<td>
<?php echo htmlspecialchars($movement["notes"] ?? ""); ?>
</td>

<td>
<?php echo htmlspecialchars($movement["created_at"] ?? ""); ?>
</td>

<td>
    <a class="edit-btn"
       href="edit_stock_history.php?id=<?php echo (int)$movement['movement_id']; ?>">
       Edit
    </a>

    <br><br>

    <form action="delete_stock_history.php" method="POST"
          onsubmit="return confirm('Are you sure you want to delete this stock movement?');">

        <input type="hidden" name="movement_id"
               value="<?php echo (int)$movement['movement_id']; ?>">

        <button type="submit" name="delete_movement"
                class="delete-btn">
            Delete
        </button>

    </form>
</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>
<td colspan="7">No stock movements found.</td>
</tr>

<?php endif; ?>

</table>

<br>

<a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>
