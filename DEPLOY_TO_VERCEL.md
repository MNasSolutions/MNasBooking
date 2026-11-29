# M Nas Solutions — Vercel Deployment Guide

## 🚀 How to Deploy to Vercel

### Prerequisites
- A free [Vercel account](https://vercel.com) — sign up with your GitHub/email
- A [PlanetScale](https://planetscale.com) or [Neon](https://neon.tech) **free MySQL/PostgreSQL** database (since Vercel has no MySQL server)

---

## Step 1 — Set up your free online database

Since Vercel is serverless, you need a **hosted MySQL database** (not localhost WAMP).

**Recommended (free):** [PlanetScale](https://planetscale.com) — free MySQL compatible
1. Create account → New Database → choose a region
2. Click **Connect** → choose PHP → copy the credentials

---

## Step 2 — Update `db.php` with your online DB credentials

Open `c:\wamp64\www\Booking\db.php` and replace:
```php
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'company_booking';
```
With your PlanetScale/Neon credentials. Keep secrets in **Vercel Environment Variables** (see Step 4).

---

## Step 3 — Push to GitHub

```bash
cd c:\wamp64\www\Booking
git init
git add .
git commit -m "M Nas Solutions booking site"
# Create a repo on github.com, then:
git remote add origin https://github.com/YOUR_USERNAME/mnas-booking.git
git push -u origin main
```

---

## Step 4 — Deploy on Vercel

1. Go to [vercel.com/new](https://vercel.com/new)
2. Import your GitHub repository
3. Framework: **Other**
4. Build command: _(leave empty)_
5. Output directory: _(leave empty)_
6. Click **Environment Variables** and add:
   - `DB_HOST` = your PlanetScale host
   - `DB_USER` = your username
   - `DB_PASS` = your password
   - `DB_NAME` = your database name
7. Click **Deploy** ✅

---

## Step 5 — Update db.php to use env vars

```php
$host = $_ENV['DB_HOST'] ?? 'localhost';
$user = $_ENV['DB_USER'] ?? 'root';
$pass = $_ENV['DB_PASS'] ?? '';
$db   = $_ENV['DB_NAME'] ?? 'company_booking';
```

---

## 🔐 Admin Portal Access (Secret)

The Admin portal link has been **removed from the public navbar**.

### Ways to access admin:
1. **Secret Logo Tap**: Tap the M Nas logo **5 times quickly** on any page
2. **Direct URL**: `/admin/login.php`
3. **Fingerprint/Face ID**: After logging in once, your biometric is registered for instant future logins

---

## 📱 WhatsApp Super Admin Notifications

Admin mobile: **07069036157** (+2347069036157)
- New bookings trigger a WhatsApp link in the admin dashboard
- One-click customer confirmation via WhatsApp

---

## ✅ Your Site URLs (after deploy)

| Page | URL |
|------|-----|
| Homepage | `https://your-app.vercel.app/` |
| Services | `https://your-app.vercel.app/services.html` |
| About | `https://your-app.vercel.app/about.html` |
| Contact | `https://your-app.vercel.app/contact.html` |
| Admin | `https://your-app.vercel.app/admin/login.php` _(hidden)_ |
