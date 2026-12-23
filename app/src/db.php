<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');

if (!headers_sent()) {
    header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'");
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
}

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    getenv('DB_HOST') ?: 'db',
    getenv('DB_PORT') ?: '3306',
    getenv('DB_NAME') ?: 'secdemo'
);
$user = getenv('DB_USER') ?: 'app_user';
$pass = getenv('DB_PASS') ?: '';

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Внутрішня помилка сервера.');
}

function h(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string {
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('CSRF');
    }
}

function v_login(string $s): ?string {
    return preg_match('/^[A-Za-z0-9_]{3,30}$/', $s) ? $s : null;
}

function v_amount($v): ?string {
    return (is_string($v) && preg_match('/^\d{1,6}(\.\d{1,2})?$/', $v) && (float)$v > 0) ? $v : null;
}

function page_start(string $title): void {
    $t = h($title);
    echo "<!doctype html><html lang='uk'><head><meta charset='utf-8'><title>{$t}</title></head><body>";
    echo "<h1>{$t}</h1><p><a href='/'>Головна</a> | <a href='/login.php'>Вхід</a> | "
       . "<a href='/search.php'>Пошук студентів</a> | <a href='/guestbook.php'>Гостьова книга</a> | "
       . "<a href='/profile.php'>Профіль</a> | <a href='/transfer.php'>Переказ</a> | <a href='/upload.php'>Файли</a></p><hr>";
}

function page_end(): void {
    echo '</body></html>';
}