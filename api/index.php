<?php
// Single entry point for Vercel: sends each URL to the matching file in public/.
putenv('AUTOCARE_ON_VERCEL=1');
ini_set('display_errors', '0');
$_SERVER['HTTPS'] = 'on';
ob_start();

$path = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');

if ($path === 'assets/css/style.css') {
    header('Content-Type: text/css; charset=utf-8');
    readfile(__DIR__ . '/../public/assets/css/style.css');
    exit;
}

if ($path === '' || $path === 'admin' || $path === 'customer') {
    $path = ltrim($path . '/index.php', '/');
}

// Only these pages are reachable; everything else is a 404.
$pages = [
    'index.php', 'login.php', 'logout.php', 'register.php',
    'admin/index.php', 'admin/bookings.php', 'admin/customers.php', 'admin/login.php', 'admin/services.php',
    'customer/index.php', 'customer/book.php', 'customer/vehicles.php',
];
if (!in_array($path, $pages, true)) {
    http_response_code(404);
    exit('Page not found');
}

$_SERVER['SCRIPT_NAME'] = '/' . $path;
require __DIR__ . '/../public/' . $path;
