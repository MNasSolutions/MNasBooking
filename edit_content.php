<?php
session_start();
include '../db.php';
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit; }
$active_page = 'content';
$page_title  = 'Edit Website — M Nas Admin';

$success = ""; $error = "";

/* ── Counts ───────────────────────────────────────────────── */
$pending_count  = 0; $messages_count = 0;
if ($conn && !$conn->connect_error) {
    $r = $conn->query("SELECT COUNT(*) c FROM bookings WHERE status='Pending'");
    if ($r) $pending_count = (int)$r->fetch_assoc()['c'];
    $r = $conn->query("SELECT COUNT(*) c FROM contact_messages");
    if ($r) $messages_count = (int)$r->fetch_assoc()['c'];
}

/* ── POST Handlers ────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['add_service'])) {
        $n  = trim($_POST['srv_name']     ?? '');
        $ic = trim($_POST['srv_icon']     ?? 'fas fa-microchip');
        $d  = trim($_POST['srv_desc']     ?? '');
        $f  = trim($_POST['srv_features'] ?? '');
        $bk = isset($_POST['in_booking']) ? 1 : 0;
        if ($n && $d && $conn) {
            $s = $conn->prepare("INSERT INTO site_services (name,icon,description,features,in_booking) VALUES (?,?,?,?,?)");
            if ($s) { $s->bind_param("ssssi",$n,$ic,$d,$f,$bk); $s->execute(); $s->close(); $success = "Service '$n' added!"; }
        } else $error = "Name and description are required.";
    }

    if (isset($_POST['edit_service'])) {
        $sid = intval($_POST['service_id'] ?? 0);
        $n   = trim($_POST['srv_name']     ?? '');
        $ic  = trim($_POST['srv_icon']     ?? 'fas fa-microchip');
        $d   = trim($_POST['srv_desc']     ?? '');
        $f   = trim($_POST['srv_features'] ?? '');
        $bk  = isset($_POST['in_booking']) ? 1 : 0;
        if ($sid && $n && $conn) {
            $s = $conn->prepare("UPDATE site_services SET name=?,icon=?,description=?,features=?,in_booking=? WHERE id=?");
            if ($s) { $s->bind_param("ssssii",$n,$ic,$d,$f,$bk,$sid); $s->execute(); $s->close(); $success = "Service '$n' updated!"; }
        }
    }

    if (isset($_POST['delete_service'])) {
        $did = intval($_POST['del_service_id'] ?? 0);
        if ($did && $conn) {
            $s = $conn->prepare("DELETE FROM site_services WHERE id=?");
            if ($s) { $s->bind_param("i",$did); $s->execute(); $s->close(); $success = "Service deleted!"; }
        }
    }

    if (isset($_POST['update_content']) && is_array($_POST['content'] ?? null)) {
        if ($conn) {
            foreach ($_POST['content'] as $k => $v) {
                $s = $conn->prepare("INSERT INTO site_content (content_key,content_value) VALUES (?,?) ON DUPLICATE KEY UPDATE content_value=?");
                if ($s) { $s->bind_param("sss",$k,$v,$v); $s->execute(); $s->close(); }
            }
        }
        $success = "Website content updated and saved!";
    }

    // Sync to site_data.json
    if ($conn && !$conn->connect_error) {
        $json = ['content'=>[],'services'=>[]];
        $cr = $conn->query("SELECT content_key,content_value FROM site_content");
        if ($cr) while ($r=$cr->fetch_assoc()) $json['content'][$r['content_key']] = $r['content_value'];
        $sr = $conn->query("SELECT * FROM site_services ORDER BY id ASC");
        if ($sr) while ($r=$sr->fetch_assoc()) {
            $r['features']   = explode('|', $r['features'] ?? '');
            $r['in_booking'] = intval($r['in_booking']);
            $json['services'][] = $r;
        }
        @file_put_contents('../site_data.json', json_encode($json, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
    }
}

/* ── Fetch data ───────────────────────────────────────────── */
$site_data = [];
if ($conn && !$conn->connect_error) {
    $cr = $conn->query("SELECT content_key,content_value FROM site_content");
    if ($cr) while ($r=$cr->fetch_assoc()) $site_data[$r['content_key']] = $r['content_value'];
}
if (empty($site_data) && file_exists('../site_data.json')) {
    $j = json_decode(file_get_contents('../site_data.json'),true);
    if ($j && isset($j['content'])) $site_data = $j['content'];
}

$services_list = [];
if ($conn && !$conn->connect_error) {
    $sr = $conn->query("SELECT * FROM site_services ORDER BY id ASC");
    if ($sr) while ($r=$sr->fetch_assoc()) $services_list[] = $r;
}
if (empty($services_list) && file_exists('../site_data.json')) {
    $j = json_decode(file_get_contents('../site_data.json'),true);
    if ($j && isset($j['services'])) $services_list = $j['services'];
}

function sd($key, $default='') { global $site_data; return $site_data[$key] ?? $default; }

$open_tab = $_GET['tab'] ?? 'tab-services';

include '_head.php';
?>
<div class="app-shell">
<?php include '_sidebar.php'; ?>
<div class="main-area">

    <header class="topbar">
        <div class="topbar-left">
            <button class="btn-menu-toggle" id="menuToggleBtn"><i class="fas fa-bars"></i></button>
            <div>
                <div class="topbar-title">Edit Website</div>
                <div class="topbar-subtitle">Hero, services, contact info, stats &amp; footer</div>
            </div>
        </div>
        <div class="topbar-right">
            <a href="../index.php" target="_blank" class="topbar-site-btn"><i class="fas fa-eye"></i><span class="hide-xs"> Preview</span></a>
            <button class="topbar-action-btn btn-theme-toggle"><i class="fas fa-moon theme-icon"></i></button>
            <div class="topbar-avatar"><?php echo strtoupper(substr($_SESSION['admin'],0,2)); ?></div>
        </div>
    </header>

    <div class="page-content">

        <?php if ($success): ?>
        <div class="alert alert-success" data-auto-dismiss="5000">
            <div class="alert-left"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div>
            <a href="../index.php" target="_blank" class="btn btn-ghost btn-sm"><i class="fas fa-eye"></i> Preview Site</a>
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-error"><div class="alert-left"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div></div>
        <?php endif; ?>

        <div class="page-header">
            <div class="page-header-left">
                <h1>Website Editor</h1>
                <p>All changes save to database and sync to site_data.json instantly</p>
            </div>
            <div class="page-header-actions">
                <a href="../index.php" target="_blank" class="back-to-site-btn"><i class="fas fa-globe"></i> Back to Site</a>
                <a href="../index.php" target="_blank" class="btn btn-primary btn-sm"><i class="fas fa-eye"></i> Preview Site</a>
            </div>
        </div>

        <!-- Tabs -->
        <nav class="tabs-nav">
            <button class="tab-btn <?php echo $open_tab==='tab-services'?'active':''; ?>" onclick="switchTab('tab-services')">
                <i class="fas fa-tools"></i> Services
            </button>
            <button class="tab-btn <?php echo $open_tab==='tab-hero'?'active':''; ?>" onclick="switchTab('tab-hero')">
                <i class="fas fa-desktop"></i> Hero
            </button>
            <button class="tab-btn <?php echo $open_tab==='tab-contact'?'active':''; ?>" onclick="switchTab('tab-contact')">
                <i class="fas fa-address-card"></i> Contact Info
            </button>
            <button class="tab-btn <?php echo $open_tab==='tab-stats'?'active':''; ?>" onclick="switchTab('tab-stats')">
                <i class="fas fa-chart-bar"></i> Stats
            </button>
            <button class="tab-btn <?php echo $open_tab==='tab-footer'?'active':''; ?>" onclick="switchTab('tab-footer')">
                <i class="fas fa-layer-group"></i> Footer
            </button>
        </nav>

        <!-- ─── TAB: Services ─────────────────────────────── -->
        <div id="tab-services" class="tab-pane <?php echo $open_tab==='tab-services'?'active':''; ?>">

            <div class="card" style="margin-bottom:1.5rem;">
                <div class="card-header"><div class="card-header-left"><h2>Booking Dropdown Services</h2><p>Comma-separated list in the booking form</p></div></div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-group">
                            <label class="form-label">Service options (comma-separated)</label>
                            <textarea name="content[booking_services]" class="form-control" rows="3"><?php echo htmlspecialchars(sd('booking_services','Electronics Repair,Technical Support,Network Infrastructure')); ?></textarea>
                            <div class="form-hint">e.g. Electronics Repair, Technical Support, Cloud Migration</div>
                        </div>
                        <button type="submit" name="update_content" class="btn btn-primary"><i class="fas fa-save"></i> Save Dropdown</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div class="card-header-left"><h2>Services Catalog</h2><p>All services on the homepage and services page</p></div>
                    <div class="card-header-actions">
                        <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('addSvcModal').classList.add('open')">
                            <i class="fas fa-plus"></i> Add Service
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (!empty($services_list)): foreach ($services_list as $srv): ?>
                    <div class="service-editor-item">
                        <form method="POST">
                            <input type="hidden" name="service_id" value="<?php echo intval($srv['id']); ?>">
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Service Name</label>
                                    <input type="text" name="srv_name" class="form-control" value="<?php echo htmlspecialchars($srv['name']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Icon (FontAwesome class)</label>
                                    <input type="text" name="srv_icon" class="form-control" value="<?php echo htmlspecialchars($srv['icon']); ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Description</label>
                                <textarea name="srv_desc" class="form-control" rows="2" required><?php echo htmlspecialchars($srv['description']); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Features (pipe <code>|</code> separated)</label>
                                <input type="text" name="srv_features" class="form-control"
                                    value="<?php echo htmlspecialchars(is_array($srv['features']) ? implode('|',$srv['features']) : ($srv['features']??'')); ?>">
                            </div>
                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
                                <label style="display:flex;align-items:center;gap:0.4rem;font-size:0.85rem;cursor:pointer;">
                                    <input type="checkbox" name="in_booking" value="1" <?php echo !empty($srv['in_booking'])?'checked':''; ?> style="accent-color:var(--primary);"> Show in booking dropdown
                                </label>
                                <div style="display:flex;gap:0.4rem;">
                                    <button type="submit" name="edit_service" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Update</button>
                                    <button type="submit" name="delete_service" class="btn btn-danger btn-sm"
                                        onclick="return confirm('Delete this service permanently?')">
                                        <input type="hidden" name="del_service_id" value="<?php echo intval($srv['id']); ?>">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                    <?php endforeach; else: ?>
                    <div class="empty-state"><i class="fas fa-tools"></i><p>No services yet. Add one above.</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ─── TAB: Hero ─────────────────────────────────── -->
        <div id="tab-hero" class="tab-pane <?php echo $open_tab==='tab-hero'?'active':''; ?>">
            <div class="card" style="max-width:760px;">
                <div class="card-header"><div class="card-header-left"><h2>Hero Section</h2><p>Main homepage headline and description</p></div></div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-group"><label class="form-label">Hero Badge Text</label><input type="text" name="content[hero_badge]" class="form-control" value="<?php echo htmlspecialchars(sd('hero_badge','Premier Technical & Engineering Services')); ?>"></div>
                        <div class="form-group"><label class="form-label">Main Headline</label><input type="text" name="content[hero_title]" class="form-control" value="<?php echo htmlspecialchars(sd('hero_title','Expert Solutions for Your Digital World')); ?>"></div>
                        <div class="form-group"><label class="form-label">Subtitle / Description</label><textarea name="content[hero_desc]" class="form-control" rows="3"><?php echo htmlspecialchars(sd('hero_desc')); ?></textarea></div>
                        <div class="form-row">
                            <div class="form-group"><label class="form-label">Services Section Headline</label><input type="text" name="content[services_title]" class="form-control" value="<?php echo htmlspecialchars(sd('services_title','Our Core Services')); ?>"></div>
                            <div class="form-group"><label class="form-label">Services Subtext</label><input type="text" name="content[services_p]" class="form-control" value="<?php echo htmlspecialchars(sd('services_p')); ?>"></div>
                        </div>
                        <button type="submit" name="update_content" class="btn btn-primary"><i class="fas fa-save"></i> Save Hero</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ─── TAB: Contact ──────────────────────────────── -->
        <div id="tab-contact" class="tab-pane <?php echo $open_tab==='tab-contact'?'active':''; ?>">
            <div class="card" style="max-width:760px;">
                <div class="card-header"><div class="card-header-left"><h2>Contact &amp; Business Info</h2><p>Phone, WhatsApp, emails, address &amp; hours</p></div></div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group"><label class="form-label">Phone Number</label><input type="text" name="content[company_phone]" class="form-control" value="<?php echo htmlspecialchars(sd('company_phone','+234 706 903 6157')); ?>"></div>
                            <div class="form-group"><label class="form-label">WhatsApp Number</label><input type="text" name="content[company_whatsapp]" class="form-control" value="<?php echo htmlspecialchars(sd('company_whatsapp','07069036157')); ?>" placeholder="07069036157"></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label class="form-label">Primary Email</label><input type="email" name="content[company_email1]" class="form-control" value="<?php echo htmlspecialchars(sd('company_email1','mnassolutions007@gmail.com')); ?>"></div>
                            <div class="form-group"><label class="form-label">Secondary Email</label><input type="email" name="content[company_email2]" class="form-control" value="<?php echo htmlspecialchars(sd('company_email2','mnassolutions@gmail.com')); ?>"></div>
                        </div>
                        <div class="form-group"><label class="form-label">Office / Workshop Address</label><input type="text" name="content[company_address]" class="form-control" value="<?php echo htmlspecialchars(sd('company_address',"Na'ibawa, Layin Masallaci Yar'Akwaa NO 366, Kano State, Nigeria")); ?>"></div>
                        <div class="form-group"><label class="form-label">Business Hours</label><input type="text" name="content[business_hours]" class="form-control" value="<?php echo htmlspecialchars(sd('business_hours','Mon - Sat: 8:00 AM - 6:00 PM | Sunday: Emergency Support Only')); ?>"></div>
                        <button type="submit" name="update_content" class="btn btn-primary"><i class="fas fa-save"></i> Save Contact Info</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ─── TAB: Stats ────────────────────────────────── -->
        <div id="tab-stats" class="tab-pane <?php echo $open_tab==='tab-stats'?'active':''; ?>">
            <div class="card" style="max-width:760px;">
                <div class="card-header"><div class="card-header-left"><h2>Homepage Stats Counters</h2></div></div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group"><label class="form-label">Devices Repaired</label><input type="text" name="content[stat_devices]" class="form-control" value="<?php echo htmlspecialchars(sd('stat_devices','1,200+')); ?>"></div>
                            <div class="form-group"><label class="form-label">Satisfaction Rate</label><input type="text" name="content[stat_rate]" class="form-control" value="<?php echo htmlspecialchars(sd('stat_rate','99.4%')); ?>"></div>
                            <div class="form-group"><label class="form-label">Years Operating</label><input type="text" name="content[stat_years]" class="form-control" value="<?php echo htmlspecialchars(sd('stat_years','6+')); ?>"></div>
                            <div class="form-group"><label class="form-label">Support Availability</label><input type="text" name="content[stat_support]" class="form-control" value="<?php echo htmlspecialchars(sd('stat_support','24/7')); ?>"></div>
                        </div>
                        <button type="submit" name="update_content" class="btn btn-primary"><i class="fas fa-save"></i> Save Stats</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ─── TAB: Footer ───────────────────────────────── -->
        <div id="tab-footer" class="tab-pane <?php echo $open_tab==='tab-footer'?'active':''; ?>">
            <div class="card" style="max-width:760px;">
                <div class="card-header"><div class="card-header-left"><h2>Footer Content</h2></div></div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-group"><label class="form-label">Company Description (footer tagline)</label><textarea name="content[footer_about]" class="form-control" rows="4"><?php echo htmlspecialchars(sd('footer_about','Your trusted partner for modern technical solutions...')); ?></textarea></div>
                        <button type="submit" name="update_content" class="btn btn-primary"><i class="fas fa-save"></i> Save Footer</button>
                    </form>
                </div>
            </div>
        </div>

    </div><!-- /page-content -->
</div>
</div>

<!-- Add Service Modal -->
<div class="modal-overlay" id="addSvcModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-plus" style="color:var(--primary);margin-right:6px;"></i> Add New Service</h3>
            <button class="modal-close" onclick="document.getElementById('addSvcModal').classList.remove('open')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST">
                <div class="form-group"><label class="form-label">Service Name <span>*</span></label><input type="text" name="srv_name" class="form-control" required placeholder="e.g. CCTV Installation"></div>
                <div class="form-group"><label class="form-label">Icon (FontAwesome class)</label><input type="text" name="srv_icon" class="form-control" value="fas fa-microchip" placeholder="fas fa-microchip"></div>
                <div class="form-group"><label class="form-label">Description <span>*</span></label><textarea name="srv_desc" class="form-control" rows="3" required placeholder="Brief description of the service…"></textarea></div>
                <div class="form-group"><label class="form-label">Features (pipe <code>|</code> separated)</label><input type="text" name="srv_features" class="form-control" placeholder="Feature 1|Feature 2|Feature 3"></div>
                <div class="form-group"><label style="display:flex;align-items:center;gap:0.4rem;font-size:0.85rem;cursor:pointer;"><input type="checkbox" name="in_booking" value="1" checked style="accent-color:var(--primary);"> Add to booking dropdown</label></div>
                <div style="display:flex;gap:0.65rem;margin-top:1rem;">
                    <button type="submit" name="add_service" class="btn btn-primary" style="flex:1;"><i class="fas fa-plus"></i> Create Service</button>
                    <button type="button" onclick="document.getElementById('addSvcModal').classList.remove('open')" class="btn btn-ghost">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '_mobile_nav.php'; ?>
<div class="toast-container"></div>
<?php include '_page_js.php'; ?>
<script>
// Open tab from URL param
(function() {
    var urlTab = new URLSearchParams(location.search).get('tab');
    if (urlTab) switchTab(urlTab);
})();
</script>
</body>
</html>
