<?php
// profile.php
session_start();
require 'backend/db_connect.php';

// Protect the page: Redirect to login if not logged in
if (!isset($_SESSION['user_ID'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_ID'];
$message = '';
$pwd_message = '';

// --- ACTION: Update Profile Information ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $full_name = htmlspecialchars($_POST['full_name']);
    $phone_num = htmlspecialchars($_POST['phone_num']);

    $update_stmt = $conn->prepare("UPDATE Users SET full_name = ?, phone_num = ? WHERE user_ID = ?");
    $update_stmt->bind_param("ssi", $full_name, $phone_num, $user_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['full_name'] = $full_name; // Update session variable
        $message = "<p class='success'>Profile updated successfully!</p>";
    } else {
        $message = "<p class='error'>Error updating profile.</p>";
    }
    $update_stmt->close();
}

// --- ACTION: Change Password ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password !== $confirm_password) {
        $pwd_message = "<p class='error'>New passwords do not match.</p>";
    } else {
        // Verify current password first
        $verify_stmt = $conn->prepare("SELECT password FROM Users WHERE user_ID = ?");
        $verify_stmt->bind_param("i", $user_id);
        $verify_stmt->execute();
        $result = $verify_stmt->get_result();
        $user = $result->fetch_assoc();

        if (password_verify($current_password, $user['password'])) {
            // Hash and update new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $pwd_update = $conn->prepare("UPDATE Users SET password = ? WHERE user_ID = ?");
            $pwd_update->bind_param("si", $hashed_password, $user_id);
            
            if ($pwd_update->execute()) {
                $pwd_message = "<p class='success'>Password changed successfully!</p>";
            } else {
                $pwd_message = "<p class='error'>Error changing password.</p>";
            }
            $pwd_update->close();
        } else {
            $pwd_message = "<p class='error'>Current password is incorrect.</p>";
        }
        $verify_stmt->close();
    }
}

// --- FETCH: Current User Data ---
$stmt = $conn->prepare("SELECT full_name, email, phone_num FROM Users WHERE user_ID = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile - Photography Studio</title>
    <link rel="stylesheet" href="public/style.css">
</head>
<body>

    <header class="navbar">
        <div class="logo">Studio Logo</div>
        <nav>
            <?php if ($_SESSION['role'] === 'Admin'): ?>
                <a href="admin_dashboard.php">DASHBOARD</a>
                <a href="packages.php">MANAGE PACKAGES</a>
            <?php else: ?>
                <a href="customer_dashboard.php">DASHBOARD</a>
                <a href="book_session.php">BOOK A SESSION</a>
            <?php endif; ?>
            <a href="profile.php">MY PROFILE</a>
            <a href="logout.php" class="btn-logout">LOGOUT</a>
        </nav>
    </header>

    <div class="dashboard-container" style="display: flex; gap: 30px; align-items: flex-start;">
        
        <div class="form-container" style="margin: 0; flex: 1;">
            <h2>Personal Information</h2>
            <?php echo $message; ?>
            <form action="profile.php" method="POST">
                <div class="input-group">
                    <label>Email (Cannot be changed)</label>
                    <input type="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" disabled style="background-color: #e9ecef;">
                </div>
                <div class="input-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($user_data['full_name']); ?>" required>
                </div>
                <div class="input-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone_num" value="<?php echo htmlspecialchars($user_data['phone_num']); ?>" required>
                </div>
                <button type="submit" name="update_profile" class="btn-primary">Update Profile</button>
            </form>
        </div>

        <div class="form-container" style="margin: 0; flex: 1;">
            <h2>Change Password</h2>
            <?php echo $pwd_message; ?>
            <form action="profile.php" method="POST">
                <div class="input-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" required>
                </div>
                <div class="input-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required>
                </div>
                <div class="input-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" name="change_password" class="btn-primary">Update Password</button>
            </form>
        </div>

    </div>
       <script src="public/script.js"></script>         
</body>
</html>