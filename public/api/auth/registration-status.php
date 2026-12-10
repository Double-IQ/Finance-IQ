<?php
declare(strict_types=1);
require_once dirname(__DIR__, 3) . '/app/bootstrap.php';
financeiq_api_bootstrap();
financeiq_method('GET');
financeiq_json(['enabled' => getenv('FINANCEIQ_ALLOW_REGISTRATION') === '1']);
