<?php
include 'db.php';
include 'notify.php';

// Detect if this is an AJAX request
$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($_POST['ajax']) && $_POST['ajax'] == '1')
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$conn || $conn->connect_error) {
        $error_msg = "Database connection error. Please try again later.";
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => $error_msg]);
            exit;
        } else {
            die($error_msg);
        }
    }

    $name         = trim($_POST['name'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $service      = trim($_POST['service'] ?? '');
    $booking_date = trim($_POST['booking_date'] ?? '');
    $booking_time = trim($_POST['booking_time'] ?? '');

    // Validation
    if (empty($name) || empty($email) || empty($phone) || empty($service) || empty($booking_date) || empty($booking_time)) {
        $msg = "Please fill in all required fields.";
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit;
        } else {
            echo "<script>alert(" . json_encode($msg) . "); window.history.back();</script>";
            exit;
        }
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = "Please provide a valid email address.";
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit;
        } else {
            echo "<script>alert(" . json_encode($msg) . "); window.history.back();</script>";
            exit;
        }
    }

    // Insert booking
    $stmt = $conn->prepare("INSERT INTO bookings (name, email, phone, service, booking_date, booking_time, status) VALUES (?, ?, ?, ?, ?, ?, 'Pending')");
    if (!$stmt) {
        $msg = "Database error preparing booking statement: " . $conn->error;
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit;
        } else {
            die($msg);
        }
    }

    $stmt->bind_param("ssssss", $name, $email, $phone, $service, $booking_date, $booking_time);
    
    if ($stmt->execute()) {
        $stmt->close();

        // Fire email & WhatsApp notifications to all admins
        notify_booking([
            'name'         => $name,
            'email'        => $email,
            'phone'        => $phone,
            'service'      => $service,
            'booking_date' => $booking_date,
            'booking_time' => $booking_time,
        ]);

        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'success',
                'message' => 'Thank you, ' . htmlspecialchars($name) . '! Your session for ' . htmlspecialchars($service) . ' on ' . htmlspecialchars($booking_date) . ' has been booked successfully.'
            ]);
            exit;
        }

        // Standard browser POST response
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Booking Confirmed - M Nas Solutions</title>
            <link rel="stylesheet" href="style.css">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
            <meta http-equiv="refresh" content="5;url=index.php">
            <style>
                body { 
                    display: flex; 
                    align-items: center; 
                    justify-content: center; 
                    min-height: 100vh; 
                    margin: 0;
                    padding: 1.5rem;
                    background: radial-gradient(circle at top, #1e1b4b, #0b1120);
                    color: white;
                    font-family: 'Plus Jakarta Sans', sans-serif;
                }
                .confirmation-card { 
                    max-width: 520px; 
                    width: 100%;
                    padding: 3.5rem 2rem; 
                    background: rgba(30, 41, 59, 0.85);
                    backdrop-filter: blur(16px);
                    border: 1px solid rgba(255,255,255,0.12);
                    border-radius: 24px;
                    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6);
                    text-align: center;
                }
                .success-icon {
                    width: 80px;
                    height: 80px;
                    margin: 0 auto 1.5rem;
                    background: rgba(16, 185, 129, 0.15);
                    color: #10B981;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 2.75rem;
                    box-shadow: 0 0 30px rgba(16, 185, 129, 0.3);
                }
                h2 { font-size: 2rem; font-weight: 700; margin-bottom: 0.75rem; color: #F8FAFC; }
                p { color: #94A3B8; line-height: 1.6; margin-bottom: 1.5rem; font-size: 1.05rem; }
                .booking-details-box {
                    background: rgba(15, 23, 42, 0.6);
                    border: 1px solid rgba(255,255,255,0.08);
                    border-radius: 12px;
                    padding: 1rem 1.25rem;
                    margin-bottom: 2rem;
                    text-align: left;
                    font-size: 0.9rem;
                }
                .booking-details-box div {
                    display: flex;
                    justify-content: space-between;
                    margin-bottom: 0.5rem;
                    color: #cbd5e1;
                }
                .booking-details-box div:last-child { margin-bottom: 0; }
                .redirect-text {
                    font-size: 0.85rem;
                    color: #64748B;
                    margin-top: 1.5rem;
                }
                .btn-primary {
                    display: inline-block;
                    padding: 0.875rem 2rem;
                    background: #4F46E5;
                    color: white;
                    text-decoration: none;
                    border-radius: 9999px;
                    font-weight: 600;
                    transition: all 0.3s ease;
                }
                .btn-primary:hover {
                    background: #4338CA;
                    transform: translateY(-2px);
                }
            </style>
        </head>
        <body>
            <div class="confirmation-card">
                <div class="success-icon"><i class="fas fa-check-circle"></i></div>
                <h2>Booking Confirmed!</h2>
                <p>Thank you, <strong><?php echo htmlspecialchars($name); ?></strong>! Your service request has been received. Our team will contact you shortly.</p>
                <div class="booking-details-box">
                    <div><span>Service:</span><strong><?php echo htmlspecialchars($service); ?></strong></div>
                    <div><span>Date:</span><strong><?php echo htmlspecialchars($booking_date); ?></strong></div>
                    <div><span>Time:</span><strong><?php echo htmlspecialchars($booking_time); ?></strong></div>
                    <div><span>Status:</span><strong style="color: #F59E0B;">Pending Review</strong></div>
                </div>
                <a href="index.php" class="btn-primary">Return to Home</a>
                <div class="redirect-text">Redirecting automatically in <span id="timer">5</span> seconds...</div>
            </div>
            <script>
                let timeLeft = 5;
                const timerElement = document.getElementById('timer');
                const interval = setInterval(() => {
                    timeLeft--;
                    if (timerElement) timerElement.textContent = timeLeft;
                    if (timeLeft <= 0) {
                        clearInterval(interval);
                        window.location.href = 'index.php';
                    }
                }, 1000);
            </script>
        </body>
        </html>
        <?php
    } else {
        $msg = "Error executing booking statement: " . $stmt->error;
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit;
        } else {
            die($msg);
        }
    }
}
?>