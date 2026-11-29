<?php
$servername = "localhost";
$username = "root";
$password = "";

$conn = new mysqli($servername, $username, $password);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS company_booking";
if ($conn->query($sql) === TRUE) {
    echo "Database created successfully\n";
} else {
    echo "Error creating database: " . $conn->error . "\n";
}

$conn->select_db("company_booking");

// Create bookings table
$sql = "CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    service VARCHAR(100) NOT NULL,
    booking_date DATE NOT NULL,
    booking_time TIME NOT NULL,
    status VARCHAR(50) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "Table bookings created successfully\n";
}

// Create admin_users table
$sql = "CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(50) DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "Table admin_users created successfully\n";
}

// Create contact_messages table
$sql = "CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    subject VARCHAR(255),
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "Table contact_messages created successfully\n";
}


// Insert super admin
$admin_pass = password_hash("mmm111sss222@", PASSWORD_DEFAULT);
$admin_user1 = "mnassolutions007@gmail.com";
$admin_user2 = "mnasonlinemart@gmail.com";

$stmt = $conn->prepare("INSERT IGNORE INTO admin_users (username, email, password, role) VALUES (?, ?, ?, 'super_admin')");

$stmt->bind_param("sss", $admin_user1, $admin_user1, $admin_pass);
$stmt->execute();

$stmt->bind_param("sss", $admin_user2, $admin_user2, $admin_pass);
$stmt->execute();

// Insert Sample Bookings for demonstration
$conn->query("INSERT IGNORE INTO bookings (name, email, phone, service, booking_date, booking_time, status) VALUES 
('John Doe', 'john@example.com', '+234 801 234 5678', 'Electronics', '2026-03-15', '10:00:00', 'Pending'),
('Jane Smith', 'jane@test.com', '+234 902 345 6789', 'Support', '2026-03-16', '14:30:00', 'Confirmed')");

echo "Admin users and sample data created successfully\n";
echo "Setup complete\n";
$conn->close();
?>

