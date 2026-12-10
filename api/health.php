<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

header('X-Content-Type-Options: nosniff');
try {
    financeiq_db();
    financeiq_json([
        'service' => 'FinanceIQ API',
        'status' => 'ready',
        'version' => FINANCEIQ_VERSION,
        'database' => 'ready',
    ]);
} catch (Throwable $e) {
    error_log('FinanceIQ health check failed: ' . $e->getMessage());
    financeiq_json([
        'service' => 'FinanceIQ API',
        'status' => 'not_ready',
        'version' => FINANCEIQ_VERSION,
        'database' => 'unavailable',
    ], 503);
}
