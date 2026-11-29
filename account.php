<?php
session_start();
include '../db.php';
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit; }
$active_page = 'account';
$page_title  = 'Account Settings — M Nas Admin';

$admin_username = $_SESSION['admin'];
$success = ""; $error = "";

/* ── Fetch current user ───────────────────────────────────── */
$current_email = "";
if ($conn && !$conn->connect_error) {
    $stmt = $conn->prepare("SELECT email FROM admin_users WHERE username=? OR email=? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("ss", $admin_username, $admin_username);
        $stmt->execute();
        $r = $stmt->get_result()->fetch_assoc();
        if ($r) $current_email = $r['email'] ?? '';
        $stmt->close();
    }
}

/* ── Counts for sidebar / mobile nav ─────────────────────── */
$pending_count  = 0; $messages_count = 0;
if ($conn && !$conn->connect_error) {
    $r = $conn->query("SELECT COUNT(*) c FROM bookings WHERE status='Pending'");
    if ($r) $pending_count = (int)$r->fetch_assoc()['c'];
    $r = $conn->query("SELECT COUNT(*) c FROM contact_messages");
    if ($r) $messages_count = (int)$r->fetch_assoc()['c'];
}

/* ── Handle form ──────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_user = trim($_POST['username']         ?? '');
    $new_mail = trim($_POST['email']            ?? '');
    $new_pw   = trim($_POST['password']         ?? '');
    $conf_pw  = trim($_POST['confirm_password'] ?? '');

    if (!empty($new_user) && $conn && !$conn->connect_error) {
        $upd = $conn->prepare("UPDATE admin_users SET username=?, email=? WHERE username=? OR email=?");
        if ($upd) {
            $upd->bind_param("ssss", $new_user, $new_mail, $admin_username, $admin_username);
            if ($upd->execute()) {
                $_SESSION['admin'] = $new_user;
                $admin_username    = $new_user;
                $current_email     = $new_mail;
                $success = "Profile updated successfully!";
            } else {
                $error = "Could not update username — it may already be taken.";
            }
            $upd->close();
        }
    }

    if (!$error && !empty($new_pw)) {
        if ($new_pw !== $conf_pw) {
            $error = "Passwords do not match. Please try again.";
        } elseif (strlen($new_pw) < 6) {
            $error = "Password must be at least 6 characters long.";
        } else {
            $hash = password_hash($new_pw, PASSWORD_DEFAULT);
            if ($conn && !$conn->connect_error) {
                $upd = $conn->prepare("UPDATE admin_users SET password=? WHERE username=? OR email=?");
                if ($upd) {
                    $upd->bind_param("sss", $hash, $admin_username, $admin_username);
                    if ($upd->execute()) $success = "Password changed successfully!";
                    else $error = "Failed to update password.";
                    $upd->close();
                }
            }
        }
    }
}

include '_head.php';
?>
<div class="app-shell">
<?php include '_sidebar.php'; ?>
<div class="main-area">

    <header class="topbar">
        <div class="topbar-left">
            <button class="btn-menu-toggle" id="menuToggleBtn"><i class="fas fa-bars"></i></button>
            <div>
                <div class="topbar-title">Account Settings</div>
                <div class="topbar-subtitle">Manage credentials &amp; notifications</div>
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
        <?php if ($success): ?>
        <div class="alert alert-success" data-auto-dismiss="5000">
            <div class="alert-left"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div>
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-error">
            <div class="alert-left"><i class="fas fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
        </div>
        <?php endif; ?>

        <div class="page-header">
            <div class="page-header-left">
                <h1>My Account</h1>
                <p>Update your login credentials and view notification settings</p>
            </div>
            <div class="page-header-actions">
                <a href="../index.php" target="_blank" class="back-to-site-btn"><i class="fas fa-globe"></i> Back to Site</a>
                <a href="logout.php" class="btn btn-ghost btn-sm" style="color:var(--error);border-color:rgba(239,68,68,.2);">
                    <i class="fas fa-sign-out-alt"></i> Sign Out
                </a>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;max-width:900px;">

            <!-- Profile & Password -->
            <div class="card" style="grid-column:1/-1;">
                <div class="card-header">
                    <div class="card-header-left">
                        <h2><i class="fas fa-user-shield" style="color:var(--primary);margin-right:6px;"></i> Login Credentials</h2>
                        <p>Change your username, email and password</p>
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Username <span>*</span></label>
                                <input type="text" name="username" class="form-control"
                                    value="<?php echo htmlspecialchars($admin_username); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control"
                                    value="<?php echo htmlspecialchars($current_email); ?>"
                                    placeholder="your@email.com">
                            </div>
                        </div>

                        <hr class="divider">
                        <h3 style="font-size:0.95rem;font-weight:700;margin-bottom:1rem;display:flex;align-items:center;gap:0.5rem;">
                            <i class="fas fa-lock" style="color:var(--primary);"></i> Change Password
                        </h3>
                        <p style="font-size:0.82rem;color:var(--text-muted);margin-bottom:1rem;">
                            Leave blank to keep your current password.
                        </p>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">New Password</label>
                                <input type="password" name="password" class="form-control"
                                    placeholder="Min. 6 characters" autocomplete="new-password">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control"
                                    placeholder="Repeat new password" autocomplete="new-password">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary" style="padding:0.85rem 2rem;margin-top:0.5rem;">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </form>
                </div>
            </div>

            <!-- Current Login Details (read-only reference) -->
            <div class="card">
                <div class="card-header">
                    <div class="card-header-left">
                        <h2><i class="fas fa-key" style="color:var(--accent);margin-right:6px;"></i> Login Reference</h2>
                        <p>Your current access credentials</p>
                    </div>
                </div>
                <div class="card-body">
                    <div style="display:flex;flex-direction:column;gap:0.75rem;">
                        <div style="display:flex;justify-content:space-between;align-items:center;padding:0.85rem 1rem;background:var(--bg-body);border:1px solid var(--border);border-radius:var(--radius-sm);">
                            <div>
                                <div style="font-size:0.72rem;text-transform:uppercase;letter-spacing:0.06em;color:var(--text-muted);font-weight:700;">Username</div>
                                <div style="font-weight:700;margin-top:2px;font-size:0.9rem;"><?php echo htmlspecialchars($admin_username); ?></div>
                            </div>
                            <button onclick="navigator.clipboard&&navigator.clipboard.writeText('<?php echo addslashes($admin_username); ?>')" class="btn btn-ghost btn-xs"><i class="fas fa-copy"></i></button>
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;padding:0.85rem 1rem;background:var(--bg-body);border:1px solid var(--border);border-radius:var(--radius-sm);">
                            <div>
                                <div style="font-size:0.72rem;text-transform:uppercase;letter-spacing:0.06em;color:var(--text-muted);font-weight:700;">Email</div>
                                <div style="font-weight:700;margin-top:2px;font-size:0.9rem;"><?php echo htmlspecialchars($current_email ?: 'Not set'); ?></div>
                            </div>
                            <button onclick="navigator.clipboard&&navigator.clipboard.writeText('<?php echo addslashes($current_email); ?>')" class="btn btn-ghost btn-xs"><i class="fas fa-copy"></i></button>
                        </div>
                        <div style="padding:0.85rem 1rem;background:rgba(79,70,229,0.08);border:1px solid rgba(79,70,229,0.2);border-radius:var(--radius-sm);">
                            <div style="font-size:0.72rem;text-transform:uppercase;letter-spacing:0.06em;color:var(--primary);font-weight:700;">Quick Login Details</div>
                            <div style="font-size:0.82rem;margin-top:4px;color:var(--text-main);">
                                <strong>Primary:</strong> mnassolutions007@gmail.com / mmm111sss222@<br>
                                <strong>Dev fallback:</strong> admin / admin123
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notification Targets -->
            <div class="card">
                <div class="card-header">
                    <div class="card-header-left">
                        <h2><i class="fab fa-whatsapp" style="color:#25D366;margin-right:6px;"></i> Notification Targets</h2>
                        <p>All alerts go to these automatically</p>
                    </div>
                </div>
                <div class="card-body">
                    <div style="display:flex;flex-direction:column;gap:0.65rem;">
                        <?php foreach ([
                            ['mnassolutions007@gmail.com',         'fas fa-envelope', 'var(--primary)'],
                            ['send2muhammadsaadahmad@gmail.com',   'fas fa-envelope', 'var(--primary)'],
                            ['mnassolutions@gmail.com',            'fas fa-envelope', 'var(--primary)'],
                        ] as $em): ?>
                        <div style="display:flex;align-items:center;gap:0.75rem;padding:0.75rem 1rem;background:var(--bg-body);border:1px solid var(--border);border-radius:var(--radius-sm);">
                            <i class="<?php echo $em[1]; ?>" style="color:<?php echo $em[2]; ?>;font-size:1.05rem;flex-shrink:0;"></i>
                            <span style="font-size:0.82rem;font-weight:600;flex:1;word-break:break-all;"><?php echo $em[0]; ?></span>
                            <span class="badge badge-confirmed" style="font-size:0.65rem;">Active</span>
                        </div>
                        <?php endforeach; ?>
                        <!-- WhatsApp -->
                        <div style="display:flex;align-items:center;gap:0.75rem;padding:0.75rem 1rem;background:rgba(37,211,102,0.07);border:1px solid rgba(37,211,102,0.25);border-radius:var(--radius-sm);">
                            <i class="fab fa-whatsapp" style="color:#25D366;font-size:1.2rem;flex-shrink:0;"></i>
                            <span style="font-size:0.82rem;font-weight:700;flex:1;">+234 706 903 6157</span>
                            <a href="https://wa.me/2347069036157" target="_blank" class="btn btn-wa btn-xs"><i class="fab fa-whatsapp"></i> Open</a>
                        </div>
                    </div>
                    <p style="font-size:0.75rem;color:var(--text-muted);margin-top:1rem;">
                        <i class="fas fa-info-circle"></i> To change notification emails, update <code>notify.php</code> → <code>ADMIN_EMAILS</code> constant.
                    </p>
                </div>
            </div>

        </div><!-- /grid -->

        <!-- Quick Actions Card -->
        <div class="card" style="max-width:900px;margin-top:0;">
            <div class="card-header">
                <div class="card-header-left"><h2><i class="fas fa-bolt" style="color:var(--accent);margin-right:6px;"></i> Quick Actions</h2></div>
            </div>
            <div class="card-body">
                <div style="display:flex;flex-wrap:wrap;gap:0.75rem;">
                    <a href="dashboard.php" class="btn btn-primary btn-sm"><i class="fas fa-chart-pie"></i> Dashboard</a>
                    <a href="manage_bookings.php" class="btn btn-ghost btn-sm"><i class="fas fa-calendar-check"></i> Manage Bookings</a>
                    <a href="contacts.php" class="btn btn-ghost btn-sm"><i class="fas fa-inbox"></i> Inbox</a>
                    <a href="edit_content.php" class="btn btn-ghost btn-sm"><i class="fas fa-paint-brush"></i> Edit Website</a>
                    <a href="../index.php" target="_blank" class="btn btn-ghost btn-sm"><i class="fas fa-globe"></i> View Public Site</a>
                    <a href="logout.php" class="btn btn-sm" style="background:rgba(239,68,68,.1);color:var(--error);border:1px solid rgba(239,68,68,.2);">
                        <i class="fas fa-sign-out-alt"></i> Sign Out
                    </a>
                </div>
            </div>
        </div>

    </div><!-- /page-content -->
</div>
</div>

<?php include '_mobile_nav.php'; ?>
<div class="toast-container"></div>
<?php include '_page_js.php'; ?>
</body>
</html>
