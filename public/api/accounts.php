<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
financeiq_api_bootstrap();
$user = financeiq_require_user();
$db = financeiq_db();
$method = $_SERVER['REQUEST_METHOD'] ?? '';

if ($method === 'GET') {
    $stmt = $db->prepare("
        SELECT a.id, a.name, a.account_type, a.currency_code, a.opening_balance_minor,
               a.is_active, a.created_at,
               CASE WHEN a.account_type IN ('credit_card','loan')
                    THEN a.opening_balance_minor
                         + COALESCE(SUM(CASE WHEN t.transaction_type = 'expense' THEN t.amount_minor WHEN t.transaction_type = 'income' THEN -t.amount_minor ELSE 0 END), 0)
                    ELSE a.opening_balance_minor
                         + COALESCE(SUM(CASE WHEN t.transaction_type = 'income' THEN t.amount_minor WHEN t.transaction_type = 'expense' THEN -t.amount_minor ELSE 0 END), 0)
               END AS balance_minor
        FROM accounts a
        LEFT JOIN transactions t ON t.account_id = a.id AND t.user_id = a.user_id
        WHERE a.user_id = ?
        GROUP BY a.id
        ORDER BY a.is_active DESC, a.name COLLATE NOCASE
    ");
    $stmt->execute([$user['id']]);
    financeiq_json(['accounts' => $stmt->fetchAll()]);
}
if ($method === 'POST') {
    financeiq_require_csrf();
    $data = financeiq_request_data();
    $name = trim((string) ($data['name'] ?? ''));
    $type = (string) ($data['account_type'] ?? '');
    $allowed = ['cash','current','savings','credit_card','investment','loan','other'];
    if ($name === '' || strlen($name) > 80) financeiq_json(['error' => 'Account name must be between 1 and 80 characters.'], 422);
    if (!in_array($type, $allowed, true)) financeiq_json(['error' => 'Choose a valid account type.'], 422);
    try {
        $openingRaw = trim((string) ($data['opening_balance'] ?? '0'));
        $opening = in_array($openingRaw, ['', '0', '0.0', '0.00'], true) ? 0 : financeiq_amount_minor($openingRaw);
    } catch (InvalidArgumentException $e) {
        financeiq_json(['error' => $e->getMessage()], 422);
    }
    $stmt = $db->prepare('INSERT INTO accounts (user_id, name, account_type, opening_balance_minor) VALUES (?, ?, ?, ?)');
    $stmt->execute([$user['id'], $name, $type, $opening]);
    financeiq_json(['created' => true, 'account_id' => (int) $db->lastInsertId()], 201);
}
header('Allow: GET, POST');
financeiq_json(['error' => 'Method not allowed.'], 405);
