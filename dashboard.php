
<?php

require_once "includes/auth.php";
require_once "config/database.php";

// Total products
$totalProducts = $conn->query(
    "SELECT COUNT(*) FROM products"
)->fetchColumn();

// Total stock quantity
$totalStock = $conn->query(
    "SELECT COALESCE(SUM(quantity), 0) FROM products"
)->fetchColumn();

// Low stock products
$lowStock = $conn->query(
    "SELECT COUNT(*) FROM products
     WHERE quantity > 0
     AND quantity <= low_stock_level"
)->fetchColumn();

// Out of stock products
$outOfStock = $conn->query(
    "SELECT COUNT(*) FROM products
     WHERE quantity = 0"
)->fetchColumn();

?>

<!DOCTYPE html>
<html>
<head>
    <title>NANDHIS KURTIS</title>

    <style>

        body {
            margin: 0;
            font-family: Arial;
            background: #f5f0e8;
        }

        .header {
            background: #3b3028;
            color: white;
            padding: 20px;
        }

        .container {
            padding: 30px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 10px #ddd;
        }

        .card h3 {
            color: #777;
        }

        .card p {
            font-size: 30px;
            font-weight: bold;
            color: #3b3028;
        }

        a {
            color: white;
            text-decoration: none;
            margin-right: 20px;
        }

        .logout {
            float: right;
        }

    </style>
</head>

<body>

<div class="header">

    <h2>NANDHIS KURTHIS</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["admin_username"]); ?>!
    </p>

  <a href="dashboard.php">Dashboard</a>

<a href="products.php">Products</a>

<a href="add_product.php">Add Product</a>

<a href="stock.php">Stock Management</a>

<a href="logout.php" class="logout">Logout</a>

<a href="stock_history.php">Stock History</a>

<a href="low_stock.php">Low Stock Alerts</a>

<a href="reports.php">Inventory Reports</a>
</div>

<div class="container">

    <h2>Inventory Overview</h2>

    <div class="cards">

        <div class="card">
            <h3>Total Products</h3>
            <p><?php echo $totalProducts; ?></p>
        </div>

        <div class="card">
            <h3>Total Stock</h3>
            <p><?php echo $totalStock; ?></p>
        </div>

        <div class="card">
            <h3>Low Stock</h3>
            <p><?php echo $lowStock; ?></p>
        </div>

        <div class="card">
            <h3>Out of Stock</h3>
            <p><?php echo $outOfStock; ?></p>
        </div>

    </div>

</div>

</body>
</html>
