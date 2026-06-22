<?php
// book_session.php
session_start();
require 'backend/db_connect.php';

// Protect the page
if (!isset($_SESSION['user_ID']) || $_SESSION['role'] !== 'Customer') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_ID'];
$message = '';

// Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $package_id = $_POST['package_id'];
    $schedule_id = $_POST['schedule_id'];
    $notes = htmlspecialchars($_POST['notes']);

    // Fetch the specific date and time from the selected schedule
    $sched_stmt = $conn->prepare("SELECT available_date, available_time FROM Schedules WHERE schedule_ID = ? AND status = 'Available'");
    $sched_stmt->bind_param("i", $schedule_id);
    $sched_stmt->execute();
    $sched_result = $sched_stmt->get_result();

    if ($sched_result->num_rows === 1) {
        $schedule = $sched_result->fetch_assoc();
        $b_date = $schedule['available_date'];
        $b_time = $schedule['available_time'];

        // Begin Transaction to ensure both tables update safely
        $conn->begin_transaction();

        try {
            // 1. Insert into Bookings
            $book_stmt = $conn->prepare("INSERT INTO Bookings (user_ID, package_ID, schedule_ID, booking_date, booking_time, notes) VALUES (?, ?, ?, ?, ?, ?)");
            $book_stmt->bind_param("iiisss", $user_id, $package_id, $schedule_id, $b_date, $b_time, $notes);
            $book_stmt->execute();

            // 2. Update Schedules table to 'Booked'
            $update_sched = $conn->prepare("UPDATE Schedules SET status = 'Booked' WHERE schedule_ID = ?");
            $update_sched->bind_param("i", $schedule_id);
            $update_sched->execute();

            // Commit transaction
            $conn->commit();
            $message = "<p class='success'>Booking successful! View your <a href='customer_dashboard.php'>dashboard</a>.</p>";
        } catch (Exception $e) {
            $conn->rollback();
            $message = "<p class='error'>Booking failed: " . $e->getMessage() . "</p>";
        }
    } else {
        $message = "<p class='error'>Sorry, that time slot is no longer available.</p>";
    }
}

// Fetch Packages for Dropdown
$packages = $conn->query("SELECT * FROM Photography_packages");

// Fetch Available Schedules for Dropdown
$schedules = $conn->query("SELECT * FROM Schedules WHERE status = 'Available' ORDER BY available_date ASC, available_time ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book a Session - Photography Studio</title>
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

    <div class="form-container" style="max-width: 600px;">
        <h2>Book a Photography Session</h2>
        <?php echo $message; ?>

        <form action="book_session.php" method="POST">
            <div class="input-group">
                <label>Select Package</label>
                <select name="package_id" required>
                    <option value="" disabled selected>-- Choose a Package --</option>
                    <?php while($pkg = $packages->fetch_assoc()): ?>
                        <option value="<?php echo $pkg['package_ID']; ?>">
                            <?php echo htmlspecialchars($pkg['package_name']) . " (RM" . $pkg['price'] . ")"; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="input-group">
                <label>Select Date & Time</label>
                <select name="schedule_id" required>
                    <option value="" disabled selected>-- Choose an Available Slot --</option>
                    <?php while($sch = $schedules->fetch_assoc()): ?>
                        <option value="<?php echo $sch['schedule_ID']; ?>">
                            <?php echo $sch['available_date'] . " at " . $sch['available_time']; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="input-group">
                <label>Additional Notes (Optional)</label>
                <textarea name="notes" rows="4" placeholder="Any specific requests or themes?"></textarea>
            </div>

            <button type="submit" class="btn-primary">Confirm Booking</button>
        </form>
    </div>

</body>
</html>