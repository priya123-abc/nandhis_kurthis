
<?php

require_once "includes/auth.php";
require_once "config/database.php";

// Total registered products
$stmt = $conn->query(
    "SELECT COUNT(*) FROM products
     WHERE is_deleted = 0"
);

$totalProducts = (int)$stmt->fetchColumn();

// Total available stock
$stmt = $conn->query(
    "SELECT COALESCE(SUM(quantity), 0)
     FROM products
     WHERE is_deleted = 0"
);

$totalStock = (int)$stmt->fetchColumn();

// Total inventory value based on purchase price
$stmt = $conn->query(
    "SELECT COALESCE(SUM(quantity * purchase_price), 0)
     FROM products
     WHERE is_deleted = 0"
);
$totalValue = (float)$stmt->fetchColumn();

// Low stock products
$stmt = $conn->query(
    "SELECT COUNT(*) FROM products
     WHERE quantity <= low_stock_level
     AND is_deleted = 0"
);
$lowStock = (int)$stmt->fetchColumn();

// Stock In and Stock Out totals
$stmt = $conn->query(
    "SELECT
        COALESCE(SUM(CASE
            WHEN movement_type = 'IN' THEN quantity
            ELSE 0 END), 0) AS total_in,

        COALESCE(SUM(CASE
            WHEN movement_type = 'OUT' THEN quantity
            ELSE 0 END), 0) AS total_out

     FROM stock_movements"
);

$movement = $stmt->fetch(PDO::FETCH_ASSOC);

// Product details
$stmt = $conn->query(
    "SELECT product_name, sku, quantity,
            purchase_price, selling_price
     FROM products
     WHERE is_deleted = 0
     ORDER BY product_name"
);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>

<head>

<title>Inventory Reports</title>

<style>

body {
    font-family: Arial, sans-serif;
    background: #f5f0e8;
    margin: 0;
    padding: 30px;
}

.container {
    max-width: 1100px;
    margin: auto;
}

h2 {
    color: #3b3028;
}

.cards {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin: 25px 0;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 8px #ddd;
}

.card h3 {
    color: #777;
    margin-top: 0;
}

.card p {
    font-size: 26px;
    font-weight: bold;
    color: #3b3028;
}

table {
    width: 100%;
    background: white;
    border-collapse: collapse;
    margin-top: 20px;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

th {
    background: #3b3028;
    color: white;
}

button {
    padding: 12px 18px;
    background: #3b3028;
    color: white;
    border: none;
    cursor: pointer;
}

a {
    color: #3b3028;
}

@media print {

    body {
        background: white;
        padding: 0;
    }

    .no-print {
        display: none;
    }

    .card {
        box-shadow: none;
        border: 1px solid #ddd;
    }

}

@media (max-width: 650px) {

    .cards {
        grid-template-columns: 1fr;
    }

}

</style>

</head>

<body>

<div class="container">

<h2>Clothing Inventory Reports</h2>

<p>Inventory summary and stock performance.</p>

<div class="cards">

    <div class="card">
        <h3>Total Products</h3>
        <p><?php echo $totalProducts; ?></p>
    </div>

    <div class="card">
        <h3>Total Available Stock</h3>
        <p><?php echo $totalStock; ?> units</p>
    </div>

    <div class="card">
        <h3>Total Inventory Value</h3>
        <p>RM <?php echo number_format($totalValue, 2); ?></p>
    </div>

    <div class="card">
        <h3>Low Stock Products</h3>
        <p><?php echo $lowStock; ?></p>
    </div>

    <div class="card">
        <h3>Total Stock In</h3>
        <p><?php echo (int)$movement["total_in"]; ?> units</p>
    </div>

    <div class="card">
        <h3>Total Stock Out</h3>
        <p><?php echo (int)$movement["total_out"]; ?> units</p>
    </div>

</div>

<h2>Product Inventory Details</h2>

<table>

<tr>
    <th>Product</th>
    <th>SKU</th>
    <th>Quantity</th>
    <th>Purchase Price</th>
    <th>Selling Price</th>
    <th>Stock Value</th>
</tr>

<?php foreach ($products as $product): ?>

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
        RM <?php echo number_format((float)$product["purchase_price"], 2); ?>
    </td>

    <td>
        RM <?php echo number_format((float)$product["selling_price"], 2); ?>
    </td>

    <td>
        RM <?php echo number_format(
            (int)$product["quantity"] *
            (float)$product["purchase_price"], 2
        ); ?>
    </td>

</tr>

<?php endforeach; ?>

</table>

<br>

<div class="no-print">

    <button onclick="window.print()">
        Print Inventory Report
    </button>

    <br><br>

<a href="products.php">Manage Products</a>

<br><br>

<a href="stock_history.php">Edit / Delete Stock History</a>

<br><br>

<a href="dashboard.php">Back to Dashboard</a>

</div>

</div>

</body>
</html>
