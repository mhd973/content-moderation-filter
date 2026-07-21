<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

startSecureSession();
$failures = [];
$token = csrfToken();
if ($token === '' || !verifyCsrfToken($token)) {
    $failures[] = 'valid CSRF token was rejected';
}
if (verifyCsrfToken('invalid-token')) {
    $failures[] = 'invalid CSRF token was accepted';
}

$_SESSION['is_admin'] = true;
$_SESSION['admin_last_activity'] = time();
putenv('ADMIN_SESSION_TTL=1800');
if (!isAdminAuthenticated()) {
    $failures[] = 'active administrator session was rejected';
}

$_SESSION['is_admin'] = true;
$_SESSION['admin_last_activity'] = time() - 120;
putenv('ADMIN_SESSION_TTL=60');
if (isAdminAuthenticated()) {
    $failures[] = 'expired administrator session was accepted';
}

$escaped = escapeHtml('<script>alert("x")</script>');
if (str_contains($escaped, '<script>')) {
    $failures[] = 'HTML escaping did not neutralize script markup';
}

if ($failures !== []) {
    fwrite(STDERR, implode(PHP_EOL, $failures) . PHP_EOL);
    exit(1);
}

echo 'Security helper tests passed: 5' . PHP_EOL;
