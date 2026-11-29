<?php
/**
 * Mobile bottom navigation bar — include before </body> on every admin page.
 * Requires $active_page, $pending_count, $messages_count to be set.
 */
$active_page    = $active_page    ?? '';
$pending_count  = $pending_count  ?? 0;
$messages_count = $messages_count ?? 0;
?>
<nav class="mobile-bottom-nav" aria-label="Mobile Navigation">
    <div class="mbn-inner">
        <a href="dashboard.php" class="mbn-link <?php echo $active_page==='dashboard' ? 'active' : ''; ?>">
            <i class="fas fa-chart-pie"></i>
            <span>Dashboard</span>
        </a>
        <a href="manage_bookings.php" class="mbn-link <?php echo $active_page==='bookings' ? 'active' : ''; ?>">
            <i class="fas fa-calendar-check"></i>
            <span>Bookings</span>
            <?php if ($pending_count > 0): ?>
            <span class="mbn-badge"><?php echo $pending_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="contacts.php" class="mbn-link <?php echo $active_page==='contacts' ? 'active' : ''; ?>">
            <i class="fas fa-inbox"></i>
            <span>Inbox</span>
            <?php if ($messages_count > 0): ?>
            <span class="mbn-badge"><?php echo $messages_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="edit_content.php" class="mbn-link <?php echo $active_page==='content' ? 'active' : ''; ?>">
            <i class="fas fa-paint-brush"></i>
            <span>Website</span>
        </a>
        <a href="account.php" class="mbn-link <?php echo $active_page==='account' ? 'active' : ''; ?>">
            <i class="fas fa-user-shield"></i>
            <span>Account</span>
        </a>
    </div>
</nav>
