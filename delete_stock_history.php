
<?php

require_once "includes/auth.php";
require_once "config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST" ||
    !isset($_POST["delete_movement"])) {
    header("Location: stock_history.php");
    exit;
}

$id = filter_input(INPUT_POST, "movement_id", FILTER_VALIDATE_INT);

if (!$id) {
    die("Invalid stock movement ID.");
}

try {

    $conn->beginTransaction();

    $stmt = $conn->prepare(
        "SELECT product_id, quantity, movement_type
         FROM stock_movements
         WHERE movement_id = ?
         FOR UPDATE"
    );

    $stmt->execute([$id]);
    $movement = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$movement) {
        throw new Exception("Stock movement not found.");
    }

    $stmt = $conn->prepare(
        "SELECT quantity FROM products
         WHERE product_id = ?
         FOR UPDATE"
    );

    $stmt->execute([$movement["product_id"]]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        throw new Exception("Product not found.");
    }

    if ($movement["movement_type"] === "IN") {

        $new_quantity =
            (int)$product["quantity"] - (int)$movement["quantity"];

    } else {

        $new_quantity =
            (int)$product["quantity"] + (int)$movement["quantity"];

    }

    if ($new_quantity < 0) {
        throw new Exception(
            "Cannot delete this movement because the resulting stock would be negative."
        );
    }

    $stmt = $conn->prepare(
        "UPDATE products SET quantity = ?
         WHERE product_id = ?"
    );

    $stmt->execute([
        $new_quantity,
        $movement["product_id"]
    ]);

    $stmt = $conn->prepare(
        "DELETE FROM stock_movements
         WHERE movement_id = ?"
    );

    $stmt->execute([$id]);

    $conn->commit();

    header("Location: stock_history.php?message=deleted");
    exit;

} catch (Throwable $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    die("DELETE ERROR: " . htmlspecialchars($e->getMessage()));
}

?>
