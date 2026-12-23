<?php
require __DIR__ . '/../src/db.php';
page_start('Пошук студентів');

$rawQ = (string)($_GET['q'] ?? '');
$q = trim($rawQ);
?>
<form method="get">
  <input name="q" maxlength="50" value="<?= h($q) ?>">
  <button>Шукати</button>
</form>
<?php
if ($q !== '') {
    if (!preg_match('/^[\p{L}\p{N} \-]{1,50}$/u', $q)) {
        echo '<p>Некоректний пошуковий запит (дозволено літери/цифри/пробіл/дефіс до 50 символів).</p>';
    } else {
        echo '<p>Результати для: ' . h($q) . '</p>';
        try {
            $escaped = addcslashes($q, '%_\\');
            $st = $pdo->prepare('SELECT id, full_name, group_name, email FROM students WHERE full_name LIKE ? ESCAPE "\\\\"');
            $st->execute(['%' . $escaped . '%']);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);

            echo '<table border="1"><tr><th>ID</th><th>ПІБ</th><th>Група</th><th>Email</th></tr>';
            foreach ($rows as $r) {
                echo '<tr>'
                   . '<td>' . h((string)$r['id']) . '</td>'
                   . '<td>' . h((string)$r['full_name']) . '</td>'
                   . '<td>' . h((string)$r['group_name']) . '</td>'
                   . '<td>' . h((string)$r['email']) . '</td>'
                   . '</tr>';
            }
            echo '</table>';
        } catch (Throwable $e) {
            error_log('Search error: ' . $e->getMessage());
            echo '<p>Помилка під час пошуку.</p>';
        }
    }
}
page_end();