<?php
/**
 * M Nas Solutions — Shared Admin Sidebar
 * Include after session_start() and db.php on every admin page.
 * Set $active_page before including.
 */
$active_page = $active_page ?? '';

$pending_count  = 0;
$messages_count = 0;
if ($conn && !$conn->connect_error) {
    $r = $conn->query("SELECT COUNT(*) c FROM bookings WHERE status='Pending'");
    if ($r) $pending_count = (int)$r->fetch_assoc()['c'];
    $r = $conn->query("SELECT COUNT(*) c FROM contact_messages");
    if ($r) $messages_count = (int)$r->fetch_assoc()['c'];
}

$admin_name = htmlspecialchars($_SESSION['admin'] ?? 'Admin');
$admin_role = htmlspecialchars($_SESSION['role']  ?? 'Super Admin');
$admin_init = strtoupper(substr($_SESSION['admin'] ?? 'A', 0, 2));
?>

<!-- Backdrop -->
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<aside class="sidebar" id="appSidebar">

    <!-- Brand -->
    <div class="sidebar-brand">
        <img src="../logo.png" alt="M Nas Logo">
        <div class="sidebar-brand-text">
            <div class="sidebar-brand-name">M Nas Solutions</div>
            <div class="sidebar-brand-role"><?php echo $admin_role; ?></div>
        </div>
    </div>

    <!-- Main Navigation -->
    <nav class="sidebar-nav">

        <span class="nav-section-label">Main</span>

        <a href="dashboard.php" class="nav-link <?php echo $active_page === 'dashboard' ? 'active' : ''; ?>">
            <i class="fas fa-chart-pie"></i>
            <span>Dashboard</span>
        </a>

        <a href="manage_bookings.php" class="nav-link <?php echo $active_page === 'bookings' ? 'active' : ''; ?>">
            <i class="fas fa-calendar-check"></i>
            <span>Bookings</span>
            <?php if ($pending_count > 0): ?>
            <span class="badge-nav"><?php echo $pending_count; ?></span>
            <?php endif; ?>
        </a>

        <a href="contacts.php" class="nav-link <?php echo $active_page === 'contacts' ? 'active' : ''; ?>">
            <i class="fas fa-inbox"></i>
            <span>Inbox</span>
            <?php if ($messages_count > 0): ?>
            <span class="badge-nav"><?php echo $messages_count; ?></span>
            <?php endif; ?>
        </a>

        <span class="nav-section-label">Website</span>

        <a href="edit_content.php" class="nav-link <?php echo $active_page === 'content' ? 'active' : ''; ?>">
            <i class="fas fa-paint-brush"></i>
            <span>Edit Website</span>
        </a>

        <a href="edit_content.php?tab=tab-services" class="nav-link">
            <i class="fas fa-tools"></i>
            <span>Services Manager</span>
        </a>

        <a href="edit_content.php?tab=tab-contact" class="nav-link">
            <i class="fas fa-address-card"></i>
            <span>Contact Info</span>
        </a>

        <span class="nav-section-label">Settings</span>

        <a href="account.php" class="nav-link <?php echo $active_page === 'account' ? 'active' : ''; ?>">
            <i class="fas fa-user-shield"></i>
            <span>My Account</span>
        </a>

        <!-- Back to website (prominent) -->
        <a href="../index.php" target="_blank" class="nav-link" style="margin-top:0.5rem;background:rgba(79,70,229,0.08);border:1px solid rgba(79,70,229,0.2);">
            <i class="fas fa-globe" style="color:var(--primary-light);"></i>
            <span style="color:var(--primary-light);font-weight:600;">View Public Site</span>
            <i class="fas fa-external-link-alt" style="font-size:0.65rem;margin-left:auto;color:var(--primary-light);opacity:0.7;"></i>
        </a>

    </nav>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <!-- Admin info -->
        <div style="display:flex;align-items:center;gap:0.75rem;padding:0.75rem;background:rgba(255,255,255,0.04);border-radius:10px;margin-bottom:0.5rem;">
            <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#4F46E5,#06B6D4);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:0.85rem;flex-shrink:0;">
                <?php echo $admin_init; ?>
            </div>
            <div style="overflow:hidden;">
                <div style="color:#F1F5F9;font-size:0.82rem;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?php echo $admin_name; ?></div>
                <div style="color:#64748B;font-size:0.7rem;"><?php echo $admin_role; ?></div>
            </div>
        </div>

        <a href="logout.php" class="nav-link danger">
            <i class="fas fa-sign-out-alt"></i>
            <span>Sign Out</span>
        </a>
    </div>

</aside>
