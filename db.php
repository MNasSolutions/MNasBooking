<?php
// Database configuration with environment variable support
$servername = getenv('DB_HOST') ?: "localhost";
$username   = getenv('DB_USER') ?: "root";
$password   = getenv('DB_PASS') ?: "";
$dbname     = getenv('DB_NAME') ?: "company_booking";
$port       = getenv('DB_PORT') ? intval(getenv('DB_PORT')) : null;

// Suppress raw fatal warnings and handle connection cleanly
mysqli_report(MYSQLI_REPORT_OFF);

// Attempt primary connection
if ($port) {
    $conn = @new mysqli($servername, $username, $password, $dbname, $port);
} else {
    $conn = @new mysqli($servername, $username, $password, $dbname);
    // If default port failed on local machine, test port 3308 (frequent on WampServer MariaDB)
    if ($conn->connect_errno && $conn->connect_errno != 1049 && ($servername === 'localhost' || $servername === '127.0.0.1')) {
        $conn_alt = @new mysqli($servername, $username, $password, $dbname, 3308);
        if (!$conn_alt->connect_errno || $conn_alt->connect_errno == 1049) {
            $conn = $conn_alt;
            $port = 3308;
        }
    }
}

// If database does not exist yet (error 1049), auto-create it
if ($conn->connect_errno == 1049) {
    if ($port) {
        $conn = @new mysqli($servername, $username, $password, "", $port);
    } else {
        $conn = @new mysqli($servername, $username, $password);
    }

    if ($conn && !$conn->connect_error) {
        $conn->query("CREATE DATABASE IF NOT EXISTS `" . $conn->real_escape_string($dbname) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $conn->select_db($dbname);
    }
}

// Auto-initialize required tables and initial seed data if connected
if ($conn && !$conn->connect_error) {
    // 1. site_content table
    $conn->query("CREATE TABLE IF NOT EXISTS site_content (
        id INT AUTO_INCREMENT PRIMARY KEY,
        content_key VARCHAR(100) UNIQUE NOT NULL,
        content_value TEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Seed comprehensive defaults for site_content
    $defaults = [
        'hero_title'       => 'Expert Solutions for Your Digital World',
        'hero_desc'        => 'From micro-soldering and motherboard repair to enterprise IT infrastructure, we deliver the precision expertise you need to succeed.',
        'hero_badge'       => 'Premier Technical & Engineering Services',
        'services_title'   => 'Our Core Services',
        'services_p'       => 'Specialized high-grade technical solutions engineered for individuals, creators, and modern businesses.',
        'company_phone'    => '+234 706 903 6157',
        'company_whatsapp' => '07069036157',
        'company_email1'   => 'mnassolutions007@gmail.com',
        'company_email2'   => 'mnassolutions@gmail.com',
        'company_email3'   => 'send2muhammadsaadahmad@gmail.com',
        'company_address'  => "Na'ibawa, Layin Masallaci Yar'Akwaa NO 366, Kano State, Nigeria",
        'business_hours'   => 'Mon - Sat: 8:00 AM - 6:00 PM | Sunday: Emergency Support Only',
        'stat_devices'     => '1,200+',
        'stat_rate'        => '99.4%',
        'stat_years'       => '6+',
        'stat_support'     => '24/7',
        'footer_about'     => 'Your trusted partner for modern technical solutions, certified hardware diagnostics, electronics repair, and enterprise IT consulting.',
        'booking_services' => 'Electronics Repair,Technical Support & OS Diagnostics,Network Infrastructure,Cloud Migration,Cyber Security & Malware Removal,Data Recovery,General Technical Consultation'
    ];

    foreach ($defaults as $key => $val) {
        $k_esc = $conn->real_escape_string($key);
        $v_esc = $conn->real_escape_string($val);
        $conn->query("INSERT IGNORE INTO site_content (content_key, content_value) VALUES ('$k_esc', '$v_esc')");
    }

    // 2. site_services table (for complete services management)
    $conn->query("CREATE TABLE IF NOT EXISTS site_services (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        icon VARCHAR(50) DEFAULT 'fas fa-microchip',
        description TEXT NOT NULL,
        features TEXT,
        in_booking TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Seed default services if table is empty
    $check_services = $conn->query("SELECT id FROM site_services LIMIT 1");
    if ($check_services && $check_services->num_rows === 0) {
        $initial_services = [
            ['Electronics Repair', 'fas fa-microchip', 'Advanced board-level diagnostics, component replacement, and repair for laptops, phones, and hardware.', 'Chip-level micro-soldering|Display & power IC fixes|Genuine replacement parts', 1],
            ['Technical Support', 'fas fa-headset', 'Rapid response troubleshooting for operating systems, corrupted data, malware removal, and driver conflicts.', 'Windows & macOS support|Data backup & recovery|Remote & on-site assistance', 1],
            ['Network & Infrastructure', 'fas fa-network-wired', 'Enterprise WiFi setup, secure router configurations, firewall installations, and structured cabling.', 'Mesh WiFi deployment|VPN & secure tunneling|Zero-downtime maintenance', 1],
            ['Cloud Migration', 'fas fa-cloud', 'Transition legacy workflows into robust cloud environments with zero data loss.', 'Google Workspace & MS 365|AWS & Azure setup|Automated off-site backups', 1],
            ['Data Recovery', 'fas fa-database', 'Specialized recovery protocols for corrupted SSDs, dropped hard drives, formatted partitions, and RAID arrays.', 'Logical & physical sector recovery|Formatted drive retrieval|Confidentiality guaranteed', 1],
            ['Cyber Security & Audits', 'fas fa-shield-alt', 'Proactive vulnerability assessments, malware remediation, and security hardening.', 'Ransomware neutralization|Security posture audits|Endpoint MFA enforcement', 1]
        ];

        $srv_stmt = $conn->prepare("INSERT INTO site_services (name, icon, description, features, in_booking) VALUES (?, ?, ?, ?, ?)");
        if ($srv_stmt) {
            foreach ($initial_services as $s) {
                $srv_stmt->bind_param("ssssi", $s[0], $s[1], $s[2], $s[3], $s[4]);
                $srv_stmt->execute();
            }
            $srv_stmt->close();
        }
    }

    // 3. bookings table
    $conn->query("CREATE TABLE IF NOT EXISTS bookings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL,
        phone VARCHAR(50) NOT NULL,
        service VARCHAR(100) NOT NULL,
        booking_date DATE NOT NULL,
        booking_time TIME NOT NULL,
        status VARCHAR(50) DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // 4. contact_messages table
    $conn->query("CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL,
        subject VARCHAR(255),
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // 5. admin_users table
    $conn->query("CREATE TABLE IF NOT EXISTS admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(255) NOT NULL UNIQUE,
        email VARCHAR(255) NULL,
        password VARCHAR(255) NOT NULL,
        role VARCHAR(50) DEFAULT 'admin',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Check if admin user exists, otherwise create default admins
    $admin_check = $conn->query("SELECT id FROM admin_users LIMIT 1");
    if ($admin_check && $admin_check->num_rows === 0) {
        $p1 = password_hash("mmm111sss222@", PASSWORD_DEFAULT);
        $p2 = password_hash("admin123", PASSWORD_DEFAULT);
        $stmt_seed = $conn->prepare("INSERT INTO admin_users (username, email, password, role) VALUES (?, ?, ?, ?)");
        if ($stmt_seed) {
            $u1 = "mnassolutions007@gmail.com";
            $r1 = "super_admin";
            $stmt_seed->bind_param("ssss", $u1, $u1, $p1, $r1);
            $stmt_seed->execute();

            $u2 = "admin";
            $e2 = "admin@mnassolutions.com";
            $r2 = "Super Admin";
            $stmt_seed->bind_param("ssss", $u2, $e2, $p2, $r2);
            $stmt_seed->execute();
            $stmt_seed->close();
        }
    }
}
?>