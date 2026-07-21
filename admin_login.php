<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

startSecureSession();
applySecurityHeaders();

if (isAdminAuthenticated()) {
    header('Location: admin_add_phrase.php');
    exit;
}

$errorMessage = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'تعذر التحقق من الطلب.';
    } else {
        $configuredUsername = getenv('MODERATION_ADMIN_USERNAME');
        $configuredHash = getenv('MODERATION_ADMIN_PASSWORD_HASH');
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $configurationReady = is_string($configuredUsername)
            && $configuredUsername !== ''
            && is_string($configuredHash)
            && $configuredHash !== ''
            && strpos($configuredHash, 'replace-with-') !== 0;

        if ($configurationReady
            && hash_equals($configuredUsername, $username)
            && password_verify($password, $configuredHash)) {
            session_regenerate_id(true);
            $_SESSION['is_admin'] = true;
            $_SESSION['admin_username'] = $configuredUsername;
            $_SESSION['admin_last_activity'] = time();
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: admin_add_phrase.php');
            exit;
        }

        usleep(250000);
        $errorMessage = 'بيانات الدخول غير صحيحة أو لم يتم إعداد حساب الإدارة.';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>دخول الإدارة</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <main class="container narrow">
        <h1>دخول الإدارة</h1>
        <?php if ($errorMessage !== null): ?>
            <div class="error" role="alert"><?= escapeHtml($errorMessage) ?></div>
        <?php endif; ?>
        <form method="post" action="admin_login.php">
            <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
            <label for="username">اسم المستخدم</label>
            <input type="text" id="username" name="username" required autocomplete="username">
            <label for="password">كلمة المرور</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
            <button type="submit">دخول</button>
        </form>
        <p class="admin-link"><a href="index.php">العودة إلى نموذج النشر</a></p>
    </main>
</body>
</html>
