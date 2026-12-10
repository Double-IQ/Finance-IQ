<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
financeiq_api_bootstrap();
financeiq_method('GET');
$user = financeiq_current_user();
financeiq_json(['authenticated' => (bool) $user, 'user' => $user]);
