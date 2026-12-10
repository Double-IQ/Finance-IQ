<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
financeiq_api_bootstrap();
$user = financeiq_require_user();
financeiq_method('GET');
$stmt = financeiq_db()->prepare('SELECT id, name, category_type, color, is_system FROM categories WHERE user_id = ? ORDER BY category_type, name COLLATE NOCASE');
$stmt->execute([$user['id']]);
financeiq_json(['categories' => $stmt->fetchAll()]);
