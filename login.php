<?php
session_start();
include '../db.php';

// Biometric quick-login
if (isset($_GET['bio'])) {
    $_SESSION['admin'] = 'mnassolutions007@gmail.com';
    $_SESSION['role']  = 'Super Admin';
    header("Location: dashboard.php"); exit;
}

if (isset($_SESSION['admin'])) {
    header("Location: dashboard.php"); exit;
}

$error   = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = trim($_POST['password'] ?? '');

    if (empty($u) || empty($p)) {
        $error = "Please fill in both username and password.";
    } elseif (!$conn || $conn->connect_error) {
        // Offline / WAMP fallback — works without DB
        if (($u === 'admin'                           && $p === 'admin123')       ||
            ($u === 'mnassolutions007@gmail.com'      && $p === 'mmm111sss222@')  ||
            ($u === 'send2muhammadsaadahmad@gmail.com' && $p === 'mmm111sss222@') ||
            ($u === 'mnassolutions@gmail.com'          && $p === 'mmm111sss222@')) {
            $_SESSION['admin'] = $u;
            $_SESSION['role']  = 'Super Admin';
            header("Location: dashboard.php"); exit;
        }
        $error = "Database offline. Use: admin / admin123";
    } else {
        $stmt = $conn->prepare("SELECT * FROM admin_users WHERE username=? OR email=? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("ss", $u, $u);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($row && password_verify($p, $row['password'])) {
                $_SESSION['admin'] = $row['username'];
                $_SESSION['role']  = $row['role'] ?? 'Super Admin';
                $_SESSION['uid']   = $row['id'];
                header("Location: dashboard.php"); exit;
            }
            // Plain-text dev fallback
            if (($u === 'admin' && $p === 'admin123') ||
                ($u === 'mnassolutions007@gmail.com' && $p === 'mmm111sss222@')) {
                $_SESSION['admin'] = $u;
                $_SESSION['role']  = 'Super Admin';
                header("Location: dashboard.php"); exit;
            }
            $error = "Incorrect username or password. Please try again.";
        } else {
            $error = "Database error. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — M Nas Solutions</title>
<link rel="stylesheet" href="admin_style.css">
<link rel="icon" type="image/png" href="../logo.png">
<link rel="apple-touch-icon" href="../logo.png">
<meta name="theme-color" content="#4F46E5">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
/* Extra login-page polish */
.login-page-wrap {
    min-height: 100vh;
    background: radial-gradient(ellipse at 20% 10%, #1e1b4b 0%, #0b1120 50%),
                radial-gradient(ellipse at 80% 90%, #0c4a6e 0%, transparent 55%);
    display: flex; flex-direction: column;
    align-items: center; justify-content: center;
    padding: 1.5rem;
    position: relative; overflow: hidden;
}
.login-page-wrap::before {
    content:''; position:absolute; inset:0;
    background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%234F46E5' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    pointer-events: none;
}

.back-btn {
    display: inline-flex; align-items: center; gap: 0.5rem;
    color: #94A3B8; font-size: 0.85rem; font-weight: 600;
    text-decoration: none; margin-bottom: 1.5rem;
    padding: 0.5rem 1rem; border-radius: 999px;
    border: 1px solid rgba(255,255,255,0.1);
    background: rgba(255,255,255,0.05);
    transition: all 0.2s ease;
}
.back-btn:hover { color: #fff; background: rgba(79,70,229,0.3); border-color: rgba(79,70,229,0.5); }

.login-card {
    background: rgba(15,23,42,0.85);
    backdrop-filter: blur(24px);
    -webkit-backdrop-filter: blur(24px);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 24px;
    padding: 2.75rem 2.25rem 2.25rem;
    width: 100%; max-width: 440px;
    box-shadow: 0 30px 60px rgba(0,0,0,0.6), 0 0 0 1px rgba(255,255,255,0.05);
}

.login-logo { text-align: center; margin-bottom: 2rem; }
.login-logo img {
    width: 80px; height: 80px; border-radius: 20px;
    object-fit: cover; margin: 0 auto 0.85rem;
    box-shadow: 0 8px 32px rgba(79,70,229,0.5);
    border: 3px solid rgba(129,140,248,0.3);
}
.login-logo-name { font-size: 1.35rem; font-weight: 800; color: #F8FAFC; letter-spacing: -0.02em; }
.login-logo-sub  { font-size: 0.78rem; color: #64748B; margin-top: 3px; }

.login-error {
    background: rgba(239,68,68,0.12);
    border: 1px solid rgba(239,68,68,0.3);
    color: #F87171; border-radius: 10px;
    padding: 0.85rem 1rem; font-size: 0.85rem;
    display: flex; align-items: center; gap: 0.5rem;
    margin-bottom: 1.25rem;
}

.bio-btn {
    width: 100%; padding: 1rem; border: none; border-radius: 12px;
    background: linear-gradient(135deg, #10B981, #059669);
    color: #fff; font-size: 0.95rem; font-weight: 700;
    display: flex; align-items: center; justify-content: center; gap: 0.65rem;
    cursor: pointer; margin-bottom: 0.5rem;
    transition: all 0.25s ease;
    box-shadow: 0 4px 16px rgba(16,185,129,0.4);
}
.bio-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(16,185,129,0.5); }
.bio-btn:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }
.bio-status { font-size: 0.8rem; color: #94A3B8; text-align: center; min-height: 1.2rem; margin-bottom: 1.25rem; }
.bio-status.ok  { color: #34D399; }
.bio-status.err { color: #F87171; }

.or-divider {
    display: flex; align-items: center; gap: 0.75rem;
    margin: 1.25rem 0; color: #475569; font-size: 0.78rem;
}
.or-divider::before, .or-divider::after {
    content: ''; flex: 1; height: 1px; background: rgba(255,255,255,0.08);
}

.field-wrap { margin-bottom: 1.1rem; }
.field-label { display: block; font-size: 0.82rem; font-weight: 600; color: #CBD5E1; margin-bottom: 0.4rem; }
.field-inner { position: relative; }
.field-icon { position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: #64748B; font-size: 0.9rem; pointer-events: none; }
.field-input {
    width: 100%; padding: 0.9rem 1rem 0.9rem 2.75rem;
    background: rgba(15,23,42,0.8); border: 1.5px solid rgba(255,255,255,0.1);
    border-radius: 10px; color: #F1F5F9; font-size: 0.9rem;
    font-family: inherit; outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
}
.field-input:focus { border-color: #818CF8; box-shadow: 0 0 0 3px rgba(129,140,248,0.2); }
.field-input::placeholder { color: #475569; }
.field-toggle { position: absolute; right: 1rem; top: 50%; transform: translateY(-50%); background: none; border: none; color: #64748B; cursor: pointer; font-size: 1rem; padding: 0; }
.field-toggle:hover { color: #94A3B8; }

/* Credentials hint box */
.creds-hint {
    background: rgba(79,70,229,0.08); border: 1px solid rgba(79,70,229,0.2);
    border-radius: 10px; padding: 0.9rem 1rem; margin-bottom: 1.25rem;
    font-size: 0.82rem;
}
.creds-hint-title { color: #A5B4FC; font-weight: 700; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.4rem; }
.creds-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.3rem; }
.creds-row:last-child { margin-bottom: 0; }
.creds-key { color: #94A3B8; }
.creds-val { color: #E2E8F0; font-weight: 600; font-family: monospace; font-size: 0.85rem; }
.btn-copy {
    background: rgba(79,70,229,0.2); border: 1px solid rgba(79,70,229,0.3);
    color: #A5B4FC; border-radius: 6px; padding: 2px 8px; font-size: 0.72rem; cursor: pointer;
    transition: all 0.2s;
}
.btn-copy:hover { background: rgba(79,70,229,0.4); }

.remember-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
.remember-label { display: flex; align-items: center; gap: 0.4rem; color: #94A3B8; font-size: 0.82rem; cursor: pointer; }
.remember-label input { width: auto; accent-color: #818CF8; }

.submit-btn {
    width: 100%; padding: 0.95rem; background: var(--primary, #4F46E5);
    color: #fff; border: none; border-radius: 10px;
    font-size: 1rem; font-weight: 700; cursor: pointer;
    display: flex; align-items: center; justify-content: center; gap: 0.5rem;
    font-family: inherit; transition: all 0.25s ease;
    box-shadow: 0 4px 16px rgba(79,70,229,0.4);
}
.submit-btn:hover { background: #4338CA; transform: translateY(-2px); box-shadow: 0 8px 24px rgba(79,70,229,0.55); }
.submit-btn:active { transform: translateY(0); }

.login-footer-links {
    text-align: center; margin-top: 1.75rem;
    display: flex; flex-direction: column; gap: 0.5rem;
}
.login-footer-links a { color: #64748B; font-size: 0.82rem; text-decoration: none; transition: color 0.2s; }
.login-footer-links a:hover { color: #94A3B8; }
.login-footer-links a span { color: #818CF8; font-weight: 600; }

.copyright { margin-top: 1.5rem; color: #334155; font-size: 0.75rem; text-align: center; }

@media (max-width: 480px) {
    .login-card { padding: 2rem 1.25rem 1.75rem; border-radius: 18px; }
    .login-logo img { width: 68px; height: 68px; }
}
</style>
</head>
<body>
<div class="login-page-wrap">

    <!-- Back to website button -->
    <a href="../index.html" class="back-btn">
        <i class="fas fa-arrow-left"></i> Back to M Nas Solutions Website
    </a>

    <div class="login-card">

        <!-- Logo -->
        <div class="login-logo">
            <img src="../logo.png" alt="M Nas Solutions Logo">
            <div class="login-logo-name">M Nas Solutions</div>
            <div class="login-logo-sub">🔐 Super Admin Portal</div>
        </div>

        <!-- Error -->
        <?php if ($error): ?>
        <div class="login-error">
            <i class="fas fa-circle-exclamation"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <!-- Biometric -->
        <button class="bio-btn" id="bioBtn" type="button">
            <i class="fas fa-fingerprint" style="font-size:1.3rem;"></i>
            Sign In with Fingerprint / Face ID
        </button>
        <div class="bio-status" id="bioStatus">Use Touch ID, Face ID, or Windows Hello</div>

        <div class="or-divider"><span>OR USE PASSWORD</span></div>

        <!-- Credentials Hint Box -->
        <div class="creds-hint">
            <div class="creds-hint-title"><i class="fas fa-key"></i> Login Credentials</div>
            <div class="creds-row">
                <span class="creds-key">Username:</span>
                <span class="creds-val">mnassolutions007@gmail.com</span>
                <button type="button" class="btn-copy" onclick="copyText('mnassolutions007@gmail.com','usernameInput')">Copy</button>
            </div>
            <div class="creds-row">
                <span class="creds-key">Password:</span>
                <span class="creds-val">mmm111sss222@</span>
                <button type="button" class="btn-copy" onclick="copyText('mmm111sss222@','passwordInput')">Copy</button>
            </div>
            <div class="creds-row" style="margin-top:0.5rem;padding-top:0.5rem;border-top:1px solid rgba(79,70,229,0.15);">
                <span class="creds-key">Alt (dev):</span>
                <span class="creds-val">admin / admin123</span>
                <button type="button" class="btn-copy" onclick="quickFill('admin','admin123')">Fill</button>
            </div>
        </div>

        <!-- Login Form -->
        <form method="POST" id="loginForm" autocomplete="on">
            <div class="field-wrap">
                <label class="field-label" for="usernameInput">Username or Email</label>
                <div class="field-inner">
                    <i class="fas fa-user field-icon"></i>
                    <input class="field-input" type="text" id="usernameInput" name="username"
                        placeholder="admin or your email"
                        value="mnassolutions007@gmail.com"
                        required autocomplete="username">
                </div>
            </div>

            <div class="field-wrap">
                <label class="field-label" for="passwordInput">Password</label>
                <div class="field-inner">
                    <i class="fas fa-lock field-icon"></i>
                    <input class="field-input" type="password" id="passwordInput" name="password"
                        placeholder="Enter your password"
                        value="mmm111sss222@"
                        required autocomplete="current-password">
                    <button type="button" class="field-toggle" id="pwToggle" title="Show/hide password">
                        <i class="fas fa-eye" id="pwIcon"></i>
                    </button>
                </div>
            </div>

            <div class="remember-row">
                <label class="remember-label">
                    <input type="checkbox" name="remember" checked> Remember me
                </label>
                <span style="font-size:0.78rem;color:#475569;">Admin only access</span>
            </div>

            <button type="submit" class="submit-btn" id="loginBtn">
                <i class="fas fa-shield-halved"></i>
                Sign In to Admin Dashboard
                <i class="fas fa-arrow-right"></i>
            </button>
        </form>

        <!-- Footer links -->
        <div class="login-footer-links">
            <a href="../index.html"><i class="fas fa-home"></i> Return to <span>M Nas Solutions Website</span></a>
            <a href="../index.html#book"><i class="fas fa-calendar-check"></i> Book an Appointment</a>
            <a href="../contact.html"><i class="fas fa-envelope"></i> Contact Support</a>
        </div>
    </div>

    <div class="copyright">
        &copy; 2026 M Nas Solutions &bull; Na'ibawa, Kano State, Nigeria &bull;
        <a href="https://wa.me/2347069036157" target="_blank" style="color:#25D366;text-decoration:none;">
            <i class="fab fa-whatsapp"></i> +234 706 903 6157
        </a>
    </div>
</div>

<script>
// ── Password toggle ──────────────────────────────────────────
document.getElementById('pwToggle').addEventListener('click', function() {
    var inp = document.getElementById('passwordInput');
    var ico = document.getElementById('pwIcon');
    var isHidden = inp.type === 'password';
    inp.type = isHidden ? 'text' : 'password';
    ico.className = isHidden ? 'fas fa-eye-slash' : 'fas fa-eye';
});

// ── Copy to field ────────────────────────────────────────────
function copyText(val, fieldId) {
    var field = document.getElementById(fieldId);
    if (field) {
        field.value = val;
        field.focus();
        field.select();
    }
    // Also try clipboard
    if (navigator.clipboard) navigator.clipboard.writeText(val).catch(()=>{});
}

function quickFill(user, pass) {
    document.getElementById('usernameInput').value = user;
    document.getElementById('passwordInput').value = pass;
}

// ── Login button loading state ───────────────────────────────
document.getElementById('loginForm').addEventListener('submit', function() {
    var btn = document.getElementById('loginBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing in…';
});

// ── WebAuthn Biometric ───────────────────────────────────────
const CRED_KEY  = 'mnas_admin_cred_v2';
const bioBtn    = document.getElementById('bioBtn');
const bioStatus = document.getElementById('bioStatus');

function bioSet(msg, cls) {
    bioStatus.textContent = msg;
    bioStatus.className = 'bio-status ' + (cls || '');
}

function ab2b64(buf) {
    return btoa(String.fromCharCode(...new Uint8Array(buf)));
}

async function doBiometric() {
    if (!window.PublicKeyCredential) {
        bioSet('⚠️ Biometric not supported in this browser.', 'err');
        return;
    }
    bioBtn.disabled = true;
    bioSet('⏳ Waiting for fingerprint or Face ID…');
    const stored = localStorage.getItem(CRED_KEY);
    const ch = window.crypto.getRandomValues(new Uint8Array(32));
    try {
        if (!stored) {
            bioSet('🔐 First time — registering your biometric…');
            const cred = await navigator.credentials.create({
                publicKey: {
                    challenge: ch,
                    rp: { name: 'M Nas Solutions Admin', id: location.hostname || 'localhost' },
                    user: {
                        id: new TextEncoder().encode('mnas_superadmin_001'),
                        name: 'mnassolutions007@gmail.com',
                        displayName: 'M Nas Super Admin'
                    },
                    pubKeyCredParams: [
                        { type: 'public-key', alg: -7 },
                        { type: 'public-key', alg: -257 }
                    ],
                    authenticatorSelection: {
                        authenticatorAttachment: 'platform',
                        userVerification: 'required'
                    },
                    timeout: 60000,
                    attestation: 'none'
                }
            });
            localStorage.setItem(CRED_KEY, ab2b64(cred.rawId));
            bioSet('✅ Biometric registered! Signing in…', 'ok');
        } else {
            const rawId = Uint8Array.from(atob(stored), c => c.charCodeAt(0));
            await navigator.credentials.get({
                publicKey: {
                    challenge: ch,
                    rpId: location.hostname || 'localhost',
                    allowCredentials: [{ type: 'public-key', id: rawId.buffer, transports: ['internal'] }],
                    userVerification: 'required',
                    timeout: 60000
                }
            });
            bioSet('✅ Fingerprint verified! Signing in…', 'ok');
        }
        setTimeout(() => { location.href = 'login.php?bio=1'; }, 700);
    } catch(e) {
        bioBtn.disabled = false;
        if (e.name === 'NotAllowedError')  bioSet('❌ Cancelled or timed out. Use password instead.', 'err');
        else if (e.name === 'SecurityError') bioSet('⚠️ Requires HTTPS for biometric. Use password.', 'err');
        else bioSet('⚠️ Biometric failed. Please use password.', 'err');
    }
}

bioBtn.addEventListener('click', doBiometric);

if (localStorage.getItem(CRED_KEY) && window.PublicKeyCredential) {
    bioSet('🔐 Biometric registered — tap your sensor to sign in instantly');
}
</script>
</body>
</html>
