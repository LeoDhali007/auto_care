<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found. Run this setup tool from the command line.\n");
}

function prompt(string $label): string
{
    fwrite(STDOUT, $label);
    return trim((string)fgets(STDIN));
}

function prompt_hidden(string $label): string
{
    if (PHP_OS_FAMILY === 'Windows') {
        $systemRoot = getenv('SystemRoot') ?: 'C:\\Windows';
        $powershell = $systemRoot . '\\System32\\WindowsPowerShell\\v1.0\\powershell.exe';
        $script = '$secure = Read-Host -Prompt ' . "'" . addslashes(rtrim($label, ': ')) . "'" . ' -AsSecureString; '
            . '$ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure); '
            . 'try { [Console]::Out.Write([Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr)) } '
            . 'finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr) }';
        $pipes = [];
        $process = @proc_open([$powershell, '-NoProfile', '-Command', $script], [
            0 => ['file', 'php://stdin', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes);
        if (is_resource($process)) {
            $password = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $errorOutput = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $exitCode = proc_close($process);
            if ($exitCode === 0 && $password !== false) {
                return rtrim($password, "\r\n");
            }
            fwrite(STDERR, "Could not read a hidden password with PowerShell. " . trim((string)$errorOutput) . "\n");
        }
        exit(1);
    }

    fwrite(STDOUT, $label);
    if (function_exists('shell_exec')) {
        shell_exec('stty -echo 2>/dev/null');
    }
    try {
        $password = rtrim((string)fgets(STDIN), "\r\n");
    } finally {
        if (function_exists('shell_exec')) {
            shell_exec('stty echo 2>/dev/null');
        }
        fwrite(STDOUT, "\n");
    }
    return $password;
}

$email = strtolower(prompt('Admin email: '));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    fwrite(STDERR, "Enter a valid email address (maximum 190 characters).\n");
    exit(1);
}

$password = prompt_hidden('Admin password: ');
$confirmation = prompt_hidden('Confirm password: ');
if ($password !== $confirmation) {
    unset($password, $confirmation);
    fwrite(STDERR, "The passwords do not match. No changes were made.\n");
    exit(1);
}
if (strlen($password) < 12 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
    unset($password, $confirmation);
    fwrite(STDERR, "Use at least 12 characters, including at least one letter and one number. No changes were made.\n");
    exit(1);
}
unset($confirmation);

$host = getenv('AUTOCARE_DB_HOST') ?: '127.0.0.1';
$database = getenv('AUTOCARE_DB_NAME') ?: 'autocare_pro';
$dbUser = getenv('AUTOCARE_DB_USER') ?: 'root';
$dbPassword = getenv('AUTOCARE_DB_PASS') ?: '';

try {
    $port = getenv('AUTOCARE_DB_PORT') ?: '3306';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $ca = getenv('AUTOCARE_DB_SSL_CA') ?: '';
    if ($ca !== '') {
        $options[class_exists('Pdo\\Mysql') ? \Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA] = $ca;
    }
    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4", $dbUser, $dbPassword, $options);
    $hash = password_hash($password, PASSWORD_DEFAULT);
    unset($password);

    $statement = $pdo->prepare(
        'INSERT INTO admins (id, email, password_hash) VALUES (1, :email, :password_hash) '
        . 'ON DUPLICATE KEY UPDATE email = VALUES(email), password_hash = VALUES(password_hash)'
    );
    $statement->execute(['email' => $email, 'password_hash' => $hash]);
    unset($hash);
    fwrite(STDOUT, "Admin account (id 1) created or updated successfully. The password is stored as a hash.\n");
} catch (Throwable $exception) {
    unset($password, $hash);
    fwrite(STDERR, "Could not create or update the admin account. Check the database settings and confirm the schema has been imported.\n");
    exit(1);
}
