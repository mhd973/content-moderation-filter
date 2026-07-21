<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/moderation.php';

startSecureSession();
applySecurityHeaders('application/json; charset=UTF-8');
requireAdminApi();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    jsonResponse(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}

$csrfHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
if (!verifyCsrfToken(is_string($csrfHeader) ? $csrfHeader : ($_POST['csrf_token'] ?? null))) {
    jsonResponse(['status' => 'error', 'message' => 'Invalid CSRF token.'], 403);
}

$phrase = normalizeModerationText((string) ($_POST['phrase'] ?? ''));
$length = function_exists('mb_strlen') ? mb_strlen($phrase, 'UTF-8') : strlen($phrase);
if ($phrase === '' || $length < 2 || $length > 255) {
    jsonResponse(['status' => 'error', 'message' => 'The phrase length is invalid.'], 422);
}

try {
    $statement = databaseConnection()->prepare('INSERT INTO moderation_rules (phrase) VALUES (:phrase)');
    $statement->execute(['phrase' => $phrase]);
    jsonResponse(['status' => 'success', 'message' => 'The moderation rule was added.'], 201);
} catch (PDOException $exception) {
    if ((string) $exception->getCode() === '23000') {
        jsonResponse(['status' => 'error', 'message' => 'The moderation rule already exists.'], 409);
    }
    error_log('The moderation rule API could not store a rule.');
    jsonResponse(['status' => 'error', 'message' => 'The moderation service is temporarily unavailable.'], 503);
} catch (Throwable $exception) {
    error_log('The moderation rule API failed.');
    jsonResponse(['status' => 'error', 'message' => 'The moderation service is temporarily unavailable.'], 503);
}
