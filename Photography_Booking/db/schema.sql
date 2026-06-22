CREATE DATABASE IF NOT EXISTS photography_studio;
USE photography_studio;

-- 1. Users Table
CREATE TABLE Users (
    user_ID INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone_num VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('Customer', 'Admin') DEFAULT 'Customer'
);

-- 2. Photography_packages Table
CREATE TABLE Photography_packages (
    package_ID INT AUTO_INCREMENT PRIMARY KEY,
    package_name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    duration INT NOT NULL -- duration in minutes
);

-- 3. Schedules Table
CREATE TABLE Schedules (
    schedule_ID INT AUTO_INCREMENT PRIMARY KEY,
    available_date DATE NOT NULL,
    available_time TIME NOT NULL,
    status ENUM('Available', 'Booked') DEFAULT 'Available'
);

-- 4. Bookings Table
CREATE TABLE Bookings (
    booking_ID INT AUTO_INCREMENT PRIMARY KEY,
    user_ID INT NOT NULL,
    package_ID INT NOT NULL,
    schedule_ID INT NOT NULL,
    booking_date DATE NOT NULL,
    booking_time TIME NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected', 'Completed', 'Cancelled') DEFAULT 'Pending',
    notes TEXT,
    FOREIGN KEY (user_ID) REFERENCES Users(user_ID) ON DELETE CASCADE,
    FOREIGN KEY (package_ID) REFERENCES Photography_packages(package_ID) ON DELETE CASCADE,
    FOREIGN KEY (schedule_ID) REFERENCES Schedules(schedule_ID) ON DELETE CASCADE
);

-- 5. Payments Table
CREATE TABLE Payments (
    payment_ID INT AUTO_INCREMENT PRIMARY KEY,
    booking_ID INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    status ENUM('Pending', 'Paid', 'Failed') DEFAULT 'Pending',
    paid_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (booking_ID) REFERENCES Bookings(booking_ID) ON DELETE CASCADE
);