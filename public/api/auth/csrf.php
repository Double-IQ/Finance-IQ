<?php
declare(strict_types=1);
require_once dirname(__DIR__, 3) . '/app/bootstrap.php';
financeiq_api_bootstrap();
financeiq_method('GET');
financeiq_json(['csrf_token' => financeiq_csrf_token()]);
