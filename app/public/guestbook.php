<?php
require __DIR__ . '/../src/db.php';
page_start('Гостьова книга');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $author = trim((string)($_POST['author'] ?? ''));
    $body   = trim((string)($_POST['body'] ?? ''));

    $authorClean = preg_replace('/[\x00-\x1F\x7F]/u', '', $author);
    $bodyClean   = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $body);

    $authorLen = mb_strlen((string)$authorClean, 'UTF-8');
    $bodyLen   = mb_strlen((string)$bodyClean, 'UTF-8');

    if ($authorLen < 2 || $authorLen > 50 || $bodyLen < 1 || $bodyLen > 500) {
        echo '<p>Помилка валідації: ім’я має бути 2-50 символів, повідомлення 1-500 символів.</p>';
    } else {
        try {
            $st = $pdo->prepare('INSERT INTO messages (author, body) VALUES (?, ?)');
            $st->execute([$authorClean, $bodyClean]);
            header('Location: /guestbook.php', true, 303);
            exit;
        } catch (Throwable $e) {
            error_log('Guestbook insert error: ' . $e->getMessage());
            echo '<p>Не вдалося зберегти повідомлення.</p>';
        }
    }
}
?>
<form method="post">
  <?= csrf_field() ?>
  Ім'я: <input name="author" maxlength="50" required><br>
  <textarea name="body" rows="3" cols="40" maxlength="500" required></textarea><br>
  <button>Надіслати</button>
</form><hr>
<?php
try {
    $st = $pdo->query('SELECT author, body, created_at FROM messages ORDER BY id DESC');
    foreach ($st as $m) {
        $safeAuthor = h((string)$m['author']);
        $safeDate   = h((string)$m['created_at']);
        $safeBody   = nl2br(h((string)$m['body']), false);
        echo "<p><b>{$safeAuthor}</b> ({$safeDate}):<br>{$safeBody}</p>";
    }
} catch (Throwable $e) {
    error_log('Guestbook read error: ' . $e->getMessage());
    echo '<p>Не вдалося завантажити повідомлення.</p>';
}
page_end();