
<?php

require_once "includes/auth.php";
require_once "config/database.php";

$message = "";
$messageType = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Process stock movement
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"] ?? ""
    )) {
        die("Invalid form request.");
    }

    $productId = filter_var(
        $_POST["product_id"] ?? "",
        FILTER_VALIDATE_INT
    );

    $movementType = $_POST["movement_type"] ?? "";
    $quantity = filter_var(
        $_POST["quantity"] ?? "",
        FILTER_VALIDATE_INT
    );

    $notes = trim($_POST["notes"] ?? "");

    if (
        !$productId ||
        !$quantity ||
        $quantity < 1 ||
        !in_array($movementType, ["IN", "OUT"], true)
    ) {
        $message = "Please enter valid stock information.";
        $messageType = "error";

    } else {

        try {

            $conn->beginTransaction();

            // Get current product stock and lock the row
            $stmt = $conn->prepare(
                "SELECT quantity FROM products
                 WHERE product_id = :id
                 FOR UPDATE"
            );

            $stmt->execute([":id" => $productId]);

            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                throw new Exception("Product not found.");
            }

            $currentStock = (int)$product["quantity"];

            // Calculate new stock
            if ($movementType === "IN") {

                $newStock = $currentStock + $quantity;

            } else {

                if ($quantity > $currentStock) {
                    throw new Exception(
                        "Not enough stock! Available stock: " . $currentStock
                    );
                }

                $newStock = $currentStock - $quantity;
            }

            // Update product quantity
            $stmt = $conn->prepare(
                "UPDATE products
                 SET quantity = :quantity
                 WHERE product_id = :id"
            );

            $stmt->execute([
                ":quantity" => $newStock,
                ":id" => $productId
            ]);

            // Record stock movement history
            $stmt = $conn->prepare(
                "INSERT INTO stock_movements
                (product_id, admin_id, movement_type, quantity, notes)
                VALUES
                (:product_id, :admin_id, :type, :quantity, :notes)"
            );

            $stmt->execute([
                ":product_id" => $productId,
                ":admin_id" => $_SESSION["admin_id"],
                ":type" => $movementType,
                ":quantity" => $quantity,
                ":notes" => $notes
            ]);

            $conn->commit();

            $message = "Stock updated successfully! Remaining stock: " . $newStock;
            $messageType = "success";

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            if ($e instanceof PDOException) {
                error_log($e->getMessage());
                $message = "Database error. Please check your database structure.";
            } else {
                $message = $e->getMessage();
            }

            $messageType = "error";
        }
    }
}

// Get all products
$stmt = $conn->query(
    "SELECT product_id, product_name, sku, quantity
     FROM products ORDER BY product_name"
);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>

<head>

    <title>Stock Management</title>

    <style>

        body {
            font-family: Arial;
            background: #f5f0e8;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 650px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 12px #ddd;
        }

        h2 {
            color: #3b3028;
        }

        label {
            display: block;
            margin-top: 18px;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            box-sizing: border-box;
        }

        button {
            width: 100%;
            padding: 13px;
            margin-top: 22px;
            background: #3b3028;
            color: white;
            border: none;
            cursor: pointer;
        }

        .success {
            color: green;
            background: #e5f5e8;
            padding: 12px;
        }

        .error {
            color: red;
            background: #ffe6e6;
            padding: 12px;
        }

        a {
            color: #3b3028;
        }

    </style>

</head>

<body>

<div class="container">

    <h2>Stock In / Stock Out</h2>

    <?php if ($message !== ""): ?>

        <p class="<?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </p>

    <?php endif; ?>

    <?php if (count($products) > 0): ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

            <label>Select Product</label>

            <select name="product_id" required>

                <option value="">Choose Product</option>

                <?php foreach ($products as $product): ?>

                    <option value="<?php echo $product["product_id"]; ?>">

                        <?php echo htmlspecialchars($product["product_name"]); ?>

                        (Current Stock:
                        <?php echo $product["quantity"]; ?>)

                    </option>

                <?php endforeach; ?>

            </select>

            <label>Movement Type</label>

            <select name="movement_type" required>

                <option value="">Choose Movement</option>

                <option value="IN">Stock In (+)</option>

                <option value="OUT">Stock Out (-)</option>

            </select>

            <label>Quantity</label>

            <input type="number" name="quantity"
            min="1" required>

            <label>Notes</label>

            <textarea name="notes" rows="4"
            placeholder="Example: New stock received or items sold"></textarea>

            <button type="submit">
                Update Stock
            </button>

        </form>

    <?php else: ?>

        <p>No products available. Add a product first.</p>

        <a href="add_product.php">Add Product</a>

    <?php endif; ?>

    <br><br>

    <a href="products.php">View Products</a>

    <br><br>

    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>
