<?php
session_start();
include '../db.php';
include '../notify.php';
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit; }
$active_page = 'bookings';
$page_title  = 'Manage Bookings — M Nas Admin';

/* ── CSV Export ───────────────────────────────────────────── */
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=bookings_' . date('Y-m-d') . '.csv');
    $out = fopen('php://output','w');
    fputcsv($out, ['ID','Name','Email','Phone','Service','Date','Time','Status','Booked At']);
    if ($conn && !$conn->connect_error) {
        $res = $conn->query("SELECT id,name,email,phone,service,booking_date,booking_time,status,created_at FROM bookings ORDER BY created_at DESC");
        while ($r = $res->fetch_assoc()) fputcsv($out,$r);
    }
    fclose($out); exit;
}

/* ── Delete ───────────────────────────────────────────────── */
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $s  = $conn->prepare("DELETE FROM bookings WHERE id=?");
    if ($s) { $s->bind_param("i",$id); $s->execute(); $s->close(); }
    header("Location: manage_bookings.php?msg=deleted"); exit;
}

/* ── Approve ──────────────────────────────────────────────── */
if (isset($_GET['approve'])) {
    $id = intval($_GET['approve']);
    $s  = $conn->prepare("UPDATE bookings SET status='Confirmed' WHERE id=?");
    if ($s) { $s->bind_param("i",$id); $s->execute(); $s->close(); }
    $nr = $conn->query("SELECT * FROM bookings WHERE id=$id LIMIT 1");
    if ($nr && $row = $nr->fetch_assoc()) notify_booking_confirmed($row);
    header("Location: manage_bookings.php?msg=approved&nid=$id"); exit;
}

/* ── Cancel ───────────────────────────────────────────────── */
if (isset($_GET['cancel'])) {
    $id = intval($_GET['cancel']);
    $s  = $conn->prepare("UPDATE bookings SET status='Cancelled' WHERE id=?");
    if ($s) { $s->bind_param("i",$id); $s->execute(); $s->close(); }
    header("Location: manage_bookings.php?msg=cancelled"); exit;
}

/* ── Send custom message to customer ─────────────────────── */
if (isset($_POST['send_msg'])) {
    $bid  = intval($_POST['msg_booking_id'] ?? 0);
    $subj = trim($_POST['msg_subject'] ?? '');
    $body = trim($_POST['msg_body']    ?? '');
    if ($bid && $subj && $body) {
        $nr = $conn->query("SELECT * FROM bookings WHERE id=$bid LIMIT 1");
        if ($nr && $row = $nr->fetch_assoc()) {
            $wa_link = notify_single_customer(
                ['name'=>$row['name'],'email'=>$row['email'],'phone'=>$row['phone']],
                $subj, $body
            );
            $_SESSION['cust_wa'] = $wa_link;
            header("Location: manage_bookings.php?msg=sent"); exit;
        }
    }
    header("Location: manage_bookings.php"); exit;
}

/* ── Counts for sidebar badges & mobile nav ───────────────── */
$pending_count  = 0;
$messages_count = 0;
if ($conn && !$conn->connect_error) {
    $r = $conn->query("SELECT COUNT(*) c FROM bookings WHERE status='Pending'");
    if ($r) $pending_count = (int)$r->fetch_assoc()['c'];
    $r = $conn->query("SELECT COUNT(*) c FROM contact_messages");
    if ($r) $messages_count = (int)$r->fetch_assoc()['c'];
}

/* ── Filter + Search ──────────────────────────────────────── */
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? 'All');
$conds  = ["1=1"];
if ($search) {
    $esc     = $conn->real_escape_string($search);
    $conds[] = "(name LIKE '%$esc%' OR email LIKE '%$esc%' OR phone LIKE '%$esc%' OR service LIKE '%$esc%')";
}
if ($status !== 'All') $conds[] = "status='" . $conn->real_escape_string($status) . "'";
$where  = implode(' AND ', $conds);
$result = $conn ? $conn->query("SELECT * FROM bookings WHERE $where ORDER BY created_at DESC") : null;
$total  = $result ? $result->num_rows : 0;
include '_head.php';
?>
<div class="app-shell">
<?php include '_sidebar.php'; ?>
<div class="main-area">

    <!-- Top Bar -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="btn-menu-toggle" id="menuToggleBtn"><i class="fas fa-bars"></i></button>
            <div>
                <div class="topbar-title">Manage Bookings</div>
                <div class="topbar-subtitle"><?php echo $total; ?> appointments found</div>
            </div>
        </div>
        <div class="topbar-right">
            <a href="../index.php" target="_blank" class="topbar-site-btn" title="View Public Website">
                <i class="fas fa-globe"></i><span class="hide-xs"> View Site</span>
            </a>
            <button class="topbar-action-btn btn-theme-toggle" title="Toggle theme"><i class="fas fa-moon theme-icon"></i></button>
            <div class="topbar-avatar"><?php echo strtoupper(substr($_SESSION['admin'],0,2)); ?></div>
        </div>
    </header>

    <div class="page-content">

        <!-- Alerts -->
        <?php if (isset($_GET['msg'])): $m = $_GET['msg']; ?>
        <?php if ($m === 'approved'): ?>
        <div class="alert alert-success" data-auto-dismiss="6000">
            <div class="alert-left"><i class="fas fa-check-circle"></i> Appointment confirmed &amp; customer emailed automatically!</div>
            <?php if (isset($_GET['nid'])):
                $n = $conn->query("SELECT * FROM bookings WHERE id=" . intval($_GET['nid']) . " LIMIT 1");
                if ($n && $r = $n->fetch_assoc()):
                    $wa = preg_replace('/[^0-9]/','', $r['phone']);
                    $wm = urlencode("Hello {$r['name']}! 🎉 Your *{$r['service']}* appointment on *{$r['booking_date']}* at *{$r['booking_time']}* is CONFIRMED by M Nas Solutions! See you soon.");
            ?>
            <a href="https://wa.me/<?php echo $wa; ?>?text=<?php echo $wm; ?>" target="_blank" class="btn btn-wa btn-sm">
                <i class="fab fa-whatsapp"></i> WhatsApp Customer
            </a>
            <?php endif; endif; ?>
        </div>
        <?php elseif ($m === 'sent'): ?>
        <div class="alert alert-success" data-auto-dismiss="6000">
            <div class="alert-left"><i class="fas fa-paper-plane"></i> Message sent via email! Now send via WhatsApp too:</div>
            <?php if (!empty($_SESSION['cust_wa'])): ?>
            <a href="<?php echo htmlspecialchars($_SESSION['cust_wa']); unset($_SESSION['cust_wa']); ?>" target="_blank" class="btn btn-wa btn-sm">
                <i class="fab fa-whatsapp"></i> Send WhatsApp Now
            </a>
            <?php endif; ?>
        </div>
        <?php elseif ($m === 'deleted'): ?>
        <div class="alert alert-error" data-auto-dismiss="4000"><div class="alert-left"><i class="fas fa-trash"></i> Booking deleted.</div></div>
        <?php elseif ($m === 'cancelled'): ?>
        <div class="alert alert-warning" data-auto-dismiss="4000"><div class="alert-left"><i class="fas fa-ban"></i> Booking cancelled.</div></div>
        <?php endif; endif; ?>

        <!-- Page Header -->
        <div class="page-header">
            <div class="page-header-left">
                <h1>All Bookings</h1>
                <p><?php echo $total; ?> total records<?php echo $search ? " matching <em>\"".htmlspecialchars($search)."\"</em>" : ""; ?></p>
            </div>
            <div class="page-header-actions">
                <a href="../index.php" target="_blank" class="back-to-site-btn"><i class="fas fa-globe"></i> Back to Site</a>
                <a href="?export=1" class="btn btn-ghost btn-sm"><i class="fas fa-download"></i> Export CSV</a>
            </div>
        </div>

        <!-- Table Card -->
        <div class="card">
            <div class="card-header">
                <div style="display:flex;gap:0.5rem;align-items:center;flex:1;min-width:0;flex-wrap:wrap;">
                    <form method="GET" style="display:flex;gap:0.5rem;flex:1;min-width:200px;max-width:420px;">
                        <input type="hidden" name="status" value="<?php echo htmlspecialchars($status); ?>">
                        <div class="search-wrap" style="flex:1;">
                            <i class="fas fa-search"></i>
                            <input type="text" name="search" class="search-input" placeholder="Name, email, phone, service…" value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i></button>
                        <?php if ($search): ?>
                        <a href="?status=<?php echo urlencode($status); ?>" class="btn btn-ghost btn-sm" title="Clear"><i class="fas fa-times"></i></a>
                        <?php endif; ?>
                    </form>
                </div>
                <div class="card-header-actions">
                    <div class="filter-bar">
                        <?php foreach (['All','Pending','Confirmed','Cancelled'] as $f): ?>
                        <a href="?status=<?php echo $f; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>"
                           class="filter-pill <?php echo $status === $f ? 'active' : ''; ?>"><?php echo $f; ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Customer</th><th>Service</th><th>Date &amp; Time</th><th>Status</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($result && $result->num_rows > 0):
                            while ($row = $result->fetch_assoc()):
                                $st = strtolower($row['status'] ?? 'pending');
                                $bc = $st === 'confirmed' ? 'badge-confirmed' : ($st === 'cancelled' ? 'badge-cancelled' : 'badge-pending');
                                $wa = preg_replace('/[^0-9]/','', $row['phone']);
                                $wm = urlencode("Hello {$row['name']}! 🎉 Your *{$row['service']}* appointment on *{$row['booking_date']}* at *{$row['booking_time']}* is CONFIRMED by M Nas Solutions!");
                        ?>
                        <tr>
                            <td>
                                <div class="td-name"><?php echo htmlspecialchars($row['name']); ?></div>
                                <div class="td-sub"><i class="fas fa-envelope"></i>
                                    <a href="mailto:<?php echo htmlspecialchars($row['email']); ?>" style="color:inherit;"><?php echo htmlspecialchars($row['email']); ?></a>
                                </div>
                                <div class="td-sub"><i class="fas fa-phone"></i>
                                    <a href="tel:<?php echo htmlspecialchars($row['phone']); ?>" style="color:inherit;"><?php echo htmlspecialchars($row['phone']); ?></a>
                                </div>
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
                                       title="Confirm appointment &amp; auto-email customer"><i class="fas fa-check"></i> Accept</a>
                                    <?php endif; ?>
                                    <a href="https://wa.me/<?php echo $wa; ?>?text=<?php echo $wm; ?>" target="_blank"
                                       class="btn-icon-sq wa" title="WhatsApp customer"><i class="fab fa-whatsapp"></i></a>
                                    <button type="button" class="btn-icon-sq" title="Send custom message"
                                        onclick="openMsgModal(<?php echo $row['id']; ?>,'<?php echo addslashes($row['name']); ?>','<?php echo addslashes($row['service']); ?>')">
                                        <i class="fas fa-comment-dots"></i>
                                    </button>
                                    <a href="edit_booking.php?id=<?php echo $row['id']; ?>" class="btn-icon-sq" title="Edit booking"><i class="fas fa-edit"></i></a>
                                    <?php if ($row['status'] !== 'Cancelled'): ?>
                                    <a href="?cancel=<?php echo $row['id']; ?>" class="btn-icon-sq" title="Cancel booking"
                                       onclick="return confirm('Cancel this booking?')"><i class="fas fa-ban"></i></a>
                                    <?php endif; ?>
                                    <a href="?delete=<?php echo $row['id']; ?>" class="btn-icon-sq danger" title="Delete booking"
                                       onclick="return confirm('Delete booking for <?php echo addslashes($row['name']); ?>? This cannot be undone.')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="5">
                            <div class="empty-state">
                                <i class="fas fa-calendar-xmark"></i>
                                <p>No bookings found<?php echo $search ? " for \"".htmlspecialchars($search)."\"" : ""; ?>.</p>
                            </div>
                        </td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div><!-- /page-content -->
</div><!-- /main-area -->
</div><!-- /app-shell -->

<!-- Send Message Modal -->
<div class="modal-overlay" id="msgModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-comment-dots" style="color:var(--primary);margin-right:6px;"></i> Send Message to Customer</h3>
            <button class="modal-close" onclick="document.getElementById('msgModal').classList.remove('open')">&times;</button>
        </div>
        <div class="modal-body">
            <p id="msgInfo" style="font-size:0.85rem;color:var(--text-muted);margin-bottom:1.25rem;padding:0.75rem;background:var(--bg-body);border-radius:8px;"></p>
            <form method="POST">
                <input type="hidden" name="msg_booking_id" id="msgBookingId">
                <div class="form-group">
                    <label class="form-label">Subject <span>*</span></label>
                    <input type="text" name="msg_subject" id="msgSubject" class="form-control" required placeholder="e.g. Update about your appointment">
                </div>
                <div class="form-group">
                    <label class="form-label">Message <span>*</span></label>
                    <textarea name="msg_body" rows="5" class="form-control" placeholder="Type your message to the customer…" required style="resize:vertical;"></textarea>
                </div>
                <div style="display:flex;gap:0.65rem;flex-wrap:wrap;margin-top:1.25rem;">
                    <button type="submit" name="send_msg" class="btn btn-primary" style="flex:1;">
                        <i class="fas fa-paper-plane"></i> Send Email + Open WhatsApp
                    </button>
                    <button type="button" onclick="document.getElementById('msgModal').classList.remove('open')" class="btn btn-ghost">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '_mobile_nav.php'; ?>
<div class="toast-container"></div>
<?php include '_page_js.php'; ?>
<script>
function openMsgModal(id, name, service) {
    document.getElementById('msgModal').classList.add('open');
    document.getElementById('msgBookingId').value = id;
    document.getElementById('msgSubject').value = 'Your ' + service + ' Appointment Update';
    document.getElementById('msgInfo').innerHTML =
        '<i class="fas fa-user" style="color:var(--primary);margin-right:6px;"></i>' +
        'Sending to: <strong>' + name + '</strong> &nbsp;•&nbsp; Booking #' + id;
}
</script>
</body>
</html>
