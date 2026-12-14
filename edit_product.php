
<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    die("Invalid product ID.");
}

// Get existing product
$stmt = $conn->prepare(
    "SELECT * FROM products WHERE product_id = ?"
);
$stmt->execute([$id]);

$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    die("Product not found.");
}

$message = "";

// Update product
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["product_name"]);
    $sku = trim($_POST["sku"]);
    $category = trim($_POST["category"]);
    $description = trim($_POST["description"]);
    $purchase = $_POST["purchase_price"];
    $selling = $_POST["selling_price"];
    $quantity = $_POST["quantity"];
    $low_stock = $_POST["low_stock_level"];

    if (
        $name === "" ||
        $sku === "" ||
        !is_numeric($purchase) ||
        !is_numeric($selling) ||
        !ctype_digit((string)$quantity) ||
        !ctype_digit((string)$low_stock) ||
        (float)$purchase < 0 ||
        (float)$selling < 0
    ) {
        $message = "Please enter valid product details.";
    } else {

        $image = $product["image"];

        // Check whether a new image was uploaded
        if (
            isset($_FILES["image"]) &&
            $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {
            if ($_FILES["image"]["error"] !== UPLOAD_ERR_OK) {
                $message = "Image upload failed.";
            } else {
                $tmp = $_FILES["image"]["tmp_name"];

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($tmp);

                $allowed = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                if (!isset($allowed[$mime])) {
                    $message = "Only JPG, PNG and WEBP images are allowed.";
                } else {
                    $folder = __DIR__ . "/assets/uploads/";

                    $filename = bin2hex(random_bytes(16))
                        . "." . $allowed[$mime];

                    if (!move_uploaded_file(
                        $tmp,
                        $folder . $filename
                    )) {
                        $message = "Unable to save uploaded image.";
                    } else {
                        $image = "assets/uploads/" . $filename;
                    }
                }
            }
        }

        if ($message === "") {

            $update = $conn->prepare(
                "UPDATE products SET
                    product_name = ?,
                    sku = ?,
                    category = ?,
                    description = ?,
                    purchase_price = ?,
                    selling_price = ?,
                    quantity = ?,
                    low_stock_level = ?,
                    image = ?
                 WHERE product_id = ?"
            );

            $update->execute([
                $name,
                $sku,
                $category,
                $description,
                $purchase,
                $selling,
                $quantity,
                $low_stock,
                $image,
                $id
            ]);

            header("Location: products.php");
            exit;
        }
    }

    // Keep the submitted values in the form
    $product = array_merge($product, [
        "product_name" => $name,
        "sku" => $sku,
        "category" => $category,
        "description" => $description,
        "purchase_price" => $purchase,
        "selling_price" => $selling,
        "quantity" => $quantity,
        "low_stock_level" => $low_stock
    ]);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Product</title>

    <style>
        body {
            font-family: Arial;
            background: #f5f0e8;
            padding: 30px;
        }

        .container {
            background: white;
            max-width: 600px;
            margin: auto;
            padding: 30px;
            border-radius: 10px;
        }

        input, textarea {
            width: 100%;
            padding: 10px;
            margin: 8px 0 18px;
            box-sizing: border-box;
        }

        button {
            background: #3b3029;
            color: white;
            padding: 12px 25px;
            border: none;
            cursor: pointer;
        }

        .message {
            color: red;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Edit Clothing Product</h2>

    <p class="message">
        <?php echo htmlspecialchars($message); ?>
    </p>

    <form method="POST" enctype="multipart/form-data">

        <label>Product Name</label>
        <input type="text" name="product_name"
        value="<?php echo htmlspecialchars($product['product_name']); ?>"
        required>

        <label>SKU Code</label>
        <input type="text" name="sku"
        value="<?php echo htmlspecialchars($product['sku']); ?>"
        required>

        <label>Category</label>
        <input type="text" name="category"
        value="<?php echo htmlspecialchars($product['category'] ?? ''); ?>">

        <label>Description</label>
        <textarea name="description"><?php
        echo htmlspecialchars($product['description'] ?? '');
        ?></textarea>

        <label>Purchase Price (RM)</label>
        <input type="number" step="0.01" min="0"
        name="purchase_price"
        value="<?php echo htmlspecialchars($product['purchase_price']); ?>"
        required>

        <label>Selling Price (RM)</label>
        <input type="number" step="0.01" min="0"
        name="selling_price"
        value="<?php echo htmlspecialchars($product['selling_price']); ?>"
        required>

        <label>Quantity</label>
        <input type="number" min="0" name="quantity"
        value="<?php echo (int)$product['quantity']; ?>"
        required>

        <label>Low Stock Level</label>
        <input type="number" min="0" name="low_stock_level"
        value="<?php echo (int)$product['low_stock_level']; ?>"
        required>

        <label>Replace Product Image (Optional)</label>
        <input type="file" name="image"
        accept=".jpg,.jpeg,.png,.webp">

        <br><br>

        <button type="submit">Update Product</button>

        <a href="products.php">Cancel</a>

    </form>

</div>

</body>
</html>
