
<?php
require_once "config/database.php";
require_once "includes/auth.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST" ||
    !isset($_POST["delete_product"])) {
    header("Location: products.php");
    exit;
}

$product_id = filter_input(INPUT_POST, "product_id", FILTER_VALIDATE_INT);

if (!$product_id) {
    header("Location: products.php");
    exit;
}

try {
    $stmt = $conn->prepare(
        "UPDATE products SET is_deleted = 1 WHERE product_id = ?"
    );

    $stmt->execute([$product_id]);

    header("Location: products.php?message=deleted");
    exit;

} catch (PDOException $e) {
    die("DELETE ERROR: " . $e->getMessage());
}
?>
