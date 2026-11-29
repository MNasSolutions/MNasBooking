<?php
session_start();
include '../db.php';
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit; }
$active_page = 'bookings';
$page_title  = 'Edit Booking — M Nas Admin';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header("Location: manage_bookings.php"); exit; }

/* ── Fetch booking ────────────────────────────────────────── */
$stmt = $conn->prepare("SELECT * FROM bookings WHERE id=?");
$stmt->bind_param("i", $id); $stmt->execute();
$booking = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$booking) { header("Location: manage_bookings.php"); exit; }

$success = ""; $error = "";

/* ── Counts ───────────────────────────────────────────────── */
$pending_count  = 0; $messages_count = 0;
if ($conn && !$conn->connect_error) {
    $r = $conn->query("SELECT COUNT(*) c FROM bookings WHERE status='Pending'");
    if ($r) $pending_count = (int)$r->fetch_assoc()['c'];
    $r = $conn->query("SELECT COUNT(*) c FROM contact_messages");
    if ($r) $messages_count = (int)$r->fetch_assoc()['c'];
}

/* ── Handle update ────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $name   = trim($_POST['name']         ?? '');
    $email  = trim($_POST['email']        ?? '');
    $phone  = trim($_POST['phone']        ?? '');
    $svc    = trim($_POST['service']      ?? '');
    $date   = trim($_POST['booking_date'] ?? '');
    $time   = trim($_POST['booking_time'] ?? '');
    $status = trim($_POST['status']       ?? 'Pending');

    if (!$name || !$email || !$phone || !$svc || !$date || !$time) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $upd = $conn->prepare("UPDATE bookings SET name=?,email=?,phone=?,service=?,booking_date=?,booking_time=?,status=? WHERE id=?");
        if ($upd) {
            $upd->bind_param("sssssssi", $name, $email, $phone, $svc, $date, $time, $status, $id);
            if ($upd->execute()) {
                $success = "Booking #$id updated successfully!";
                $booking = array_merge($booking, [
                    'name'=>$name,'email'=>$email,'phone'=>$phone,
                    'service'=>$svc,'booking_date'=>$date,'booking_time'=>$time,'status'=>$status
                ]);
            } else {
                $error = "Database error: " . $conn->error;
            }
            $upd->close();
        }
    }
}

$services = [
    'Electronics Repair','Technical Support & OS Diagnostics',
    'Network Infrastructure','Cloud Migration',
    'Cyber Security & Malware Removal','Data Recovery',
    'General Technical Consultation'
];

include '_head.php';
?>
<div class="app-shell">
<?php include '_sidebar.php'; ?>
<div class="main-area">

    <header class="topbar">
        <div class="topbar-left">
            <button class="btn-menu-toggle" id="menuToggleBtn"><i class="fas fa-bars"></i></button>
            <div>
                <a href="manage_bookings.php" style="font-size:0.78rem;color:var(--text-muted);display:flex;align-items:center;gap:0.3rem;margin-bottom:2px;text-decoration:none;">
                    <i class="fas fa-arrow-left"></i> All Bookings
                </a>
                <div class="topbar-title">Edit Booking #<?php echo $id; ?></div>
            </div>
        </div>
        <div class="topbar-right">
            <a href="../index.php" target="_blank" class="topbar-site-btn"><i class="fas fa-globe"></i><span class="hide-xs"> View Site</span></a>
            <button class="topbar-action-btn btn-theme-toggle"><i class="fas fa-moon theme-icon"></i></button>
            <div class="topbar-avatar"><?php echo strtoupper(substr($_SESSION['admin'],0,2)); ?></div>
        </div>
    </header>

    <div class="page-content">

        <?php if ($success): ?>
        <div class="alert alert-success" data-auto-dismiss="5000">
            <div class="alert-left"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div>
            <?php
                $wa = preg_replace('/[^0-9]/','', $booking['phone']);
                $wm = urlencode("Hello {$booking['name']}! Your booking details have been updated by M Nas Solutions. Service: *{$booking['service']}* on *{$booking['booking_date']}* at *{$booking['booking_time']}*. Status: {$booking['status']}.");
            ?>
            <a href="https://wa.me/<?php echo $wa; ?>?text=<?php echo $wm; ?>" target="_blank" class="btn btn-wa btn-sm">
                <i class="fab fa-whatsapp"></i> Notify Customer on WhatsApp
            </a>
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-error"><div class="alert-left"><i class="fas fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div></div>
        <?php endif; ?>

        <div class="page-header">
            <div class="page-header-left">
                <h1>Edit Booking #<?php echo $id; ?></h1>
                <p>Customer: <strong><?php echo htmlspecialchars($booking['name']); ?></strong></p>
            </div>
            <div class="page-header-actions">
                <a href="../index.php" target="_blank" class="back-to-site-btn"><i class="fas fa-globe"></i> Back to Site</a>
                <a href="manage_bookings.php" class="btn btn-ghost btn-sm"><i class="fas fa-arrow-left"></i> All Bookings</a>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 340px;gap:1.5rem;max-width:900px;">

            <!-- Edit Form -->
            <div class="card">
                <div class="card-header">
                    <div class="card-header-left"><h2>Booking Details</h2></div>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Full Name <span>*</span></label>
                                <input type="text" name="name" class="form-control"
                                    value="<?php echo htmlspecialchars($booking['name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email <span>*</span></label>
                                <input type="email" name="email" class="form-control"
                                    value="<?php echo htmlspecialchars($booking['email']); ?>" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Phone <span>*</span></label>
                                <input type="tel" name="phone" class="form-control"
                                    value="<?php echo htmlspecialchars($booking['phone']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Status <span>*</span></label>
                                <select name="status" class="form-control" required>
                                    <option value="Pending"   <?php echo $booking['status']==='Pending'   ? 'selected':''; ?>>Pending Review</option>
                                    <option value="Confirmed" <?php echo $booking['status']==='Confirmed' ? 'selected':''; ?>>Confirmed</option>
                                    <option value="Cancelled" <?php echo $booking['status']==='Cancelled' ? 'selected':''; ?>>Cancelled</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Service <span>*</span></label>
                            <select name="service" class="form-control" required>
                                <?php foreach ($services as $s): ?>
                                <option value="<?php echo htmlspecialchars($s); ?>"
                                    <?php echo (strpos($booking['service'],$s)!==false||$booking['service']===$s)?'selected':''; ?>>
                                    <?php echo htmlspecialchars($s); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Date <span>*</span></label>
                                <input type="date" name="booking_date" class="form-control"
                                    value="<?php echo htmlspecialchars($booking['booking_date']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Time <span>*</span></label>
                                <input type="time" name="booking_time" class="form-control"
                                    value="<?php echo htmlspecialchars($booking['booking_time']); ?>" required>
                            </div>
                        </div>
                        <div style="display:flex;gap:0.75rem;margin-top:0.5rem;flex-wrap:wrap;">
                            <button type="submit" name="update" class="btn btn-primary" style="flex:1;padding:0.9rem;">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                            <a href="manage_bookings.php" class="btn btn-ghost" style="padding:0.9rem 1.5rem;">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Summary Panel -->
            <div style="display:flex;flex-direction:column;gap:1rem;">
                <div class="card">
                    <div class="card-header"><div class="card-header-left"><h2>Quick Actions</h2></div></div>
                    <div class="card-body" style="display:flex;flex-direction:column;gap:0.6rem;">
                        <?php
                        $wa  = preg_replace('/[^0-9]/','', $booking['phone']);
                        $wmc = urlencode("Hello {$booking['name']}! 🎉 Your *{$booking['service']}* appointment on *{$booking['booking_date']}* at *{$booking['booking_time']}* is CONFIRMED by M Nas Solutions!");
                        $wmr = urlencode("Hello {$booking['name']}, regarding your upcoming appointment for *{$booking['service']}* on *{$booking['booking_date']}*...");
                        ?>
                        <a href="https://wa.me/<?php echo $wa; ?>?text=<?php echo $wmc; ?>" target="_blank" class="btn btn-wa" style="justify-content:center;">
                            <i class="fab fa-whatsapp"></i> Send Confirmation WA
                        </a>
                        <a href="https://wa.me/<?php echo $wa; ?>?text=<?php echo $wmr; ?>" target="_blank" class="btn btn-ghost" style="justify-content:center;">
                            <i class="fab fa-whatsapp"></i> Custom WhatsApp
                        </a>
                        <a href="mailto:<?php echo htmlspecialchars($booking['email']); ?>?subject=Your+<?php echo urlencode($booking['service']); ?>+Appointment"
                           class="btn btn-ghost" style="justify-content:center;">
                            <i class="fas fa-envelope"></i> Email Customer
                        </a>
                        <?php if ($booking['status'] !== 'Confirmed'): ?>
                        <a href="manage_bookings.php?approve=<?php echo $id; ?>" class="btn btn-success" style="justify-content:center;">
                            <i class="fas fa-check-circle"></i> Confirm Booking
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><div class="card-header-left"><h2>Booking Info</h2></div></div>
                    <div class="card-body">
                        <div style="display:flex;flex-direction:column;gap:0.6rem;font-size:0.82rem;">
                            <div style="display:flex;justify-content:space-between;">
                                <span style="color:var(--text-muted);">Booking ID</span>
                                <strong>#<?php echo $id; ?></strong>
                            </div>
                            <div style="display:flex;justify-content:space-between;">
                                <span style="color:var(--text-muted);">Status</span>
                                <span class="badge <?php echo strtolower($booking['status'])==='confirmed'?'badge-confirmed':(strtolower($booking['status'])==='cancelled'?'badge-cancelled':'badge-pending'); ?>">
                                    <?php echo htmlspecialchars($booking['status']); ?>
                                </span>
                            </div>
                            <div style="display:flex;justify-content:space-between;">
                                <span style="color:var(--text-muted);">Booked on</span>
                                <strong><?php echo date('M d, Y', strtotime($booking['created_at'])); ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
</div>

<?php include '_mobile_nav.php'; ?>
<div class="toast-container"></div>
<?php include '_page_js.php'; ?>
</body>
</html>
