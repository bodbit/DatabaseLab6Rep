<?php
require __DIR__ . '/../src/db.php';
page_start('Навчальний захищений застосунок');
echo isset($_SESSION['login']) ? 'Ви увійшли як ' . h($_SESSION['login']) : 'Ви не авторизовані';
echo '<p>Лабораторна робота № 6. Виправлення загроз.</p>';
page_end();