
<?php
require_once "config/database.php";

$message = "";

$stmt = $conn->query("SELECT COUNT(*) FROM admin");
$adminExists = $stmt->fetchColumn() > 0;

if ($_SERVER["REQUEST_METHOD"] === "POST" && !$adminExists) {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || strlen($password) < 10) {
        $message = "Enter a username and a password of at least 10 characters.";
    } else {

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare(
            "INSERT INTO admin (username, password)
             VALUES (:username, :password)"
        );

        $stmt->execute([
            ":username" => $username,
            ":password" => $hashedPassword
        ]);

        $adminExists = true;
        $message = "Admin account created successfully! Delete create_admin.php now.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Admin</title>
</head>
<body>

<h2>Create Administrator Account</h2>

<p><?php echo htmlspecialchars($message); ?></p>

<?php if (!$adminExists): ?>

<form method="POST">
    <label>Username:</label><br>
    <input type="text" name="username" required><br><br>

    <label>Password (minimum 10 characters):</label><br>
    <input type="password" name="password" required minlength="10"><br><br>

    <button type="submit">Create Admin</button>
</form>

<?php else: ?>

<p>An admin account already exists. No further accounts can be created here.</p>

<?php endif; ?>

</body>
</html>
