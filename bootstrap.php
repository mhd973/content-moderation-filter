<?php
declare(strict_types=1);

function environmentFlag(string $name, bool $default = false): bool
{
    $value = getenv($name);
    if ($value === false) {
        return $default;
    }

    return filter_var($value, FILTER_VALIDATE_BOOLEAN);
}

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'httponly' => true,
        'secure' => environmentFlag('SESSION_COOKIE_SECURE'),
        'samesite' => 'Strict',
        'path' => '/',
    ]);
    session_start();
}

function applySecurityHeaders(string $contentType = 'text/html; charset=UTF-8'): void
{
    header('Content-Type: ' . $contentType);
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
}

function csrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    startSecureSession();

    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals((string) $_SESSION['csrf_token'], $token);
}

function isAdminAuthenticated(): bool
{
    startSecureSession();
    $ttl = filter_var(getenv('ADMIN_SESSION_TTL') ?: '1800', FILTER_VALIDATE_INT);
    $lastActivity = (int) ($_SESSION['admin_last_activity'] ?? 0);

    if (empty($_SESSION['is_admin']) || $ttl < 60 || $lastActivity < (time() - $ttl)) {
        unset($_SESSION['is_admin'], $_SESSION['admin_username'], $_SESSION['admin_last_activity']);
        return false;
    }

    $_SESSION['admin_last_activity'] = time();
    return true;
}

function requireAdminPage(): void
{
    if (!isAdminAuthenticated()) {
        header('Location: admin_login.php');
        exit;
    }
}

function jsonResponse(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function requireAdminApi(): void
{
    if (!isAdminAuthenticated()) {
        jsonResponse(['status' => 'error', 'message' => 'Authentication is required.'], 401);
    }
}

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
