<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/moderation.php';

startSecureSession();
applySecurityHeaders();
requireAdminPage();

$errorMessage = null;
$successMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'تعذر التحقق من الطلب.';
    } else {
        $phrase = normalizeModerationText((string) ($_POST['phrase'] ?? ''));
        $length = function_exists('mb_strlen') ? mb_strlen($phrase, 'UTF-8') : strlen($phrase);

        if ($phrase === '' || $length < 2 || $length > 255) {
            $errorMessage = 'يجب أن يتراوح طول العبارة بين حرفين و255 حرفاً.';
        } else {
            try {
                $statement = databaseConnection()->prepare('INSERT INTO moderation_rules (phrase) VALUES (:phrase)');
                $statement->execute(['phrase' => $phrase]);
                $successMessage = 'تمت إضافة القاعدة بنجاح.';
            } catch (PDOException $exception) {
                if ((string) $exception->getCode() === '23000') {
                    $errorMessage = 'هذه العبارة موجودة بالفعل.';
                } else {
                    error_log('A moderation rule could not be stored.');
                    $errorMessage = 'تعذر حفظ القاعدة حالياً.';
                }
            } catch (Throwable $exception) {
                error_log('The moderation rule service is unavailable.');
                $errorMessage = 'الخدمة غير متاحة مؤقتاً.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة قواعد الإشراف</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <main class="container narrow">
        <h1>إدارة قواعد الإشراف</h1>
        <p class="intro">هذه الصفحة متاحة فقط لجلسة إدارة موثقة.</p>
        <?php if ($successMessage !== null): ?>
            <div class="success" role="status"><?= escapeHtml($successMessage) ?></div>
        <?php elseif ($errorMessage !== null): ?>
            <div class="error" role="alert"><?= escapeHtml($errorMessage) ?></div>
        <?php endif; ?>
        <form method="post" action="admin_add_phrase.php">
            <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
            <label for="phrase">العبارة المحظورة</label>
            <input type="text" id="phrase" name="phrase" required minlength="2" maxlength="255" autocomplete="off">
            <button type="submit">إضافة القاعدة</button>
        </form>
        <form class="logout-form" method="post" action="admin_logout.php">
            <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
            <button class="secondary" type="submit">تسجيل الخروج</button>
        </form>
        <p class="admin-link"><a href="index.php">فتح نموذج النشر</a></p>
    </main>
</body>
</html>
