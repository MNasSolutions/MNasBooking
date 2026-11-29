<?php
/**
 * Shared HTML <head> for all admin pages.
 * Usage: include '_head.php'; — set $page_title before including.
 */
$page_title = $page_title ?? 'Admin — M Nas Solutions';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($page_title); ?></title>
<link rel="manifest" href="admin_manifest.json">
<link rel="stylesheet" href="admin_style.css">
<link rel="icon" type="image/png" href="../logo.png">
<link rel="apple-touch-icon" href="../logo.png">
<meta name="theme-color" content="#4F46E5">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
