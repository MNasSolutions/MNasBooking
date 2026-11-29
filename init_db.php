<?php
include 'C:/wamp64/www/Booking/db.php';

// Create admin_users table
$admin_table = "CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(50) DEFAULT 'admin'
)";

if ($conn->query($admin_table)) {
    echo "Table 'admin_users' created or already exists.\n";
} else {
    echo "Error creating table 'admin_users': " . $conn->error . "\n";
}

// Create bookings table
$bookings_table = "CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    service VARCHAR(100) NOT NULL,
    booking_date DATE NOT NULL,
    booking_time TIME NOT NULL,
    status ENUM('Pending', 'Confirmed', 'Cancelled') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($bookings_table)) {
    echo "Table 'bookings' created or already exists.\n";
} else {
    echo "Error creating table 'bookings': " . $conn->error . "\n";
}

// Create contact_messages table
$contacts_table = "CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($contacts_table)) {
    echo "Table 'contact_messages' created or already exists.\n";
} else {
    echo "Error creating table 'contact_messages': " . $conn->error . "\n";
}

// Insert default admin if not exists
$username = 'admin';
$password = password_hash('admin123', PASSWORD_DEFAULT);
$role = 'Super Admin';

$check_admin = $conn->query("SELECT * FROM admin_users WHERE username = '$username'");
if ($check_admin->num_rows == 0) {
    $stmt = $conn->prepare("INSERT INTO admin_users (username, password, role) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $username, $password, $role);
    if ($stmt->execute()) {
        echo "Default admin user created (admin / admin123).\n";
    } else {
        echo "Error creating default admin user: " . $stmt->error . "\n";
    }
} else {
    echo "Admin user 'admin' already exists.\n";
}

$conn->close();
?>
