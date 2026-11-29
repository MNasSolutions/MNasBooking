<?php
include 'db.php';

header('Content-Type: application/json');

$query = trim($_GET['query'] ?? $_POST['query'] ?? '');

if (empty($query)) {
    echo json_encode(['status' => 'error', 'message' => 'Please provide an email, phone number, or booking reference.']);
    exit;
}

if (!$conn || $conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection offline.']);
    exit;
}

$escaped = $conn->real_escape_string($query);
$sql = "SELECT id, name, email, phone, service, booking_date, booking_time, status, created_at 
        FROM bookings 
        WHERE email = '$escaped' OR phone = '$escaped' OR id = '$escaped'
        ORDER BY created_at DESC LIMIT 5";

$result = $conn->query($sql);
$bookings = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $bookings[] = $row;
    }
    echo json_encode(['status' => 'success', 'bookings' => $bookings]);
} else {
    echo json_encode(['status' => 'not_found', 'message' => 'No appointments found matching this email or phone number.']);
}
?>