<?php
/**
 * M Nas Solutions — Notification System
 * Handles ALL automated emails to admins and customers.
 * Uses SMTP mailer (mailer.php) for real email delivery.
 */

require_once __DIR__ . '/mailer.php';

// ── Targets ──────────────────────────────────────────────────
define('ADMIN_EMAILS',    ['mnassolutions007@gmail.com', 'send2muhammadsaadahmad@gmail.com', 'mnassolutions@gmail.com']);
define('ADMIN_WA',        '2347069036157');
define('ADMIN_WA_DISPLAY','+234 706 903 6157');
define('SITE_NAME',       'M Nas Solutions');
define('SITE_URL',        'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/Booking');

// ── Send to ALL admin emails ──────────────────────────────────
function notify_admins(string $subject, string $html, string $reply_to = ''): void
{
    smtp_send(ADMIN_EMAILS, $subject, $html, $reply_to);
}

// ── NEW BOOKING — notify all 3 admin emails ───────────────────
function notify_booking(array $b): void
{
    $name    = htmlspecialchars($b['name']         ?? '');
    $email   = htmlspecialchars($b['email']        ?? '');
    $phone   = htmlspecialchars($b['phone']        ?? '');
    $service = htmlspecialchars($b['service']      ?? '');
    $date    = htmlspecialchars($b['booking_date'] ?? '');
    $time    = htmlspecialchars($b['booking_time'] ?? '');
    $wa_cust = preg_replace('/[^0-9]/', '', $b['phone'] ?? '');
    $wa_msg  = urlencode("Hello {$b['name']}! 🎉 Your appointment for *{$b['service']}* on *{$b['booking_date']}* at *{$b['booking_time']}* has been received by M Nas Solutions. We will confirm shortly!");
    $admin_url = SITE_URL . '/admin/manage_bookings.php';

    $body = "
    <h2 style='color:#F8FAFC;font-size:20px;margin-bottom:8px;'>📅 New Appointment Received!</h2>
    <p style='color:#94A3B8;font-size:14px;margin-bottom:24px;'>A customer just booked a service on your website.</p>
    " . _detail_row('👤 Customer', $name)
      . _detail_row('📧 Email',    "<a href='mailto:{$email}' style='color:#818CF8;'>{$email}</a>")
      . _detail_row('📱 Phone',    "<a href='tel:{$phone}' style='color:#818CF8;'>{$phone}</a>")
      . _detail_row('🔧 Service',  $service)
      . _detail_row('📅 Date',     $date)
      . _detail_row('🕐 Time',     $time)
      . _detail_row('🔄 Status',   '<span style="background:rgba(245,158,11,.2);color:#F59E0B;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:700;">Pending Review</span>')
      . "
    <div style='border-top:1px solid #334155;margin:24px 0;'></div>
    <a href='{$admin_url}' style='display:block;padding:14px;background:#4F46E5;color:#fff;border-radius:10px;text-align:center;font-weight:700;text-decoration:none;margin-bottom:10px;'>🗂️ Open Admin Dashboard</a>
    <a href='https://wa.me/{$wa_cust}?text={$wa_msg}' style='display:block;padding:14px;background:#25D366;color:#fff;border-radius:10px;text-align:center;font-weight:700;text-decoration:none;'>💬 WhatsApp Customer Now</a>";

    notify_admins(
        "🆕 New Booking: {$b['name']} — {$b['service']} on {$b['booking_date']}",
        build_email('New Booking', $body),
        $b['email'] ?? ''
    );

    // Store WA alert for admin dashboard flash
    if (session_status() === PHP_SESSION_NONE) @session_start();
    $wm = urlencode("🔔 *New Booking!*\n👤 {$b['name']}\n📱 {$b['phone']}\n🔧 {$b['service']}\n📅 {$b['booking_date']} {$b['booking_time']}\n\nDashboard: " . SITE_URL . "/admin/");
    $_SESSION['admin_wa_alert'] = "https://wa.me/" . ADMIN_WA . "?text=$wm";
}

// ── BOOKING CONFIRMED — notify admins + email/WA customer ────
function notify_booking_confirmed(array $b): void
{
    $name    = htmlspecialchars($b['name']         ?? '');
    $service = htmlspecialchars($b['service']      ?? '');
    $date    = htmlspecialchars($b['booking_date'] ?? '');
    $time    = htmlspecialchars($b['booking_time'] ?? '');

    // 1. Email the CUSTOMER
    $wa_link = 'https://wa.me/' . ADMIN_WA . '?text=' . urlencode("Hello M Nas Solutions, regarding my confirmed booking for {$b['service']} on {$b['booking_date']}.");
    $cust_body = "
    <h2 style='color:#F8FAFC;font-size:20px;margin-bottom:8px;'>🎉 Your Appointment is Confirmed!</h2>
    <p style='color:#94A3B8;font-size:14px;margin-bottom:24px;'>Hello <strong style='color:#F8FAFC'>{$name}</strong>! M Nas Solutions has confirmed your appointment.</p>
    " . _detail_row('🔧 Service',  $service)
      . _detail_row('📅 Date',     $date)
      . _detail_row('🕐 Time',     $time)
      . _detail_row('📍 Location', "Na'ibawa, Layin Masallaci Yar'Akwaa NO 366, Kano State, Nigeria")
      . _detail_row('📞 Contact',  '+234 706 903 6157')
      . "
    <p style='color:#94A3B8;font-size:13px;margin-top:20px;'>Please arrive on time. To reschedule, contact us at least 2 hours before your appointment.</p>
    <a href='{$wa_link}' style='display:block;margin-top:20px;padding:14px;background:#25D366;color:#fff;border-radius:10px;text-align:center;font-weight:700;text-decoration:none;'>💬 Chat with M Nas Solutions</a>";

    if (!empty($b['email'])) {
        smtp_send($b['email'], "✅ Appointment Confirmed — {$service} on {$date}", build_email('Confirmed!', $cust_body), 'mnassolutions007@gmail.com');
    }

    // 2. Notify all admin emails
    $admin_body = "
    <h2 style='color:#F8FAFC;font-size:20px;margin-bottom:8px;'>✅ Booking Confirmed</h2>
    <p style='color:#94A3B8;font-size:14px;margin-bottom:24px;'>You confirmed this appointment. Customer has been emailed.</p>
    " . _detail_row('👤 Customer', htmlspecialchars($b['name']         ?? ''))
      . _detail_row('📧 Email',    htmlspecialchars($b['email']        ?? ''))
      . _detail_row('📱 Phone',    htmlspecialchars($b['phone']        ?? ''))
      . _detail_row('🔧 Service',  $service)
      . _detail_row('📅 Date',     $date)
      . _detail_row('🕐 Time',     $time)
      . _detail_row('🔄 Status',   '<span style="background:rgba(16,185,129,.2);color:#10B981;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:700;">Confirmed ✓</span>');

    notify_admins(
        "✅ Confirmed: {$b['name']} — {$b['service']} on {$b['booking_date']}",
        build_email('Booking Confirmed', $admin_body),
        $b['email'] ?? ''
    );
}

// ── NEW CONTACT MESSAGE — notify all admins ───────────────────
function notify_contact(array $c): void
{
    $name    = htmlspecialchars($c['name']    ?? '');
    $email   = htmlspecialchars($c['email']   ?? '');
    $subj    = htmlspecialchars($c['subject'] ?? 'General Inquiry');
    $message = nl2br(htmlspecialchars($c['message'] ?? ''));

    $body = "
    <h2 style='color:#F8FAFC;font-size:20px;margin-bottom:8px;'>📩 New Contact Message</h2>
    <p style='color:#94A3B8;font-size:14px;margin-bottom:24px;'>A visitor submitted a message via your website.</p>
    " . _detail_row('👤 From',    $name)
      . _detail_row('📧 Email',   "<a href='mailto:{$email}' style='color:#818CF8;'>{$email}</a>")
      . _detail_row('📋 Subject', $subj)
      . "
    <div style='margin-top:16px;'>
        <p style='color:#94A3B8;font-size:13px;margin-bottom:8px;'>💬 Message:</p>
        <div style='background:#0F172A;border:1px solid #334155;border-radius:10px;padding:18px;color:#CBD5E1;font-size:14px;line-height:1.65;'>{$message}</div>
    </div>
    <div style='border-top:1px solid #334155;margin:24px 0;'></div>
    <a href='mailto:{$email}?subject=Re: {$subj}' style='display:block;padding:14px;background:#4F46E5;color:#fff;border-radius:10px;text-align:center;font-weight:700;text-decoration:none;margin-bottom:10px;'>📧 Reply via Email</a>";

    notify_admins(
        "📩 New Inquiry: {$subj} — from {$name}",
        build_email('New Message', $body),
        $c['email'] ?? ''
    );
}

// ── ADMIN BROADCAST — email all customers ─────────────────────
// Returns array: ['sent'=>int, 'failed'=>int, 'wa_links'=>array, 'wa_broadcast'=>string]
function notify_broadcast(string $subject, string $message_text, $conn): array
{
    $result = ['sent' => 0, 'failed' => 0, 'wa_links' => [], 'wa_broadcast' => ''];

    if (!$conn || $conn->connect_error) return $result;

    // Get all unique customers with their phone numbers
    $res = $conn->query("SELECT DISTINCT name, email, phone FROM bookings WHERE email != '' ORDER BY created_at DESC");
    if (!$res) return $result;

    $seen_emails = [];
    $wa_links    = [];

    while ($cust = $res->fetch_assoc()) {
        $email = trim($cust['email'] ?? '');
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
        if (in_array(strtolower($email), $seen_emails)) continue;
        $seen_emails[] = strtolower($email);

        $name = htmlspecialchars($cust['name'] ?? 'Valued Customer');
        $msg  = nl2br(htmlspecialchars($message_text));

        $body = "
        <h2 style='color:#F8FAFC;font-size:20px;margin-bottom:8px;'>" . htmlspecialchars($subject) . "</h2>
        <p style='color:#94A3B8;font-size:14px;margin-bottom:20px;'>Hello <strong style='color:#F8FAFC'>{$name}</strong>,</p>
        <div style='background:#0F172A;border:1px solid #334155;border-radius:10px;padding:20px;color:#CBD5E1;font-size:15px;line-height:1.7;margin-bottom:20px;'>{$msg}</div>
        <p style='color:#64748B;font-size:13px;'>Thank you for choosing M Nas Solutions.<br>— The M Nas Solutions Team</p>
        <a href='https://wa.me/2347069036157' style='display:block;margin-top:20px;padding:14px;background:#25D366;color:#fff;border-radius:10px;text-align:center;font-weight:700;text-decoration:none;'>💬 Contact Us on WhatsApp</a>";

        $ok = smtp_send($email, $subject, build_email($subject, $body), 'mnassolutions007@gmail.com');
        if ($ok) $result['sent']++;
        else $result['failed']++;

        // Build WhatsApp link for this customer
        $phone = preg_replace('/[^0-9]/', '', $cust['phone'] ?? '');
        if ($phone && strlen($phone) >= 7) {
            $wm = urlencode("Hello {$cust['name']}! 👋\n\n*" . $subject . "*\n\n" . $message_text . "\n\n— M Nas Solutions\n📱 +234 706 903 6157");
            $wa_links[] = [
                'name'  => $cust['name'],
                'phone' => $phone,
                'link'  => "https://wa.me/{$phone}?text={$wm}",
            ];
        }
    }

    // Also send broadcast notification to admin emails
    if ($result['sent'] > 0) {
        $admin_body = "
        <h2 style='color:#F8FAFC;font-size:20px;'>📢 Broadcast Sent</h2>
        <p style='color:#94A3B8;'>Your broadcast message was sent to <strong style='color:#10B981;'>{$result['sent']}</strong> customers.</p>
        " . _detail_row('📋 Subject', htmlspecialchars($subject))
          . _detail_row('📊 Sent',    $result['sent'] . ' emails')
          . _detail_row('❌ Failed',  $result['failed'] . ' emails');
        notify_admins("📢 Broadcast Sent: {$result['sent']} customers", build_email('Broadcast', $admin_body));
    }

    $result['wa_links'] = $wa_links;
    // General WhatsApp broadcast link (for sharing/groups)
    $result['wa_broadcast'] = "https://wa.me/?text=" . urlencode("📢 *M Nas Solutions*\n\n*" . $subject . "*\n\n" . $message_text . "\n\n📱 +234 706 903 6157\n🌐 " . SITE_URL);

    return $result;
}

// ── CUSTOM MESSAGE TO ONE CUSTOMER ───────────────────────────
// Returns wa_link string or ''
function notify_single_customer(array $customer, string $subject, string $message_text): string
{
    $name  = htmlspecialchars($customer['name']  ?? '');
    $email = trim($customer['email'] ?? '');
    $phone = preg_replace('/[^0-9]/', '', $customer['phone'] ?? '');
    $msg   = nl2br(htmlspecialchars($message_text));

    $body = "
    <h2 style='color:#F8FAFC;font-size:20px;margin-bottom:8px;'>" . htmlspecialchars($subject) . "</h2>
    <p style='color:#94A3B8;font-size:14px;margin-bottom:20px;'>Hello <strong style='color:#F8FAFC'>{$name}</strong>,</p>
    <div style='background:#0F172A;border:1px solid #334155;border-radius:10px;padding:20px;color:#CBD5E1;font-size:15px;line-height:1.7;margin-bottom:20px;'>{$msg}</div>
    <p style='color:#64748B;font-size:13px;'>Thank you for choosing M Nas Solutions.<br>— The M Nas Solutions Team</p>
    <a href='https://wa.me/2347069036157' style='display:block;margin-top:20px;padding:14px;background:#25D366;color:#fff;border-radius:10px;text-align:center;font-weight:700;text-decoration:none;'>💬 Chat With Us</a>";

    if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        smtp_send($email, $subject, build_email($subject, $body), 'mnassolutions007@gmail.com');
    }

    if ($phone && strlen($phone) >= 7) {
        $wm = urlencode("Hello {$customer['name']}! 👋\n\n*{$subject}*\n\n{$message_text}\n\n— M Nas Solutions\n📱 +234 706 903 6157");
        return "https://wa.me/{$phone}?text={$wm}";
    }

    return '';
}

// ── Helper: detail row ────────────────────────────────────────
function _detail_row(string $label, string $value): string
{
    return "<div style='display:flex;gap:12px;margin-bottom:12px;align-items:flex-start;'>
        <span style='color:#94A3B8;font-size:13px;min-width:130px;padding-top:2px;white-space:nowrap;'>{$label}</span>
        <span style='color:#F8FAFC;font-size:14px;font-weight:600;flex:1;word-break:break-word;'>{$value}</span>
    </div>";
}
