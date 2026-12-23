<?php
require __DIR__ . '/../src/db.php';
page_start('Переказ коштів');

if (!isset($_SESSION['uid'])) {
    echo 'Спершу увійдіть.';
    page_end();
    exit;
}

$senderId = (int)$_SESSION['uid'];

function has_enough_funds(string $balance, string $amount): bool
{
    if (function_exists('bccomp')) {
        return bccomp($balance, $amount, 2) >= 0;
    }
    return round((float)$balance, 2) >= round((float)$amount, 2);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $toRaw     = trim((string)($_POST['to'] ?? ''));
    $amountRaw = $_POST['amount'] ?? '';
    $amountVal = v_amount($amountRaw);

    if (!preg_match('/^\d+$/', $toRaw) || $amountVal === null) {
        echo '<p>Некоректний отримувач чи сума (допустиме додатне число до двох знаків після коми).</p>';
    } else {
        $toId = (int)$toRaw;
        $amountStr = number_format((float)$amountVal, 2, '.', '');

        if ($toId <= 0 || $toId === $senderId) {
            echo '<p>Неприпустимий отримувач переказу.</p>';
        } else {
            try {
                $pdo->beginTransaction();

                $ids = [$senderId, $toId];
                sort($ids, SORT_NUMERIC);

                $stLock = $pdo->prepare('SELECT id, balance FROM users WHERE id IN (?, ?) ORDER BY id ASC FOR UPDATE');
                $stLock->execute([$ids[0], $ids[1]]);
                $locked = [];
                while ($r = $stLock->fetch(PDO::FETCH_ASSOC)) {
                    $locked[(int)$r['id']] = (string)$r['balance'];
                }

                if (!isset($locked[$senderId], $locked[$toId])) {
                    $pdo->rollBack();
                    echo '<p>Користувача не знайдено.</p>';
                } elseif (!has_enough_funds($locked[$senderId], $amountStr)) {
                    $pdo->rollBack();
                    echo '<p>Недостатньо коштів.</p>';
                } else {
                    $stDebit = $pdo->prepare('UPDATE users SET balance = ROUND(balance - ?, 2) WHERE id = ?');
                    $stDebit->execute([$amountStr, $senderId]);

                    $stCredit = $pdo->prepare('UPDATE users SET balance = ROUND(balance + ?, 2) WHERE id = ?');
                    $stCredit->execute([$amountStr, $toId]);

                    $pdo->commit();
                    echo '<p>Переказано ' . h($amountStr) . ' користувачу #' . h((string)$toId) . '</p>';
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Transfer error: ' . $e->getMessage());
                echo '<p>Помилка виконання переказу.</p>';
            }
        }
    }
}

try {
    $stBal = $pdo->prepare('SELECT balance FROM users WHERE id = ? LIMIT 1');
    $stBal->execute([$senderId]);
    $bal = $stBal->fetchColumn();
    echo '<p>Ваш баланс: ' . h((string)$bal) . '</p>';
} catch (Throwable $e) {
    error_log('Balance read error: ' . $e->getMessage());
    echo '<p>Не вдалося отримати баланс.</p>';
}
?>
<form method="post">
  <?= csrf_field() ?>
  Кому (ID): <input name="to" required>
  Сума: <input name="amount" required>
  <button>Надіслати</button>
</form>
<?php page_end(); ?>