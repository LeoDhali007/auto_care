<?php
declare(strict_types=1);

// Keep this file outside the public document root. Use environment variables in production.
const APP_NAME = 'AutoCare Pro';
const GARAGE_NAME = 'AutoCare Pro Service Centre';
const GARAGE_ADDRESS = 'Fortune Township, 49/2, Jessore Rd, Kazipara, East, Barasat, Kolkata, West Bengal 700125';
const GARAGE_PHONE = '+91 76997 26746';
const GARAGE_EMAIL = 'autocareproservice004@gmail.com';
const GARAGE_MAPS_URL = 'https://www.google.com/maps/search/?api=1&query=Fortune+Township%2C+49%2F2%2C+Jessore+Rd%2C+Kazipara%2C+Barasat%2C+Kolkata%2C+West+Bengal+700125';
// XAMPP project-folder URL: http://localhost:8080/Auto.Care.Pro/public/
// Clear this only when Apache's document root points directly to the public/ folder.
// On Vercel (flagged by api/index.php) the site is served from the domain root.
define('BASE_PATH', getenv('AUTOCARE_ON_VERCEL') ? '' : '/Auto.Care.Pro/public');

date_default_timezone_set('Asia/Kolkata');
if (session_status() !== PHP_SESSION_ACTIVE) {
    // Apache commonly sets HTTPS to the literal string "off" for local HTTP.
    // Treat only an enabled HTTPS value as secure, or browsers will drop the
    // session cookie on the project's usual http://localhost URL.
    $httpsEnabled = isset($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== ''
        && strtolower((string)$_SERVER['HTTPS']) !== 'off';
    session_set_cookie_params(['httponly' => true, 'secure' => $httpsEnabled, 'samesite' => 'Lax']);
    // Serverless instances do not share files, so sessions are kept in MySQL there.
    if (getenv('AUTOCARE_ON_VERCEL')) {
        require_once __DIR__ . '/db_session.php';
        session_set_save_handler(new DbSessionHandler(), true);
    }
    session_start();
}

function env_value(string $name, string $fallback = ''): string {
    $value = getenv($name);
    return $value === false ? $fallback : $value;
}

function db(): PDO {
    static $pdo = null;
    return $pdo ??= db_connect();
}

function db_connect(): PDO {
    $host = env_value('AUTOCARE_DB_HOST', '127.0.0.1');
    $name = env_value('AUTOCARE_DB_NAME', 'autocare_pro');
    $user = env_value('AUTOCARE_DB_USER', 'root');
    $pass = env_value('AUTOCARE_DB_PASS', '');
    $port = env_value('AUTOCARE_DB_PORT', '3306');
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
    ];
    // Most hosted MySQL services require TLS: set this to a CA certificate file.
    $ca = env_value('AUTOCARE_DB_SSL_CA');
    if ($ca !== '') {
        if ($ca[0] !== '/') $ca = dirname(__DIR__, 2) . '/' . $ca;
        $options[class_exists('Pdo\\Mysql') ? \Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA] = $ca;
    }
    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4", $user, $pass, $options);
    // Hosted databases usually run in UTC; keep timestamps in India time.
    $pdo->exec("SET time_zone = '+05:30'");
    return $pdo;
}

function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return BASE_PATH . '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(419); exit('Your form expired. Please go back and try again.');
    }
}
function valid_date(string $date): bool {
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_customer(): array { $u = current_user(); if (!$u || $u['role'] !== 'customer') redirect('login.php'); return $u; }
function require_admin(): array { $u = current_user(); if (!$u || $u['role'] !== 'admin') redirect('admin/login.php'); return $u; }
function flash(string $message): void { $_SESSION['flash'] = $message; }
function take_flash(): ?string { $message = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $message; }

require_once dirname(__DIR__) . '/functions/booking_notifications.php';
