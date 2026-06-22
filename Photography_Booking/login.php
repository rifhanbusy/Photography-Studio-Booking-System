<?php
// login.php
session_start();
require 'backend/db_connect.php';
$error_msg = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Retrieve user by email
    $stmt = $conn->prepare("SELECT user_ID, full_name, password, role FROM Users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Verify encrypted password [cite: 112, 151]
        if (password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_ID'] = $user['user_ID'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            // Redirect based on role [cite: 113]
            if ($user['role'] === 'Admin') {
                header("Location: admin_dashboard.php");
            } else {
                header("Location: customer_dashboard.php");
            }
            exit();
        } else {
            $error_msg = "Invalid password.";
        }
    } else {
        $error_msg = "No account found with that email.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Photography Studio</title>
    <link rel="stylesheet" href="public/style.css">
</head>
<body>
    <div class="form-container">
        <h2>Login</h2>
        
        <?php if($error_msg): ?> <p class="error"><?php echo $error_msg; ?></p> <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="input-group">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>
            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" class="btn-primary">Login</button>
            <p>Don't have an account? <a href="register.php">Register here</a></p>
        </form>
    </div>
</body>
</html>