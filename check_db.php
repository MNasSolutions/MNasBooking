<?php
include 'C:/wamp64/www/Booking/db.php';
$result = $conn->query("SHOW TABLES");
if (!$result) {
    die("Query failed: " . $conn->error);
}
echo "Tables in database:\n";
while ($row = $result->fetch_row()) {
    echo "- " . $row[0] . "\n";
}
?>
