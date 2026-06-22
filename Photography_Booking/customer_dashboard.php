<?php
// customer_dashboard.php
session_start();
require 'backend/db_connect.php';

// Protect the page: Redirect to login if not logged in or not a Customer
if (!isset($_SESSION['user_ID']) || $_SESSION['role'] !== 'Customer') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_ID'];
$full_name = htmlspecialchars($_SESSION['full_name']);

// Fetch Booking History for this specific user
$query = "
    SELECT 
        b.booking_ID, 
        b.booking_date, 
        b.booking_time, 
        b.status, 
        p.package_name 
    FROM Bookings b
    JOIN Photography_packages p ON b.package_ID = p.package_ID
    WHERE b.user_ID = ?
    ORDER BY b.booking_date DESC, b.booking_time DESC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$bookings = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Photography Studio</title>
    <link rel="stylesheet" href="public/style.css">
</head>
<body>

    <header class="navbar">
        <div class="logo">Studio Logo</div>
        <nav>
            <a href="customer_dashboard.php">DASHBOARD</a>
            <a href="book_session.php">BOOK A SESSION</a>
            <a href="profile.php">MY PROFILE</a>
            <a href="logout.php" class="btn-logout">LOGOUT</a>
        </nav>
    </header>

    <div class="dashboard-container">
        <div class="welcome-section">
            <h2>Welcome back, <?php echo $full_name; ?>!</h2>
            <p>Here is an overview of your recent bookings and account activity.</p>
        </div>

        <div class="booking-history">
            <h3>Your Booking History</h3>
            
            <?php if (count($bookings) > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Package</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td>#<?php echo htmlspecialchars($booking['booking_ID']); ?></td>
                                <td><?php echo htmlspecialchars($booking['package_name']); ?></td>
                                <td><?php echo htmlspecialchars($booking['booking_date']); ?></td>
                                <td><?php echo htmlspecialchars($booking['booking_time']); ?></td>
                                <td>
                                    <span class="status <?php echo strtolower($booking['status']); ?>">
                                        <?php echo htmlspecialchars($booking['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>You haven't made any bookings yet.</p>
                    <a href="book_session.php" class="btn-primary" style="display:inline-block; width:auto; padding: 10px 20px;">Book Your First Session</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>