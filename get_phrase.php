<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/db_connect.php';

applySecurityHeaders('application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    jsonResponse(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}

try {
    $phrases = databaseConnection()
        ->query('SELECT phrase FROM moderation_rules ORDER BY phrase')
        ->fetchAll(PDO::FETCH_COLUMN);
    jsonResponse(['status' => 'success', 'data' => array_values($phrases)]);
} catch (Throwable $exception) {
    error_log('Moderation rules could not be loaded.');
    jsonResponse(['status' => 'error', 'message' => 'The moderation service is temporarily unavailable.'], 503);
}
