<?php
// admin_dashboard.php
session_start();
require 'backend/db_connect.php';

// Protect the page: Only 'Admin' role can access
if (!isset($_SESSION['user_ID']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

$message = '';

// --- ACTION: Update Booking Status ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_status'])) {
    $booking_id = (int)$_POST['booking_id'];
    $new_status = $_POST['status']; // e.g., Approved, Rejected, Completed
    
    $update_stmt = $conn->prepare("UPDATE Bookings SET status = ? WHERE booking_ID = ?");
    $update_stmt->bind_param("si", $new_status, $booking_id);
    
    if ($update_stmt->execute()) {
        $message = "<p class='success'>Booking #$booking_id successfully updated to $new_status.</p>";
    } else {
        $message = "<p class='error'>Error updating booking status.</p>";
    }
    $update_stmt->close();
}

// --- ACTION: Add New Schedule ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_schedule'])) {
    $new_date = $_POST['available_date'];
    $new_time = $_POST['available_time'];
    
    $sched_stmt = $conn->prepare("INSERT INTO Schedules (available_date, available_time) VALUES (?, ?)");
    $sched_stmt->bind_param("ss", $new_date, $new_time);
    
    if ($sched_stmt->execute()) {
        $message .= "<p class='success'>New schedule slot added successfully.</p>";
    } else {
        $message .= "<p class='error'>Error adding new schedule.</p>";
    }
    $sched_stmt->close();
}

// --- FETCH: Summary Statistics ---
$total_bookings = $conn->query("SELECT COUNT(*) as count FROM Bookings")->fetch_assoc()['count'];
$pending_bookings = $conn->query("SELECT COUNT(*) as count FROM Bookings WHERE status = 'Pending'")->fetch_assoc()['count'];
$total_customers = $conn->query("SELECT COUNT(*) as count FROM Users WHERE role = 'Customer'")->fetch_assoc()['count'];

// --- FETCH: All Bookings ---
$bookings_query = "
    SELECT b.booking_ID, b.booking_date, b.booking_time, b.status, b.notes, 
           u.full_name, p.package_name 
    FROM Bookings b
    JOIN Users u ON b.user_ID = u.user_ID
    JOIN Photography_packages p ON b.package_ID = p.package_ID
    ORDER BY b.booking_date DESC, b.booking_time DESC
";
$bookings = $conn->query($bookings_query)->fetch_all(MYSQLI_ASSOC);

// --- FETCH: Recent Schedules ---
$schedules = $conn->query("SELECT * FROM Schedules ORDER BY available_date DESC, available_time DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Photography Studio</title>
    <link rel="stylesheet" href="public/style.css">
</head>
<body>

    <header class="navbar">
        <div class="logo">Admin Portal</div>
        <nav>
            <a href="admin_dashboard.php">DASHBOARD</a>
            <a href="packages.php">MANAGE PACKAGES</a>
            <a href="admin_inquiries.php">INQUIRIES</a>
            <a href="admin_reports.php">REPORTS</a>
            <a href="logout.php" class="btn-logout">LOGOUT</a>
        </nav>
    </header>

    <div class="dashboard-container">
        <h2>Admin Overview</h2>
        <?php echo $message; ?>

        <div class="summary-cards">
            <div class="card">
                <h3>Total Bookings</h3>
                <p class="stat"><?php echo $total_bookings; ?></p>
            </div>
            <div class="card">
                <h3>Pending Approvals</h3>
                <p class="stat" style="color: #856404;"><?php echo $pending_bookings; ?></p>
            </div>
            <div class="card">
                <h3>Total Customers</h3>
                <p class="stat"><?php echo $total_customers; ?></p>
            </div>
        </div>

        <hr>

        <div class="admin-section">
            <h3>Manage Bookings</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Package</th>
                        <th>Date & Time</th>
                        <th>Current Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td>#<?php echo $booking['booking_ID']; ?></td>
                            <td><?php echo htmlspecialchars($booking['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($booking['package_name']); ?></td>
                            <td><?php echo $booking['booking_date'] . ' ' . $booking['booking_time']; ?></td>
                            <td>
                                <span class="status <?php echo strtolower($booking['status']); ?>">
                                    <?php echo $booking['status']; ?>
                                </span>
                            </td>
                            <td>
                                <form action="admin_dashboard.php" method="POST" style="display:flex; gap:5px;">
                                    <input type="hidden" name="booking_id" value="<?php echo $booking['booking_ID']; ?>">
                                    <select name="status" class="status-dropdown">
                                        <option value="Pending" <?php if($booking['status'] == 'Pending') echo 'selected'; ?>>Pending</option>
                                        <option value="Approved" <?php if($booking['status'] == 'Approved') echo 'selected'; ?>>Approved</option>
                                        <option value="Completed" <?php if($booking['status'] == 'Completed') echo 'selected'; ?>>Completed</option>
                                        <option value="Rejected" <?php if($booking['status'] == 'Rejected') echo 'selected'; ?>>Rejected</option>
                                        <option value="Cancelled" <?php if($booking['status'] == 'Cancelled') echo 'selected'; ?>>Cancelled</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn-small">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <hr>

        <div class="admin-section">
            <h3>Add New Availability</h3>
            <form action="admin_dashboard.php" method="POST" class="inline-form">
                <div class="input-group">
                    <input type="date" name="available_date" required>
                </div>
                <div class="input-group">
                    <input type="time" name="available_time" required>
                </div>
                <button type="submit" name="add_schedule" class="btn-primary" style="margin-top:0;">Add Slot</button>
            </form>
        </div>

    </div>
     <script src="public/script.js"></script>                   
</body>
</html>