<?php
// register.php
require 'backend/db_connect.php';
$error_msg = '';
$success_msg = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone_number'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // 1. Basic Validation
    if ($password !== $confirm_password) {
        $error_msg = "Passwords do not match!";
    } else {
        // 2. Check if email already exists
        $stmt = $conn->prepare("SELECT user_ID FROM Users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error_msg = "Email is already registered. Please login.";
        } else {
            // 3. Encrypt the password 
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role = 'Customer'; // Default role for open registration

            // 4. Insert new user using Prepared Statements to prevent SQL injection 
            $insert_stmt = $conn->prepare("INSERT INTO Users (full_name, email, phone_num, password, role) VALUES (?, ?, ?, ?, ?)");
            $insert_stmt->bind_param("sssss", $fullname, $email, $phone, $hashed_password, $role);
            
            if ($insert_stmt->execute()) {
                $success_msg = "Registration successful! You can now <a href='login.php'>login here</a>.";
            } else {
                $error_msg = "Error: Something went wrong. Please try again.";
            }
            $insert_stmt->close();
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - Photography Studio</title>
    <link rel="stylesheet" href="public/style.css">
</head>
<body>
    <?php include 'navbar_placeholder.php'; // Optional: separate your navbar into its own file later ?>
    
    <div class="form-container">
        <h2>Create an Account</h2>
        
        <?php if($error_msg): ?> <p class="error"><?php echo $error_msg; ?></p> <?php endif; ?>
        <?php if($success_msg): ?> <p class="success"><?php echo $success_msg; ?></p> <?php endif; ?>

        <form action="register.php" method="POST">
            <div class="input-group">
                <label>Full Name</label>
                <input type="text" name="full_name" required>
            </div>
            <div class="input-group">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>
            <div class="input-group">
                <label>Phone Number</label>
                <input type="text" name="phone_number" required>
            </div>
            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <div class="input-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" required>
            </div>
            <button type="submit" class="btn-primary">Register</button>
            <p>Already have an account? <a href="login.php">Login here</a></p>
        </form>
    </div>
    <script src="public/script.js"></script>
</body>
</html>