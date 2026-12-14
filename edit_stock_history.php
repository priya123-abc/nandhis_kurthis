
<?php

require_once "includes/auth.php";
require_once "config/database.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    die("Invalid stock movement ID.");
}

$stmt = $conn->prepare(
    "SELECT * FROM stock_movements WHERE movement_id = ?"
);
$stmt->execute([$id]);

$movement = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$movement) {
    die("Stock movement not found.");
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $new_quantity = filter_input(
        INPUT_POST,
        "quantity",
        FILTER_VALIDATE_INT
    );

    $notes = trim($_POST["notes"] ?? "");

    if ($new_quantity === false || $new_quantity === null || $new_quantity < 1) {
        $error = "Please enter a valid quantity greater than zero.";
    } else {

        try {
            $conn->beginTransaction();

            $stmt = $conn->prepare(
                "SELECT quantity, movement_type
                 FROM stock_movements
                 WHERE movement_id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$id]);
            $old = $stmt->fetch(PDO::FETCH_ASSOC);

            $productStmt = $conn->prepare(
                "SELECT quantity FROM products
                 WHERE product_id = ?
                 FOR UPDATE"
            );
            $productStmt->execute([$movement["product_id"]]);
            $product = $productStmt->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                throw new Exception("Product not found.");
            }

            $difference = $new_quantity - (int)$old["quantity"];

            if ($old["movement_type"] === "IN") {
                $corrected_quantity =
                    (int)$product["quantity"] + $difference;
            } else {
                $corrected_quantity =
                    (int)$product["quantity"] - $difference;
            }

            if ($corrected_quantity < 0) {
                throw new Exception(
                    "Not enough stock to make this change."
                );
            }

            $updateProduct = $conn->prepare(
                "UPDATE products SET quantity = ?
                 WHERE product_id = ?"
            );
            $updateProduct->execute([
                $corrected_quantity,
                $movement["product_id"]
            ]);

            $updateMovement = $conn->prepare(
                "UPDATE stock_movements
                 SET quantity = ?, notes = ?
                 WHERE movement_id = ?"
            );
            $updateMovement->execute([
                $new_quantity,
                $notes,
                $id
            ]);

            $conn->commit();

            header("Location: stock_history.php");
            exit;

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}

?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Stock History</title>

<style>
body {
    font-family: Arial;
    background: #f5f0e8;
    padding: 30px;
}

.container {
    max-width: 500px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 8px;
}

input, textarea {
    width: 100%;
    padding: 10px;
    margin: 10px 0 20px;
    box-sizing: border-box;
}

button {
    background: #3b3028;
    color: white;
    padding: 12px;
    border: none;
    cursor: pointer;
}

.error {
    color: red;
}
</style>
</head>

<body>

<div class="container">

<h2>Edit Stock Movement</h2>

<?php if ($error): ?>
<p class="error"><?php echo htmlspecialchars($error); ?></p>
<?php endif; ?>

<form method="POST">

<label>Movement Type</label>
<input type="text"
value="<?php echo htmlspecialchars($movement["movement_type"]); ?>"
disabled>

<label>Quantity</label>
<input type="number" name="quantity" min="1"
value="<?php echo (int)$movement["quantity"]; ?>" required>

<label>Notes</label>
<textarea name="notes"><?php echo htmlspecialchars($movement["notes"] ?? ""); ?></textarea>

<button type="submit">Update Stock History</button>

</form>

<br>

<a href="stock_history.php">Cancel</a>

</div>

</body>
</html>
