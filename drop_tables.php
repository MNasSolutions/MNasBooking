<?php
include 'C:/wamp64/www/Booking/db.php';
$conn->query("DROP TABLE IF EXISTS admin_users");
$conn->query("DROP TABLE IF EXISTS bookings");
$conn->query("DROP TABLE IF EXISTS contact_messages");
echo "Tables dropped.\n";
?>
