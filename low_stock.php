
<?php

require_once "includes/auth.php";
require_once "config/database.php";

// Find products with low or zero stock
$sql =$sql = "SELECT *
        FROM products
        WHERE quantity <= low_stock_level
        AND is_deleted = 0
        ORDER BY quantity ASC";
        
$stmt = $conn->query($sql);
$alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>

<head>

<title>Low Stock Notifications</title>

<style>

body {
    font-family: Arial;
    background: #f5f0e8;
    padding: 30px;
}

.container {
    max-width: 1000px;
    margin: auto;
}

table {
    width: 100%;
    background: white;
    border-collapse: collapse;
}

th, td {
    padding: 15px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

th {
    background: #3b3028;
    color: white;
}

.low {
    color: #d18b00;
    font-weight: bold;
}

.out {
    color: red;
    font-weight: bold;
}

.success {
    color: green;
    background: #e5f5e8;
    padding: 15px;
}

a {
    color: #3b3028;
}

</style>

</head>

<body>

<div class="container">

<h2>Low Stock Notifications</h2>

<?php if (count($alerts) > 0): ?>

<p class="low">
    Warning! Some clothing products need restocking.
</p>

<table>

<tr>
    <th>Product Name</th>
    <th>SKU</th>
    <th>Current Quantity</th>
    <th>Minimum Quantity</th>
    <th>Status</th>
    <th>Action</th>
</tr>

<?php foreach ($alerts as $product): ?>

<tr>

<td>
<?php echo htmlspecialchars($product["product_name"]); ?>
</td>

<td>
<?php echo htmlspecialchars($product["sku"]); ?>
</td>

<td>
<?php echo (int)$product["quantity"]; ?>
</td>

<td>
<?php echo (int)$product["low_stock_level"]; ?>
</td>

<td>

<?php if ((int)$product["quantity"] === 0): ?>

<span class="out">Out of Stock</span>

<?php else: ?>

<span class="low">Low Stock</span>

<?php endif; ?>

</td>

<!-- Action Column -->
<td>

    <a href="edit_product.php?id=<?php echo (int)$product['product_id']; ?>">
        Edit
    </a>

    <br><br>

    <form action="delete_product.php" method="POST"
          onsubmit="return confirm('Are you sure you want to delete this product?');">

        <input type="hidden" name="product_id"
               value="<?php echo (int)$product['product_id']; ?>">

        <button type="submit" name="delete_product">
            Delete
        </button>

    </form>

</td>

</tr>

<?php endforeach; ?>

</table>

<?php else: ?>

<p class="success">
    Great! All products have sufficient stock.
</p>

<?php endif; ?>

<br>

<a href="dashboard.php">Back to Dashboard</a>

<br><br>

<a href="stock.php">Manage Stock</a>

</div>

</body>
</html>
