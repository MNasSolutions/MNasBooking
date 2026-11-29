<?php
session_start();
include '../db.php';
include '../notify.php';
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit; }
$active_page = 'dashboard';
$page_title  = 'Dashboard — M Nas Admin';

/* ── CSV Export ────────────────────────────────────────────────── */
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=bookings_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output','w');
    fputcsv($out, ['ID','Name','Email','Phone','Service','Date','Time','Status','Booked At']);
    if ($conn && !$conn->connect_error) {
        $res = $conn->query("SELECT id,name,email,phone,service,booking_date,booking_time,status,created_at FROM bookings ORDER BY created_at DESC");
        while ($r = $res->fetch_assoc()) fputcsv($out, $r);
    }
    fclose($out); exit;
}

/* ── Delete booking ────────────────────────────────────────────── */
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $s  = $conn->prepare("DELETE FROM bookings WHERE id=?");
    if ($s) { $s->bind_param("i",$id); $s->execute(); $s->close(); }
    header("Location: dashboard.php?msg=deleted"); exit;
}

/* ── Confirm booking ───────────────────────────────────────────── */
if (isset($_GET['approve'])) {
    $id = intval($_GET['approve']);
    $s  = $conn->prepare("UPDATE bookings SET status='Confirmed' WHERE id=?");
    if ($s) { $s->bind_param("i",$id); $s->execute(); $s->close(); }
    $nr = $conn->query("SELECT * FROM bookings WHERE id={$id} LIMIT 1");
    if ($nr && $row = $nr->fetch_assoc()) notify_booking_confirmed($row);
    header("Location: dashboard.php?msg=approved&nid={$id}"); exit;
}

/* ── Broadcast message ─────────────────────────────────────────── */
$bc_result  = null;
$bc_success = '';
if (isset($_POST['send_broadcast'])) {
    $subj = trim($_POST['bcast_subject'] ?? '');
    $body = trim($_POST['bcast_message'] ?? '');
    if ($subj && $body) {
        $bc_result  = notify_broadcast($subj, $body, $conn);
        $bc_success = "Emails sent to <strong>{$bc_result['sent']}</strong> customer(s)." .
                      ($bc_result['failed'] > 0 ? " {$bc_result['failed']} failed." : "");
    }
}

/* ── Stats ─────────────────────────────────────────────────────── */
$stats = ['total'=>0,'pending'=>0,'confirmed'=>0,'cancelled'=>0,'messages'=>0];
if ($conn && !$conn->connect_error) {
    foreach ([
        'total'     => "SELECT COUNT(*) c FROM bookings",
        'pending'   => "SELECT COUNT(*) c FROM bookings WHERE status='Pending'",
        'confirmed' => "SELECT COUNT(*) c FROM bookings WHERE status='Confirmed'",
        'cancelled' => "SELECT COUNT(*) c FROM bookings WHERE status='Cancelled'",
        'messages'  => "SELECT COUNT(*) c FROM contact_messages",
    ] as $k => $q) {
        $r = $conn->query($q);
        if ($r) $stats[$k] = (int)$r->fetch_assoc()['c'];
    }
}

/* ── Recent bookings ───────────────────────────────────────────── */
$filter = $_GET['status'] ?? 'All';
$where  = ($filter !== 'All' && $conn) ? "WHERE status='" . $conn->real_escape_string($filter) . "'" : "";
$recent = $conn ? $conn->query("SELECT * FROM bookings {$where} ORDER BY created_at DESC LIMIT 20") : null;

/* ── Recent messages ───────────────────────────────────────────── */
$msgs = $conn ? $conn->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 5") : null;

/* ── Approved flash row ────────────────────────────────────────── */
$approved_row = null;
if (isset($_GET['nid'])) {
    $nid = intval($_GET['nid']);
    $nr  = $conn ? $conn->query("SELECT * FROM bookings WHERE id={$nid} LIMIT 1") : null;
    if ($nr) $approved_row = $nr->fetch_assoc();
}

/* ── Mobile nav counts ─────────────────────────────────────────── */
$pending_count  = $stats['pending'];
$messages_count = $stats['messages'];

include '_head.php';
?>
<div class="app-shell">
<?php include '_sidebar.php'; ?>
<div class="main-area">

<!-- ── Topbar ─────────────────────────────────────────────────── -->
<header class="topbar">
    <div class="topbar-left">
        <button class="btn-menu-toggle" id="menuToggleBtn" aria-label="Open menu">
            <i class="fas fa-bars"></i>
        </button>
        <div>
            <div class="topbar-title">Dashboard</div>
            <div class="topbar-subtitle">Welcome back, <?php echo htmlspecialchars($_SESSION['admin']); ?></div>
        </div>
    </div>
    <div class="topbar-right">
        <a href="../index.php" target="_blank" class="topbar-site-btn" title="View Public Website">
            <i class="fas fa-globe"></i>
            <span class="hide-xs"> View Site</span>
        </a>
        <button class="topbar-action-btn btn-theme-toggle" title="Toggle dark/light mode">
            <i class="fas fa-moon theme-icon"></i>
        </button>
        <div class="topbar-avatar" title="<?php echo htmlspecialchars($_SESSION['admin']); ?>">
            <?php echo strtoupper(substr($_SESSION['admin'],0,2)); ?>
        </div>
    </div>
</header>

<!-- ── Page Content ───────────────────────────────────────────── -->
<div class="page-content">

    <!-- ── Flash Alerts ───────────────────────────────────────── -->
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'approved'): ?>
    <div class="alert alert-success" data-auto-dismiss="7000">
        <div class="alert-left">
            <i class="fas fa-check-circle"></i>
            Appointment confirmed and customer notified by email automatically!
        </div>
        <?php if ($approved_row):
            $wa = preg_replace('/[^0-9]/','', $approved_row['phone']);
            $wm = urlencode("Hello {$approved_row['name']}! 🎉 Your *{$approved_row['service']}* appointment on *{$approved_row['booking_date']}* at *{$approved_row['booking_time']}* is CONFIRMED by M Nas Solutions. See you soon!");
        ?>
        <a href="https://wa.me/<?php echo $wa; ?>?text=<?php echo $wm; ?>" target="_blank" class="btn btn-wa btn-sm">
            <i class="fab fa-whatsapp"></i> WhatsApp Customer Now
        </a>
        <?php endif; ?>
    </div>
    <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
    <div class="alert alert-error" data-auto-dismiss="4000">
        <div class="alert-left"><i class="fas fa-trash"></i> Booking deleted.</div>
    </div>
    <?php endif; ?>

    <?php if ($bc_success): ?>
    <div class="alert alert-success" data-auto-dismiss="12000">
        <div class="alert-left"><i class="fas fa-paper-plane"></i> <?php echo $bc_success; ?> WhatsApp links ready below ↓</div>
        <?php if (!empty($bc_result['wa_broadcast'])): ?>
        <a href="<?php echo htmlspecialchars($bc_result['wa_broadcast']); ?>" target="_blank" class="btn btn-wa btn-sm">
            <i class="fab fa-whatsapp"></i> WhatsApp Broadcast
        </a>
        <?php endif; ?>
    </div>

    <?php if (!empty($bc_result['wa_links'])): ?>
    <div class="card" style="margin-bottom:1.5rem;border-color:rgba(37,211,102,0.3);">
        <div class="card-header" style="background:rgba(37,211,102,0.06);">
            <div class="card-header-left">
                <h2 style="color:#25D366;display:flex;align-items:center;gap:0.5rem;">
                    <i class="fab fa-whatsapp"></i> Send WhatsApp to <?php echo count($bc_result['wa_links']); ?> Customer(s)
                </h2>
                <p>Click "Send All" to open each customer's WhatsApp chat one by one (1.5s apart to avoid popup blockers).</p>
            </div>
            <div class="card-header-actions">
                <button type="button" id="sendAllWaBtn" onclick="sendAllWhatsApp()" class="btn btn-wa">
                    <i class="fab fa-whatsapp"></i> Send All (<?php echo count($bc_result['wa_links']); ?>)
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="wa-customer-list" id="waLinksContainer">
                <?php foreach ($bc_result['wa_links'] as $i => $wl): ?>
                <a href="<?php echo htmlspecialchars($wl['link']); ?>" target="_blank"
                   id="waLink<?php echo $i; ?>" class="btn btn-wa btn-sm"
                   onclick="this.classList.add('wa-sent')">
                    <i class="fab fa-whatsapp"></i> <?php echo htmlspecialchars($wl['name']); ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <script>
    var _waLinks  = <?php echo json_encode(array_column($bc_result['wa_links'],'link')); ?>;
    var _waIdx    = 0;
    function sendAllWhatsApp() {
        var btn = document.getElementById('sendAllWaBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Opening chats…';
        (function next() {
            if (_waIdx >= _waLinks.length) {
                btn.innerHTML = '<i class="fas fa-check"></i> All ' + _waLinks.length + ' chats opened!';
                btn.style.background = '#059669';
                return;
            }
            window.open(_waLinks[_waIdx], '_blank');
            var el = document.getElementById('waLink' + _waIdx);
            if (el) el.classList.add('wa-sent');
            _waIdx++;
            setTimeout(next, 1500);
        })();
    }
    </script>
    <?php endif; ?>
    <?php endif; ?>

    <!-- ── Page Header ────────────────────────────────────────── -->
    <div class="page-header">
        <div class="page-header-left">
            <h1>Overview</h1>
            <p>M Nas Solutions — Super Admin Control Centre</p>
        </div>
        <div class="page-header-actions">
            <a href="../index.php" target="_blank" class="back-to-site-btn">
                <i class="fas fa-globe"></i> Back to Site
            </a>
            <a href="?export=csv" class="btn btn-ghost btn-sm">
                <i class="fas fa-download"></i><span class="hide-xs"> Export CSV</span>
            </a>
            <a href="manage_bookings.php" class="btn btn-primary btn-sm">
                <i class="fas fa-calendar-check"></i><span class="hide-xs"> All Bookings</span>
            </a>
        </div>
    </div>

    <!-- ── Stats Grid ─────────────────────────────────────────── -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-card-top">
                <div class="stat-icon blue"><i class="fas fa-calendar-alt"></i></div>
                <span class="stat-trend flat">Total</span>
            </div>
            <div class="stat-value"><?php echo $stats['total']; ?></div>
            <div class="stat-label">Total Appointments</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-top">
                <div class="stat-icon amber"><i class="fas fa-clock"></i></div>
                <span class="stat-trend down"><?php echo $stats['pending']; ?> new</span>
            </div>
            <div class="stat-value" style="color:var(--accent)"><?php echo $stats['pending']; ?></div>
            <div class="stat-label">Pending Review</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-top">
                <div class="stat-icon green"><i class="fas fa-check-double"></i></div>
                <span class="stat-trend up">Done</span>
            </div>
            <div class="stat-value" style="color:var(--secondary)"><?php echo $stats['confirmed']; ?></div>
            <div class="stat-label">Confirmed</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-top">
                <div class="stat-icon blue"><i class="fas fa-inbox"></i></div>
                <span class="stat-trend flat">Messages</span>
            </div>
            <div class="stat-value" style="color:var(--primary)"><?php echo $stats['messages']; ?></div>
            <div class="stat-label">Customer Inquiries</div>
        </div>
    </div>

    <!-- ── WhatsApp Band ──────────────────────────────────────── -->
    <div class="wa-band">
        <div class="wa-band-left">
            <div class="wa-band-icon"><i class="fab fa-whatsapp"></i></div>
            <div>
                <div class="wa-band-title">WhatsApp &amp; Email Notifications Active</div>
                <div class="wa-band-sub">
                    New bookings auto-email <strong>mnassolutions007@gmail.com</strong>,
                    <strong>send2muhammadsaadahmad@gmail.com</strong>,
                    <strong>mnassolutions@gmail.com</strong> &amp; WhatsApp <strong>+234 706 903 6157</strong>
                </div>
            </div>
        </div>
        <a href="https://wa.me/2347069036157?text=Hello%20M%20Nas%20Admin%2C%20notification%20system%20is%20active!" target="_blank" class="btn btn-wa btn-sm">
            <i class="fab fa-whatsapp"></i> Test WhatsApp
        </a>
    </div>

    <!-- ── Broadcast Panel ────────────────────────────────────── -->
    <div class="broadcast-panel">
        <div style="display:flex;align-items:center;gap:0.85rem;margin-bottom:1.1rem;flex-wrap:wrap;">
            <div style="width:42px;height:42px;border-radius:10px;background:linear-gradient(135deg,var(--primary),#06B6D4);color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;">
                <i class="fas fa-bullhorn"></i>
            </div>
            <div>
                <h3>Send Broadcast Message to All Customers</h3>
                <p>Emails every booked customer automatically + generates WhatsApp links for each.</p>
            </div>
        </div>
        <form method="POST" style="display:grid;gap:0.75rem;">
            <input type="text" name="bcast_subject" class="form-control"
                placeholder="Subject — e.g. New Service Available / Schedule Change" required>
            <textarea name="bcast_message" class="form-control" rows="3"
                placeholder="Your message to all customers…" required style="resize:vertical;"></textarea>
            <div style="display:flex;gap:0.65rem;flex-wrap:wrap;">
                <button type="submit" name="send_broadcast" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i> Send Email + WhatsApp to All Customers
                </button>
            </div>
        </form>
    </div>

    <!-- ── Recent Bookings ────────────────────────────────────── -->
    <div class="card">
        <div class="card-header">
            <div class="card-header-left">
                <h2>Recent Appointments</h2>
                <p>Confirm, notify, edit or remove bookings</p>
            </div>
            <div class="card-header-actions">
                <div class="filter-bar">
                    <?php foreach (['All','Pending','Confirmed','Cancelled'] as $f): ?>
                    <a href="?status=<?php echo $f; ?>" class="filter-pill <?php echo $filter===$f?'active':''; ?>">
                        <?php echo $f; ?>
                    </a>
                    <?php endforeach; ?>
                </div>
                <a href="manage_bookings.php" class="btn btn-ghost btn-sm">View All</a>
            </div>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Date &amp; Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($recent && $recent->num_rows > 0):
                        while ($row = $recent->fetch_assoc()):
                            $st = strtolower($row['status'] ?? 'pending');
                            $bc = $st==='confirmed' ? 'badge-confirmed' : ($st==='cancelled' ? 'badge-cancelled' : 'badge-pending');
                            $wa = preg_replace('/[^0-9]/','', $row['phone']);
                            $wm = urlencode("Hello {$row['name']}! 🎉 Your *{$row['service']}* appointment on *{$row['booking_date']}* at *{$row['booking_time']}* is CONFIRMED by M Nas Solutions!");
                    ?>
                    <tr>
                        <td>
                            <div class="td-name"><?php echo htmlspecialchars($row['name']); ?></div>
                            <div class="td-sub"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($row['email']); ?></div>
                            <div class="td-sub"><i class="fas fa-phone"></i> <?php echo htmlspecialchars($row['phone']); ?></div>
                        </td>
                        <td style="font-weight:600;font-size:0.875rem;"><?php echo htmlspecialchars($row['service']); ?></td>
                        <td>
                            <div style="font-weight:600;font-size:0.875rem;"><?php echo date('M d, Y', strtotime($row['booking_date'])); ?></div>
                            <div class="td-sub"><i class="fas fa-clock"></i> <?php echo date('h:i A', strtotime($row['booking_time'])); ?></div>
                        </td>
                        <td><span class="badge <?php echo $bc; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                        <td>
                            <div style="display:flex;gap:0.3rem;flex-wrap:wrap;align-items:center;">
                                <?php if ($row['status'] !== 'Confirmed'): ?>
                                <a href="?approve=<?php echo $row['id']; ?>" class="btn btn-success btn-xs"
                                   title="Confirm &amp; auto-email customer">
                                    <i class="fas fa-check"></i> Accept
                                </a>
                                <?php endif; ?>
                                <a href="https://wa.me/<?php echo $wa; ?>?text=<?php echo $wm; ?>" target="_blank"
                                   class="btn-icon-sq wa" title="WhatsApp customer">
                                    <i class="fab fa-whatsapp"></i>
                                </a>
                                <a href="edit_booking.php?id=<?php echo $row['id']; ?>"
                                   class="btn-icon-sq" title="Edit booking">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?delete=<?php echo $row['id']; ?>"
                                   class="btn-icon-sq danger" title="Delete booking"
                                   onclick="return confirm('Delete booking for <?php echo addslashes($row['name']); ?>?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="5">
                        <div class="empty-state">
                            <i class="fas fa-calendar-xmark"></i>
                            <p>No appointments yet.</p>
                        </div>
                    </td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ── Recent Messages ────────────────────────────────────── -->
    <div class="card">
        <div class="card-header">
            <div class="card-header-left">
                <h2>Recent Inbox Messages</h2>
                <p>Latest customer inquiries from the contact form</p>
            </div>
            <div class="card-header-actions">
                <a href="contacts.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-inbox"></i> Open Inbox
                </a>
            </div>
        </div>
        <div class="card-body p0">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Sender</th><th>Subject</th><th>Message</th><th>Date</th><th>Reply</th></tr>
                    </thead>
                    <tbody>
                    <?php if ($msgs && $msgs->num_rows > 0):
                        while ($c = $msgs->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="td-name"><?php echo htmlspecialchars($c['name']); ?></div>
                            <div class="td-sub"><?php echo htmlspecialchars($c['email']); ?></div>
                        </td>
                        <td style="font-weight:600;font-size:0.875rem;">
                            <?php echo htmlspecialchars($c['subject'] ?: 'No Subject'); ?>
                        </td>
                        <td style="max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:0.82rem;color:var(--text-muted);">
                            <?php echo htmlspecialchars($c['message']); ?>
                        </td>
                        <td style="font-size:0.8rem;white-space:nowrap;">
                            <?php echo date('M d, Y', strtotime($c['created_at'])); ?>
                        </td>
                        <td>
                            <a href="mailto:<?php echo htmlspecialchars($c['email']); ?>?subject=Re:+<?php echo urlencode($c['subject']); ?>"
                               class="btn-icon-sq" title="Reply via email">
                                <i class="fas fa-reply"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="5">
                        <div class="empty-state">
                            <i class="fas fa-envelope-open"></i>
                            <p>No messages yet.</p>
                        </div>
                    </td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ── Quick Links ────────────────────────────────────────── -->
    <div class="card">
        <div class="card-header">
            <div class="card-header-left"><h2>Quick Links</h2></div>
        </div>
        <div class="card-body">
            <div style="display:flex;flex-wrap:wrap;gap:0.75rem;">
                <a href="manage_bookings.php" class="btn btn-primary btn-sm"><i class="fas fa-calendar-check"></i> Manage Bookings</a>
                <a href="contacts.php"        class="btn btn-ghost   btn-sm"><i class="fas fa-inbox"></i> View Inbox</a>
                <a href="edit_content.php"    class="btn btn-ghost   btn-sm"><i class="fas fa-paint-brush"></i> Edit Website</a>
                <a href="edit_content.php?tab=tab-contact" class="btn btn-ghost btn-sm"><i class="fas fa-address-card"></i> Contact Info</a>
                <a href="edit_content.php?tab=tab-services" class="btn btn-ghost btn-sm"><i class="fas fa-tools"></i> Services</a>
                <a href="account.php"         class="btn btn-ghost   btn-sm"><i class="fas fa-user-shield"></i> My Account</a>
                <a href="../index.php" target="_blank" class="btn btn-ghost btn-sm"><i class="fas fa-globe"></i> Public Site</a>
                <a href="logout.php" class="btn btn-sm" style="background:rgba(239,68,68,.1);color:var(--error);border:1px solid rgba(239,68,68,.2);">
                    <i class="fas fa-sign-out-alt"></i> Sign Out
                </a>
            </div>
        </div>
    </div>

</div><!-- /page-content -->
</div><!-- /main-area -->
</div><!-- /app-shell -->

<?php include '_mobile_nav.php'; ?>
<div class="toast-container" id="toastContainer"></div>
<?php include '_page_js.php'; ?>
</body>
</html>
