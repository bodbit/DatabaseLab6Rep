<?php
require __DIR__ . '/../src/db.php';
page_start('Завантаження файлів');

$storageDir = '/var/lib/lab6_uploads';
if (!is_dir($storageDir)) {
    if (!@mkdir($storageDir, 0750, true) && !is_dir($storageDir)) {
        error_log('Не вдалося створити каталог завантажень: ' . $storageDir);
    }
}

$maxBytes = 1024 * 1024; // 1 МБ
$allowedMimeToExt = [
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
    'application/pdf' => 'pdf',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['f'])) {
    csrf_check();
    $file = $_FILES['f'];
    $errorCode = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    $tmpName = (string)($file['tmp_name'] ?? '');
    $size = (int)($file['size'] ?? 0);

    if ($errorCode !== UPLOAD_ERR_OK) {
        echo '<p>Помилка завантаження файлу (код ' . h((string)$errorCode) . ').</p>';
    } elseif ($tmpName === '' || !is_uploaded_file($tmpName)) {
        echo '<p>Некоректний тимчасовий файл завантаження.</p>';
    } elseif ($size <= 0 || $size > $maxBytes) {
        echo '<p>Розмір файлу має бути від 1 байта до 1 мегабайта.</p>';
    } else {
        $origName = (string)($file['name'] ?? '');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($tmpName);

        $extMatchesMime = ($mime === 'image/jpeg' && in_array($ext, ['jpg', 'jpeg'], true))
            || ($mime === 'image/png' && $ext === 'png')
            || ($mime === 'application/pdf' && $ext === 'pdf');

        $isValidImageType = true;
        if ($mime === 'image/png') {
            $imgInfo = @getimagesize($tmpName);
            $isValidImageType = is_array($imgInfo) && (($imgInfo[2] ?? null) === IMAGETYPE_PNG);
        } elseif ($mime === 'image/jpeg') {
            $imgInfo = @getimagesize($tmpName);
            $isValidImageType = is_array($imgInfo) && (($imgInfo[2] ?? null) === IMAGETYPE_JPEG);
        }

        if (!isset($allowedMimeToExt[$mime]) || !$extMatchesMime || !$isValidImageType) {
            echo '<p>Дозволено файли формату JPG, PNG або PDF.</p>';
        } elseif (!is_dir($storageDir) || !is_writable($storageDir)) {
            error_log('Каталог завантажень недоступний для запису: ' . $storageDir);
            echo '<p>Каталог для збереження файлів тимчасово недоступний.</p>';
        } else {
            $safeExt = $allowedMimeToExt[$mime];
            $safeName = bin2hex(random_bytes(16)) . '.' . $safeExt;
            $destPath = $storageDir . '/' . $safeName;

            if (move_uploaded_file($tmpName, $destPath)) {
                @chmod($destPath, 0640);
                echo '<p>Файл збережено поза публічним каталогом (успішно) під ім’ям: ' . h($safeName) . '</p>';
            } else {
                error_log('Не вдалося перемістити завантажений файл до ' . $destPath);
                echo '<p>Не вдалося зберегти файл.</p>';
            }
        }
    }
}
?>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="file" name="f" required>
  <button>Завантажити</button>
</form>
<?php page_end(); ?>