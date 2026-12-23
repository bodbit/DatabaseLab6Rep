<?php
require __DIR__ . '/../src/db.php';
page_start('Профіль');

if (!isset($_SESSION['uid'])) {
    echo 'Спершу увійдіть.';
    page_end();
    exit;
}

$currentUid = (int)$_SESSION['uid'];
$isAdmin    = (($_SESSION['role'] ?? 'user') === 'admin');
$targetId   = $currentUid;

if (isset($_GET['id']) && $_GET['id'] !== '') {
    if (!preg_match('/^\d+$/', (string)$_GET['id'])) {
        http_response_code(400);
        echo 'Некоректний ідентифікатор профілю.';
        page_end();
        exit;
    }
    $requestedId = (int)$_GET['id'];
    if ($requestedId !== $currentUid && !$isAdmin) {
        http_response_code(403);
        echo 'Доступ заборонено: перегляд чужого профілю дозволено лише адміністратору!';
        page_end();
        exit;
    }
    $targetId = $requestedId;
}

try {
    $st = $pdo->prepare('SELECT login, email, secret_note, balance FROM users WHERE id = ? LIMIT 1');
    $st->execute([$targetId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        echo '<p>'
           . 'Логін: ' . h((string)$row['login']) . '<br>'
           . 'Email: ' . h((string)$row['email']) . '<br>'
           . 'Баланс: ' . h((string)$row['balance']) . '<br>'
           . 'Нотатка: ' . h((string)$row['secret_note'])
           . '</p>';
    } else {
        echo 'Не знайдено';
    }
} catch (Throwable $e) {
    error_log('Profile error: ' . $e->getMessage());
    echo 'Помилка завантаження профілю.';
}
page_end();