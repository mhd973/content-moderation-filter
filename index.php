<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/moderation.php';

startSecureSession();
applySecurityHeaders();

$errorMessage = null;
$successMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'تعذر التحقق من الطلب. يرجى تحديث الصفحة والمحاولة مرة أخرى.';
    } else {
        $title = trim((string) ($_POST['title'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));
        $titleLength = function_exists('mb_strlen') ? mb_strlen($title, 'UTF-8') : strlen($title);
        $contentLength = function_exists('mb_strlen') ? mb_strlen($content, 'UTF-8') : strlen($content);

        if ($title === '' || $content === '') {
            $errorMessage = 'العنوان والمحتوى مطلوبان.';
        } elseif ($titleLength > 255 || $contentLength > 5000) {
            $errorMessage = 'تجاوز النص الحد الأقصى المسموح.';
        } elseif (isset($_SESSION['last_post_at']) && (time() - (int) $_SESSION['last_post_at']) < 2) {
            $errorMessage = 'يرجى الانتظار قليلاً قبل إرسال منشور آخر.';
        } else {
            try {
                $pdo = databaseConnection();
                $phrases = $pdo->query('SELECT phrase FROM moderation_rules ORDER BY phrase')->fetchAll(PDO::FETCH_COLUMN);

                if ($phrases === []) {
                    $errorMessage = 'قائمة قواعد الإشراف غير مهيأة بعد.';
                } elseif (containsBlockedPhrase($title, $phrases) || containsBlockedPhrase($content, $phrases)) {
                    $errorMessage = 'تم الكشف عن محتوى غير ملائم. يرجى مراجعة النص.';
                } else {
                    $statement = $pdo->prepare(
                        'INSERT INTO posts (title, content, created_at) VALUES (:title, :content, CURRENT_TIMESTAMP)'
                    );
                    $statement->execute(['title' => $title, 'content' => $content]);
                    $_SESSION['last_post_at'] = time();
                    $successMessage = 'تم نشر المنشور بنجاح.';
                }
            } catch (Throwable $exception) {
                error_log('Moderation submission failed.');
                $errorMessage = 'الخدمة غير متاحة مؤقتاً. يرجى المحاولة لاحقاً.';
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
    <title>مرشح المحتوى</title>
    <link rel="stylesheet" href="styles.css">
    <script src="filter.js" defer></script>
</head>
<body>
    <main class="container">
        <h1>مرشح المحتوى</h1>
        <p class="intro">نموذج أولي يراجع النص على الخادم قبل حفظه. التنبيه الفوري في المتصفح للمساعدة فقط.</p>

        <?php if ($successMessage !== null): ?>
            <div class="success" role="status"><?= escapeHtml($successMessage) ?></div>
        <?php elseif ($errorMessage !== null): ?>
            <div class="error" role="alert"><?= escapeHtml($errorMessage) ?></div>
        <?php endif; ?>

        <form id="articleForm" action="index.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">

            <label for="title">عنوان المنشور</label>
            <input type="text" id="title" name="title" required maxlength="255" autocomplete="off">
            <div id="titleWarningBox" class="warning" role="status" hidden></div>

            <label for="content">محتوى المنشور</label>
            <textarea id="content" name="content" rows="7" required maxlength="5000"></textarea>
            <div id="contentWarningBox" class="warning" role="status" hidden></div>

            <button type="submit">إرسال للمراجعة</button>
        </form>

        <p class="admin-link"><a href="admin_login.php">إدارة قواعد الإشراف</a></p>
    </main>
</body>
</html>
