<?php
// contact.php
session_start();
require 'backend/db_connect.php';

// Determine role for navigation
$role = isset($_SESSION['role']) ? $_SESSION['role'] : 'Guest';
$message_status = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_inquiry'])) {
    $name = htmlspecialchars($_POST['name']);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $message = htmlspecialchars($_POST['message']);

    $stmt = $conn->prepare("INSERT INTO Inquiries (name, email, message) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $email, $message);

    if ($stmt->execute()) {
        $message_status = "<p class='success'>Thank you, $name! Your message has been sent to our team.</p>";
    } else {
        $message_status = "<p class='error'>Sorry, there was an error sending your message. Please try again.</p>";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Contact Us - Photography Studio</title>
    <link rel="stylesheet" href="public/style.css">
</head>
<body>

    <!-- Dynamic Navigation -->
    <header class="navbar">
        <div class="logo">Studio Logo</div>
        <nav>
            <?php if ($role === 'Admin'): ?>
                <a href="admin_dashboard.php">DASHBOARD</a>
                <a href="packages.php">MANAGE PACKAGES</a>
                <a href="logout.php" class="btn-logout">LOGOUT</a>
            <?php elseif ($role === 'Customer'): ?>
                <a href="customer_dashboard.php">DASHBOARD</a>
                <a href="book_session.php">BOOK A SESSION</a>
                <a href="packages.php">PACKAGES</a>
                <a href="profile.php">MY PROFILE</a>
                <a href="logout.php" class="btn-logout">LOGOUT</a>
            <?php else: ?>
                <a href="index.php">HOME</a>
                <a href="packages.php">PACKAGES</a>
                <a href="contact.php">CONTACT</a>
                <a href="login.php" class="btn-login">LOGIN</a>
            <?php endif; ?>
        </nav>
    </header>

    <div class="dashboard-container" style="display: flex; gap: 40px; align-items: flex-start;">
        
        <!-- Studio Information -->
        <div style="flex: 1; padding: 20px; background: #f9f9f9; border-radius: 8px;">
            <h2>Get in Touch</h2>
            <p style="margin-top: 15px; line-height: 1.6;">
                Have questions about our photography packages or want to discuss a custom photoshoot? We would love to hear from you!
            </p>
            <div style="margin-top: 30px;">
                <p><strong>&#128205; Location:</strong> 123 Studio Lane, Kuala Lumpur, Malaysia</p>
                <p><strong>&#128222; Phone:</strong> +60 12-345 6789</p>
                <p><strong>&#9993;&#65039; Email:</strong> hello@photostudio.com</p>
                <p><strong>&#8986;&#65039; Hours:</strong> Mon - Sat: 9:00 AM - 6:00 PM</p>
            </div>
        </div>

        <!-- Contact Form -->
        <div class="form-container" style="margin: 0; flex: 1;">
            <h2>Send us a Message</h2>
            <?php echo $message_status; ?>
            <form action="contact.php" method="POST">
                <div class="input-group">
                    <label>Your Name</label>
                    <!-- Pre-fill name if logged in -->
                    <input type="text" name="name" value="<?php echo isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : ''; ?>" required>
                </div>
                <div class="input-group">
                    <label>Your Email</label>
                    <input type="email" name="email" required>
                </div>
                <div class="input-group">
                    <label>Message</label>
                    <textarea name="message" rows="5" required placeholder="How can we help you?"></textarea>
                </div>
                <button type="submit" name="submit_inquiry" class="btn-primary">Send Message</button>
            </form>
        </div>

    </div>

</body>
</html>