<?php
session_start();
include '../db.php';
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit; }
$active_page = 'contacts';
$page_title  = 'Inbox — M Nas Admin';

/* ── CSV Export ───────────────────────────────────────────── */
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=messages_' . date('Y-m-d') . '.csv');
    $out = fopen('php://output','w');
    fputcsv($out, ['ID','Name','Email','Subject','Message','Date']);
    if ($conn && !$conn->connect_error) {
        $res = $conn->query("SELECT id,name,email,subject,message,created_at FROM contact_messages ORDER BY created_at DESC");
        while ($r = $res->fetch_assoc()) fputcsv($out,$r);
    }
    fclose($out); exit;
}

/* ── Delete ───────────────────────────────────────────────── */
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $s  = $conn->prepare("DELETE FROM contact_messages WHERE id=?");
    if ($s) { $s->bind_param("i",$id); $s->execute(); $s->close(); }
    header("Location: contacts.php?msg=deleted"); exit;
}

/* ── Send Reply ───────────────────────────────────────────── */
if (isset($_POST['send_reply'])) {
    $cid  = intval($_POST['reply_cid']     ?? 0);
    $subj = trim($_POST['reply_subject']   ?? '');
    $body = trim($_POST['reply_body']      ?? '');
    if ($cid && $subj && $body) {
        $nr = $conn->query("SELECT * FROM contact_messages WHERE id=$cid LIMIT 1");
        if ($nr && $row = $nr->fetch_assoc()) {
            // Use the full SMTP mailer
            require_once '../mailer.php';
            $n   = htmlspecialchars($row['name']);
            $msg = nl2br(htmlspecialchars($body));
            $html = build_email($subj, "
                <h2 style='color:#F8FAFC;font-size:19px;margin-bottom:8px;'>" . htmlspecialchars($subj) . "</h2>
                <p style='color:#94A3B8;margin-bottom:16px;'>Hello <strong style='color:#F8FAFC'>$n</strong>,</p>
                <div style='background:#0F172A;border:1px solid #334155;border-radius:10px;padding:20px;color:#CBD5E1;font-size:15px;line-height:1.7;margin-bottom:20px;'>$msg</div>
                <p style='color:#64748B;font-size:13px;'>Thank you for contacting M Nas Solutions.<br>— The M Nas Solutions Team</p>
                <a href='https://wa.me/2347069036157' style='display:block;margin-top:20px;padding:14px;background:#25D366;color:#fff;border-radius:10px;text-align:center;font-weight:700;text-decoration:none;'>💬 Chat with Us on WhatsApp</a>
            ");
            smtp_send($row['email'], $subj, $html, 'mnassolutions007@gmail.com');
            header("Location: contacts.php?msg=replied"); exit;
        }
    }
    header("Location: contacts.php"); exit;
}

/* ── Counts ───────────────────────────────────────────────── */
$pending_count  = 0; $messages_count = 0;
if ($conn && !$conn->connect_error) {
    $r = $conn->query("SELECT COUNT(*) c FROM bookings WHERE status='Pending'");
    if ($r) $pending_count = (int)$r->fetch_assoc()['c'];
    $r = $conn->query("SELECT COUNT(*) c FROM contact_messages");
    if ($r) $messages_count = (int)$r->fetch_assoc()['c'];
}

/* ── Search ───────────────────────────────────────────────── */
$search = trim($_GET['search'] ?? '');
$where  = "1=1";
if ($search) {
    $esc   = $conn->real_escape_string($search);
    $where = "(name LIKE '%$esc%' OR email LIKE '%$esc%' OR subject LIKE '%$esc%' OR message LIKE '%$esc%')";
}
$result = $conn ? $conn->query("SELECT * FROM contact_messages WHERE $where ORDER BY created_at DESC") : null;
$total  = $result ? $result->num_rows : 0;

include '_head.php';
?>
<div class="app-shell">
<?php include '_sidebar.php'; ?>
<div class="main-area">

    <header class="topbar">
        <div class="topbar-left">
            <button class="btn-menu-toggle" id="menuToggleBtn"><i class="fas fa-bars"></i></button>
            <div>
                <div class="topbar-title">Inbox</div>
                <div class="topbar-subtitle"><?php echo $total; ?> message<?php echo $total !== 1 ? 's' : ''; ?></div>
            </div>
        </div>
        <div class="topbar-right">
            <a href="../index.php" target="_blank" class="topbar-site-btn"><i class="fas fa-globe"></i><span class="hide-xs"> View Site</span></a>
            <button class="topbar-action-btn btn-theme-toggle"><i class="fas fa-moon theme-icon"></i></button>
            <div class="topbar-avatar"><?php echo strtoupper(substr($_SESSION['admin'],0,2)); ?></div>
        </div>
    </header>

    <div class="page-content">

        <!-- Alerts -->
        <?php if (isset($_GET['msg'])): $m = $_GET['msg']; ?>
        <?php if ($m === 'deleted'): ?>
        <div class="alert alert-error" data-auto-dismiss="4000"><div class="alert-left"><i class="fas fa-trash"></i> Message deleted.</div></div>
        <?php elseif ($m === 'replied'): ?>
        <div class="alert alert-success" data-auto-dismiss="5000"><div class="alert-left"><i class="fas fa-check-circle"></i> Reply sent to customer by email!</div></div>
        <?php endif; endif; ?>

        <div class="page-header">
            <div class="page-header-left">
                <h1>Customer Inbox</h1>
                <p>All contact form submissions from the website</p>
            </div>
            <div class="page-header-actions">
                <a href="../index.php" target="_blank" class="back-to-site-btn"><i class="fas fa-globe"></i> Back to Site</a>
                <a href="?export=1" class="btn btn-ghost btn-sm"><i class="fas fa-download"></i> Export CSV</a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <form method="GET" style="display:flex;gap:0.5rem;flex:1;min-width:200px;max-width:420px;">
                    <div class="search-wrap" style="flex:1;">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" class="search-input" placeholder="Search messages…" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i></button>
                    <?php if ($search): ?>
                    <a href="contacts.php" class="btn btn-ghost btn-sm"><i class="fas fa-times"></i></a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Sender</th><th>Subject</th><th>Message</th><th>Date</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                        <?php if ($result && $result->num_rows > 0):
                            while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td style="white-space:nowrap;">
                                <div class="td-name"><?php echo htmlspecialchars($row['name']); ?></div>
                                <div class="td-sub">
                                    <a href="mailto:<?php echo htmlspecialchars($row['email']); ?>" style="color:inherit;"><?php echo htmlspecialchars($row['email']); ?></a>
                                </div>
                            </td>
                            <td style="font-weight:600;font-size:0.875rem;"><?php echo htmlspecialchars($row['subject'] ?: 'No Subject'); ?></td>
                            <td style="max-width:300px;">
                                <div style="font-size:0.82rem;color:var(--text-muted);line-height:1.5;word-break:break-word;max-height:60px;overflow:hidden;">
                                    <?php echo nl2br(htmlspecialchars($row['message'])); ?>
                                </div>
                            </td>
                            <td style="white-space:nowrap;font-size:0.82rem;">
                                <?php echo date('M d, Y', strtotime($row['created_at'])); ?><br>
                                <span style="color:var(--text-muted);"><?php echo date('h:i A', strtotime($row['created_at'])); ?></span>
                            </td>
                            <td>
                                <div style="display:flex;gap:0.3rem;">
                                    <button type="button" class="btn-icon-sq" title="Reply via email"
                                        onclick="openReplyModal(<?php echo $row['id']; ?>,'<?php echo addslashes($row['name']); ?>','<?php echo addslashes($row['subject'] ?: 'General Inquiry'); ?>')">
                                        <i class="fas fa-reply"></i>
                                    </button>
                                    <a href="mailto:<?php echo htmlspecialchars($row['email']); ?>?subject=Re:+<?php echo urlencode($row['subject']); ?>"
                                       class="btn-icon-sq" title="Open in email client"><i class="fas fa-envelope"></i></a>
                                    <a href="?delete=<?php echo $row['id']; ?>" class="btn-icon-sq danger" title="Delete"
                                       onclick="return confirm('Delete this message from <?php echo addslashes($row['name']); ?>?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="5">
                            <div class="empty-state">
                                <i class="fas fa-envelope-open"></i>
                                <p>No messages<?php echo $search ? " matching \"".htmlspecialchars($search)."\"" : ""; ?>.</p>
                            </div>
                        </td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>
</div>

<!-- Reply Modal -->
<div class="modal-overlay" id="replyModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-reply" style="color:var(--primary);margin-right:6px;"></i> Reply to Customer</h3>
            <button class="modal-close" onclick="document.getElementById('replyModal').classList.remove('open')">&times;</button>
        </div>
        <div class="modal-body">
            <p id="replyInfo" style="font-size:0.85rem;color:var(--text-muted);margin-bottom:1.25rem;padding:0.75rem;background:var(--bg-body);border-radius:8px;"></p>
            <form method="POST">
                <input type="hidden" name="reply_cid" id="replyCid">
                <div class="form-group">
                    <label class="form-label">Subject <span>*</span></label>
                    <input type="text" name="reply_subject" id="replySubject" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Your Reply <span>*</span></label>
                    <textarea name="reply_body" rows="6" class="form-control" placeholder="Type your reply to the customer…" required style="resize:vertical;"></textarea>
                </div>
                <div style="display:flex;gap:0.65rem;margin-top:1.25rem;flex-wrap:wrap;">
                    <button type="submit" name="send_reply" class="btn btn-primary" style="flex:1;">
                        <i class="fas fa-paper-plane"></i> Send Reply by Email
                    </button>
                    <button type="button" onclick="document.getElementById('replyModal').classList.remove('open')" class="btn btn-ghost">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '_mobile_nav.php'; ?>
<div class="toast-container"></div>
<?php include '_page_js.php'; ?>
<script>
function openReplyModal(id, name, subject) {
    document.getElementById('replyModal').classList.add('open');
    document.getElementById('replyCid').value = id;
    document.getElementById('replySubject').value = 'Re: ' + subject;
    document.getElementById('replyInfo').innerHTML =
        '<i class="fas fa-user" style="color:var(--primary);margin-right:6px;"></i>' +
        'Replying to: <strong>' + name + '</strong> &nbsp;•&nbsp; Message #' + id;
}
</script>
</body>
</html>
