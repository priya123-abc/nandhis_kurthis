
<?php

require_once "includes/auth.php";
require_once "config/database.php";

$stmt = $conn->query(
    "SELECT * FROM products
WHERE is_deleted = 0 ORDER BY product_id DESC"
);

$products = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html>
<head>

    <title>All Products</title>

    <style>

        body {
            font-family: Arial;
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

        .add-button {
            display: inline-block;
            background: #3b3028;
            color: white;
            padding: 12px 18px;
            text-decoration: none;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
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

        img {
            width: 65px;
            height: 65px;
            object-fit: cover;
            border-radius: 6px;
        }

        .status-low {
            color: #c27b00;
            font-weight: bold;
        }

        .status-out {
            color: #d22;
            font-weight: bold;
        }

        .status-ok {
            color: #278344;
            font-weight: bold;
        }

    </style>

</head>

<body>

<div class="container">

    <h2>Clothing Inventory - Products</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["admin_username"]); ?>
    </p>

    <a href="add_product.php" class="add-button">
        + Add New Product
    </a>

    <a href="dashboard.php">Back to Dashboard</a>

    <br><br>

    <table>

        <tr>
            <th>Image</th>
            <th>Product</th>
            <th>SKU</th>
            <th>Category</th>
            <th>Purchase Price</th>
            <th>Selling Price</th>
            <th>Quantity</th>
            <th>Status</th>
            <th>Action</th>
        </tr>

        <?php if (count($products) > 0): ?>

            <?php foreach ($products as $product): ?>

                <tr>

                    <td>
                        <?php if (!empty($product["image"])): ?>

                            <img src="<?php echo htmlspecialchars($product["image"]); ?>"
                                 alt="Product">

                        <?php else: ?>

                            No Image

                        <?php endif; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($product["product_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($product["sku"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($product["category"] ?? ""); ?>
                    </td>

                    <td>
                        RM <?php echo number_format((float)$product["purchase_price"], 2); ?>
                    </td>

                    <td>
                        RM <?php echo number_format((float)$product["selling_price"], 2); ?>
                    </td>

                    <td>
                        <?php echo (int)$product["quantity"]; ?>
                    </td>

                    <td>

                        <?php if ($product["quantity"] == 0): ?>

                            <span class="status-out">Out of Stock</span>

                        <?php elseif ($product["quantity"] <= $product["low_stock_level"]): ?>

                            <span class="status-low">Low Stock</span>

                        <?php else: ?>

                            <span class="status-ok">In Stock</span>

                       <?php endif; ?>
</td>

<td>
    <a href="edit_product.php?id=<?php echo $product['product_id']; ?>">
        Edit
    </a>

    <form action="delete_product.php" method="POST"
          onsubmit="return confirm('Are you sure you want to delete this product?');">

        <input type="hidden" name="product_id"
               value="<?php echo $product['product_id']; ?>">

        <button type="submit" name="delete_product">
            Delete
        </button>
    </form>
</td>

</tr>

                    

                

            <?php endforeach; ?>

        <?php else: ?>

            <tr>
                <td colspan="8">No products added yet.</td>
            </tr>

        <?php endif; ?>

    </table>

</div>

</body>
</html>
