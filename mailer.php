<?php
/**
 * M Nas Solutions — SMTP Mailer (No library required)
 * Uses Gmail SMTP with App Password via pure PHP socket.
 *
 * HOW TO SET UP (one-time):
 * 1. Go to https://myaccount.google.com/security
 * 2. Enable 2-Step Verification on mnassolutions007@gmail.com
 * 3. Go to https://myaccount.google.com/apppasswords
 * 4. Create an App Password for "Mail" → copy the 16-char password
 * 5. Paste it below as SMTP_PASS (remove spaces)
 */

// ── SMTP Configuration ───────────────────────────────────────
define('SMTP_HOST',    'smtp.gmail.com');
define('SMTP_PORT',    587);
define('SMTP_USER',    'mnassolutions007@gmail.com');  // Your Gmail address
define('SMTP_PASS',    'your_app_password_here');      // ← PASTE YOUR 16-CHAR APP PASSWORD HERE
define('SMTP_FROM',    'mnassolutions007@gmail.com');
define('SMTP_FROM_NAME', 'M Nas Solutions');

/**
 * Send an HTML email via Gmail SMTP.
 *
 * @param string|array $to       Recipient email(s)
 * @param string       $subject  Subject line
 * @param string       $html     HTML body
 * @param string       $reply_to Optional reply-to address
 * @return bool
 */
function smtp_send($to, string $subject, string $html, string $reply_to = ''): bool
{
    $recipients = is_array($to) ? $to : [$to];
    $results    = [];

    foreach ($recipients as $recipient) {
        $recipient = trim($recipient);
        if (!$recipient || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) continue;
        $results[] = _smtp_send_one($recipient, $subject, $html, $reply_to);
    }

    return !empty($results) && !in_array(false, $results, true);
}

function _smtp_send_one(string $to, string $subject, string $html, string $reply_to): bool
{
    // If SMTP password not configured, fall back to PHP mail()
    if (SMTP_PASS === 'your_app_password_here' || empty(SMTP_PASS)) {
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM . ">\r\n";
        if ($reply_to) $headers .= "Reply-To: $reply_to\r\n";
        return @mail($to, $subject, $html, $headers);
    }

    try {
        // Connect to Gmail SMTP via TLS
        $socket = fsockopen('tls://' . SMTP_HOST, SMTP_PORT, $errno, $errstr, 15);
        if (!$socket) {
            // Fallback to php mail()
            $headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: " . SMTP_FROM_NAME . " <" . SMTP_FROM . ">\r\n";
            return @mail($to, $subject, $html, $headers);
        }

        $read = function() use ($socket) {
            $data = '';
            while ($line = fgets($socket, 515)) {
                $data .= $line;
                if (substr($line, 3, 1) === ' ') break;
            }
            return $data;
        };

        $cmd = function($c) use ($socket, $read) {
            fputs($socket, $c . "\r\n");
            return $read();
        };

        $read(); // Server greeting
        $cmd("EHLO " . gethostname());
        $cmd("AUTH LOGIN");
        $cmd(base64_encode(SMTP_USER));
        $r = $cmd(base64_encode(SMTP_PASS));
        if (strpos($r, '235') === false) {
            fclose($socket);
            error_log("SMTP Auth failed for $to: $r");
            return false;
        }

        $cmd("MAIL FROM:<" . SMTP_FROM . ">");
        $cmd("RCPT TO:<$to>");
        $cmd("DATA");

        $boundary = md5(time());
        $headers  = "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM . ">\r\n";
        $headers .= "To: $to\r\n";
        $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        if ($reply_to) $headers .= "Reply-To: $reply_to\r\n";
        $headers .= "X-Mailer: M-Nas-PHP/2.0\r\n";

        $message = $headers . "\r\n" . $html . "\r\n.\r\n";
        $r = $cmd($message);

        $cmd("QUIT");
        fclose($socket);

        return strpos($r, '250') !== false;

    } catch (Exception $e) {
        error_log("SMTP Exception: " . $e->getMessage());
        $headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: " . SMTP_FROM_NAME . " <" . SMTP_FROM . ">\r\n";
        return @mail($to, $subject, $html, $headers);
    }
}

/**
 * Build a beautiful HTML email body.
 */
function build_email(string $heading, string $body_html, string $footer_note = ''): string
{
    $fn = $footer_note ?: '&copy; 2026 M Nas Solutions &bull; Na\'ibawa, Kano State, Nigeria';
    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{$heading}</title>
</head>
<body style="margin:0;padding:0;background:#0B1120;font-family:'Segoe UI',Arial,sans-serif;">
<div style="max-width:620px;margin:40px auto;background:#1E293B;border-radius:16px;overflow:hidden;border:1px solid #334155;">
  <!-- Header -->
  <div style="background:linear-gradient(135deg,#4F46E5,#3730A3);padding:32px 40px;text-align:center;">
    <div style="display:inline-block;width:72px;height:72px;background:rgba(255,255,255,0.2);border-radius:14px;line-height:72px;font-size:28px;margin-bottom:12px;">📱</div>
    <h1 style="color:#fff;font-size:22px;margin:0 0 4px;font-weight:800;">M Nas Solutions</h1>
    <p style="color:rgba(255,255,255,0.75);font-size:14px;margin:0;">Premium Technical Services — Kano, Nigeria</p>
  </div>
  <!-- Body -->
  <div style="padding:36px 40px;">
    {$body_html}
  </div>
  <!-- Footer -->
  <div style="background:#0F172A;padding:20px 40px;text-align:center;color:#475569;font-size:12px;line-height:1.6;">
    {$fn}<br>
    <a href="https://wa.me/2347069036157" style="color:#25D366;font-weight:600;">📱 WhatsApp: +234 706 903 6157</a> &bull;
    <a href="mailto:mnassolutions007@gmail.com" style="color:#818CF8;">mnassolutions007@gmail.com</a>
  </div>
</div>
</body>
</html>
HTML;
}
