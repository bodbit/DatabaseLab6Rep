<?php
require __DIR__ . '/../src/db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $login = v_login((string)($_POST['login'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');

    if ($login !== null && $pass !== '') {
        try {
            $st = $pdo->prepare(
                'SELECT id, login, role, password_hash
                 FROM users
                 WHERE login = ?
                 LIMIT 1'
            );

            $st->execute([$login]);
            $row = $st->fetch(PDO::FETCH_ASSOC);

            if (
                $row &&
                is_string($row['password_hash'] ?? null) &&
                password_verify($pass, $row['password_hash'])
            ) {
                session_regenerate_id(true);

                $_SESSION['uid'] = (int)$row['id'];
                $_SESSION['login'] = (string)$row['login'];
                $_SESSION['role'] = (string)($row['role'] ?? 'user');

                $message = 'Вітаю, ' . h($_SESSION['login']) . '!';
            } else {
                $message = 'Невірний логін або пароль';
            }
        } catch (Throwable $e) {
            error_log('Login error: ' . $e->getMessage());
            $message = 'Невірний логін або пароль';
        }
    } else {
        $message = 'Невірний логін або пароль';
    }
}

page_start('Вхід');

if ($message !== '') {
    echo '<p>' . $message . '</p>';
}
?>

<form method="post">
    <?= csrf_field() ?>

    Логін:
    <input name="login" maxlength="30" required>

    Пароль:
    <input name="password" type="password" required>

    <button>Увійти</button>
</form>

<?php page_end(); ?>