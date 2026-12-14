
<?php

require_once "includes/auth.php";
require_once "config/database.php";

$message = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"] ?? ""
    )) {
        die("Invalid form request.");
    }

    $name = trim($_POST["product_name"] ?? "");
    $sku = trim($_POST["sku"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $purchase = $_POST["purchase_price"] ?? "";
    $selling = $_POST["selling_price"] ?? "";
    $lowStock = $_POST["low_stock_level"] ?? "5";

    if (
        $name === "" || $sku === "" ||
        !is_numeric($purchase) || !is_numeric($selling) ||
        !ctype_digit((string)$lowStock) ||
        $purchase < 0 || $selling < 0
    ) {
        $message = "Please enter valid product information.";
    } else {

        $imagePath = null;

        try {

            // Upload product image if provided
            if (
                isset($_FILES["image"]) &&
                $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES["image"]["error"] !== UPLOAD_ERR_OK) {
                    throw new Exception("Image upload failed.");
                }

                if ($_FILES["image"]["size"] > 2 * 1024 * 1024) {
                    throw new Exception("Image must be 2MB or smaller.");
                }

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($_FILES["image"]["tmp_name"]);

                $allowed = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                if (!isset($allowed[$mime])) {
                    throw new Exception("Only JPG, PNG and WEBP images are allowed.");
                }

                $uploadDir = __DIR__ . "/assets/uploads/";

                if (!is_dir($uploadDir)) {
                    throw new Exception("Uploads folder does not exist.");
                }

                $fileName = bin2hex(random_bytes(16)) . "." . $allowed[$mime];

                if (!move_uploaded_file(
                    $_FILES["image"]["tmp_name"],
                    $uploadDir . $fileName
                )) {
                    throw new Exception("Could not save the image.");
                }

                $imagePath = "assets/uploads/" . $fileName;
            }

            $stmt = $conn->prepare(
                "INSERT INTO products
                (product_name, sku, category, description,
                 purchase_price, selling_price, quantity,
                 low_stock_level, image)
                VALUES
                (:name, :sku, :category, :description,
                 :purchase, :selling, 0, :low_stock, :image)"
            );

            $stmt->execute([
                ":name" => $name,
                ":sku" => $sku,
                ":category" => $category,
                ":description" => $description,
                ":purchase" => $purchase,
                ":selling" => $selling,
                ":low_stock" => $lowStock,
                ":image" => $imagePath
            ]);

            $message = "Product added successfully!";

        } catch (PDOException $e) {

            if ($imagePath !== null) {
                @unlink(__DIR__ . "/" . $imagePath);
            }

            if ($e->getCode() === "23000") {
                $message = "This SKU already exists. Use another SKU.";
            } else {
                error_log($e->getMessage());
                $message = "Database error. Please try again.";
            }

        } catch (Exception $e) {

            $message = $e->getMessage();

        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Clothing Product</title>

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
        }

        h2 {
            color: #3b3028;
        }

        label {
            display: block;
            margin-top: 15px;
        }

        input, select, textarea {
            width: 100%;
            padding: 11px;
            margin-top: 7px;
            box-sizing: border-box;
        }

        button {
            margin-top: 20px;
            padding: 13px;
            width: 100%;
            background: #3b3028;
            color: white;
            border: none;
            cursor: pointer;
        }

        .message {
            color: #287a42;
        }

        a {
            color: #3b3028;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Add New Clothing Product</h2>

    <p class="message">
        <?php echo htmlspecialchars($message); ?>
    </p>

    <form method="POST" enctype="multipart/form-data">

        <input type="hidden" name="csrf_token"
        value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

        <label>Product Name</label>
        <input type="text" name="product_name" required>

        <label>SKU Code</label>
        <input type="text" name="sku" required>

        <label>Category</label>
        <select name="category" required>
            <option value="">Select Category</option>
            <option value="Palazzo">Palazzo</option>
            <option value="Anarkali punjabi suit">Anarkali punjabi suit</option>
            <option value="Normal punjabi suit">Normal punjabi suit</option>
            <option value="Sharara">Sharara</option>
            <option value="Lehengha">Lehengha</option>
            <option value="Short kurti">Short kurti</option>
            <option value="Long kurti">Long kurti</option>
            <option value="Sleeveless kurti">Sleeveless kurti</option>
            <option value="Goun">Goun</option>
            <option value="Others">Others</option>
        </select>

        <label>Description</label>
        <textarea name="description" rows="4"></textarea>

        <label>Purchase Price (RM)</label>
        <input type="number" name="purchase_price"
        step="0.01" min="0" required>

        <label>Selling Price (RM)</label>
        <input type="number" name="selling_price"
        step="0.01" min="0" required>

        <label>Low Stock Warning Level</label>
        <input type="number" name="low_stock_level"
        min="0" value="5" required>

        <label>Product Image (JPG, PNG or WEBP, max 2MB)</label>
        <input type="file" name="image"
        accept=".jpg,.jpeg,.png,.webp">

        <button type="submit">Add Product</button>

    </form>

    <p>
        <a href="products.php">View All Products</a>
    </p>

    <p>
        <a href="dashboard.php">Back to Dashboard</a>
    </p>

</div>

</body>
</html>
