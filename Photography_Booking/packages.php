<?php
// packages.php
session_start();
require 'backend/db_connect.php';

// Determine the user's role (defaults to 'Guest' if not logged in)
$role = isset($_SESSION['role']) ? $_SESSION['role'] : 'Guest';
$message = '';

// --- ADMIN ACTIONS ---
if ($role === 'Admin' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // ACTION: Add New Package
    if (isset($_POST['add_package'])) {
        $name = htmlspecialchars($_POST['package_name']);
        $desc = htmlspecialchars($_POST['description']);
        $price = $_POST['price'];
        $duration = $_POST['duration'];

        $stmt = $conn->prepare("INSERT INTO Photography_packages (package_name, description, price, duration) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssdi", $name, $desc, $price, $duration);
        
        if ($stmt->execute()) {
            $message = "<p class='success'>Package '$name' added successfully!</p>";
        } else {
            $message = "<p class='error'>Error adding package.</p>";
        }
        $stmt->close();
    }

    // ACTION: Delete Package
    if (isset($_POST['delete_package'])) {
        $pkg_id = $_POST['package_id'];
        
        $stmt = $conn->prepare("DELETE FROM Photography_packages WHERE package_ID = ?");
        $stmt->bind_param("i", $pkg_id);
        
        if ($stmt->execute()) {
            $message = "<p class='success'>Package deleted successfully.</p>";
        } else {
            $message = "<p class='error'>Cannot delete package. It may be linked to existing customer bookings.</p>";
        }
        $stmt->close();
    }
}

// --- FETCH PACKAGES ---
$packages_query = "SELECT * FROM Photography_packages ORDER BY price ASC";
$packages_result = $conn->query($packages_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Photography Packages - Studio</title>
    <link rel="stylesheet" href="public/style.css">
</head>
<body>

    <header class="navbar">
        <div class="logo">Studio Logo</div>
        <nav>
            <?php if ($role === 'Admin'): ?>
                <a href="admin_dashboard.php">DASHBOARD</a>
                <a href="packages.php">MANAGE PACKAGES</a>
                <a href="admin_inquiries.php">INQUIRIES</a>
                <a href="admin_reports.php">REPORTS</a>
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
                <a href="login.php" class="btn-login">LOGIN</a>
            <?php endif; ?>
        </nav>
    </header>

    <div class="dashboard-container">
        <h2>Photography Packages</h2>
        <p>Browse our available photography sessions and find the perfect fit for your needs.</p>
        <?php echo $message; ?>

        <?php if ($role === 'Admin'): ?>
            <div class="admin-section" style="background: #e9ecef; padding: 20px; border-radius: 8px; margin-top: 20px;">
                <h3>Add a New Package</h3>
                <form action="packages.php" method="POST" class="inline-form" style="background: transparent; padding: 0;">
                    <div class="input-group">
                        <input type="text" name="package_name" placeholder="Package Name" required>
                    </div>
                    <div class="input-group">
                        <input type="number" step="0.01" name="price" placeholder="Price (RM)" required>
                    </div>
                    <div class="input-group">
                        <input type="number" name="duration" placeholder="Duration (Minutes)" required>
                    </div>
                    <div class="input-group" style="flex: 2;">
                        <input type="text" name="description" placeholder="Short Description" required>
                    </div>
                    <button type="submit" name="add_package" class="btn-primary" style="margin-top:0;">Add Package</button>
                </form>
            </div>
            <hr>
        <?php endif; ?>

        <div class="packages-grid">
            <?php if ($packages_result->num_rows > 0): ?>
                <?php while ($pkg = $packages_result->fetch_assoc()): ?>
                    <div class="package-card">
                        <div class="img-placeholder">Sample Image</div>
                        <h3><?php echo htmlspecialchars($pkg['package_name']); ?></h3>
                        <p class="price-tag">RM <?php echo number_format($pkg['price'], 2); ?></p>
                        <p class="duration-tag">&#x23F2; <?php echo $pkg['duration']; ?> Minutes</p>
                        <p class="desc"><?php echo htmlspecialchars($pkg['description']); ?></p>
                        
                        <?php if ($role === 'Admin'): ?>
                            <form action="packages.php" method="POST" style="margin-top: 15px;">
                                <input type="hidden" name="package_id" value="<?php echo $pkg['package_ID']; ?>">
                                <button type="submit" name="delete_package" class="btn-small" style="background-color: #dc3545; width: 100%;">Delete Package</button>
                            </form>
                        <?php elseif ($role === 'Customer'): ?>
                            <a href="book_session.php" class="btn-primary" style="display: block; text-decoration: none; margin-top: 15px;">Book This</a>
                        <?php else: ?>
                            <a href="login.php" class="btn-primary" style="display: block; text-decoration: none; margin-top: 15px;">Login to Book</a>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No packages available at the moment. Please check back later!</p>
            <?php endif; ?>
        </div>

    </div>

</body>
</html>