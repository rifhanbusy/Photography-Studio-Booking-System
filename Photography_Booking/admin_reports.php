<?php
// admin_reports.php
session_start();
require 'backend/db_connect.php';

if (!isset($_SESSION['user_ID']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

// Initialize filter variables
$search_name = $_GET['search_name'] ?? '';
$filter_status = $_GET['filter_status'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// Base query
$query = "
    SELECT b.booking_ID, b.booking_date, b.booking_time, b.status, 
           u.full_name, p.package_name, p.price 
    FROM Bookings b
    JOIN Users u ON b.user_ID = u.user_ID
    JOIN Photography_packages p ON b.package_ID = p.package_ID
    WHERE 1=1
";
$params = [];
$types = "";

// Apply Filters dynamically
if (!empty($search_name)) {
    $query .= " AND u.full_name LIKE ?";
    $params[] = "%" . $search_name . "%";
    $types .= "s";
}
if (!empty($filter_status)) {
    $query .= " AND b.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}
if (!empty($start_date)) {
    $query .= " AND b.booking_date >= ?";
    $params[] = $start_date;
    $types .= "s";
}
if (!empty($end_date)) {
    $query .= " AND b.booking_date <= ?";
    $params[] = $end_date;
    $types .= "s";
}

$query .= " ORDER BY b.booking_date DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$report_data = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calculate Summary Statistics
$total_bookings = count($report_data);
$estimated_revenue = 0;
foreach ($report_data as $row) {
    if ($row['status'] !== 'Cancelled' && $row['status'] !== 'Rejected') {
        $estimated_revenue += $row['price'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reports - Admin Portal</title>
    <link rel="stylesheet" href="public/style.css">
</head>
<body>

    <!-- Navigation (Hidden when printing) -->
    <header class="navbar no-print">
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
        
        <div class="report-header">
            <h2>Booking Reports & Analytics</h2>
            <button onclick="window.print()" class="btn-primary no-print" style="width: auto; padding: 10px 20px;">Print / Save as PDF</button>
        </div>

        <!-- Filter Form (Hidden when printing) -->
        <div class="admin-section no-print" style="background: #e9ecef; padding: 20px; border-radius: 8px;">
            <form action="admin_reports.php" method="GET" class="inline-form" style="background: transparent; padding: 0;">
                <div class="input-group">
                    <label>Customer Name</label>
                    <input type="text" name="search_name" value="<?php echo htmlspecialchars($search_name); ?>" placeholder="Search name...">
                </div>
                <div class="input-group">
                    <label>Status</label>
                    <select name="filter_status">
                        <option value="">All Statuses</option>
                        <option value="Pending" <?php if($filter_status == 'Pending') echo 'selected'; ?>>Pending</option>
                        <option value="Approved" <?php if($filter_status == 'Approved') echo 'selected'; ?>>Approved</option>
                        <option value="Completed" <?php if($filter_status == 'Completed') echo 'selected'; ?>>Completed</option>
                        <option value="Cancelled" <?php if($filter_status == 'Cancelled') echo 'selected'; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="input-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
                </div>
                <div class="input-group">
                    <label>End Date</label>
                    <input type="date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>">
                </div>
                <button type="submit" class="btn-primary" style="margin-top: 20px;">Apply Filters</button>
                <a href="admin_reports.php" class="btn-small" style="margin-top: 20px; display: inline-block; text-decoration: none; text-align: center; background: #6c757d;">Clear</a>
            </form>
        </div>

        <!-- Summary Statistics -->
        <div class="summary-cards" style="margin-top: 20px;">
            <div class="card">
                <h3>Filtered Bookings</h3>
                <p class="stat"><?php echo $total_bookings; ?></p>
            </div>
            <div class="card">
                <h3>Estimated Revenue</h3>
                <p class="stat" style="color: #28a745;">RM <?php echo number_format($estimated_revenue, 2); ?></p>
            </div>
        </div>

        <!-- Data Table -->
        <table class="data-table" style="margin-top: 20px;">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer Name</th>
                    <th>Package</th>
                    <th>Date</th>
                    <th>Price</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($total_bookings > 0): ?>
                    <?php foreach ($report_data as $row): ?>
                        <tr>
                            <td>#<?php echo $row['booking_ID']; ?></td>
                            <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['package_name']); ?></td>
                            <td><?php echo $row['booking_date']; ?></td>
                            <td>RM <?php echo number_format($row['price'], 2); ?></td>
                            <td>
                                <span class="status <?php echo strtolower($row['status']); ?>">
                                    <?php echo $row['status']; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align: center;">No records found matching your filters.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

    </div>
</body>
</html>