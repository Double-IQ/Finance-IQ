<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
financeiq_api_bootstrap();
$user = financeiq_require_user();
$db = financeiq_db();
$method = $_SERVER['REQUEST_METHOD'] ?? '';

if ($method === 'GET') {
    $limit = filter_var($_GET['limit'] ?? 50, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
    $offset = filter_var($_GET['offset'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
    if ($limit === false || $offset === false) financeiq_json(['error' => 'Invalid pagination values.'], 422);
    $stmt = $db->prepare("
        SELECT t.id, t.account_id, a.name AS account_name, t.category_id, c.name AS category_name,
               t.transaction_type, t.amount_minor, t.currency_code, t.description,
               t.transaction_date, t.notes, t.created_at
        FROM transactions t
        JOIN accounts a ON a.id = t.account_id AND a.user_id = t.user_id
        LEFT JOIN categories c ON c.id = t.category_id AND c.user_id = t.user_id
        WHERE t.user_id = ?
        ORDER BY t.transaction_date DESC, t.id DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->bindValue(1, (int) $user['id'], PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt->execute();
    financeiq_json(['transactions' => $stmt->fetchAll(), 'limit' => $limit, 'offset' => $offset]);
}

if ($method === 'POST') {
    financeiq_require_csrf();
    $data = financeiq_request_data();
    $type = (string) ($data['transaction_type'] ?? '');
    if (!in_array($type, ['income','expense'], true)) financeiq_json(['error' => 'Only income and expense entries are supported in this first release. Transfers will use a dedicated paired-entry workflow.'], 422);
    $accountId = filter_var($data['account_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $categoryId = filter_var($data['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $description = trim((string) ($data['description'] ?? ''));
    $notes = trim((string) ($data['notes'] ?? ''));
    if ($accountId === false || $categoryId === false) financeiq_json(['error' => 'Choose an account and category.'], 422);
    if ($description === '' || strlen($description) > 160) financeiq_json(['error' => 'Description must be between 1 and 160 characters.'], 422);
    if (strlen($notes) > 1000) financeiq_json(['error' => 'Notes cannot exceed 1000 characters.'], 422);
    try {
        $amount = financeiq_amount_minor($data['amount'] ?? null);
        $date = financeiq_valid_date($data['transaction_date'] ?? null);
    } catch (InvalidArgumentException $e) {
        financeiq_json(['error' => $e->getMessage()], 422);
    }

    $account = $db->prepare('SELECT id FROM accounts WHERE id = ? AND user_id = ? AND is_active = 1');
    $account->execute([$accountId, $user['id']]);
    if (!$account->fetchColumn()) financeiq_json(['error' => 'Selected account was not found.'], 404);
    $category = $db->prepare('SELECT id FROM categories WHERE id = ? AND user_id = ? AND category_type = ?');
    $category->execute([$categoryId, $user['id'], $type]);
    if (!$category->fetchColumn()) financeiq_json(['error' => 'Selected category does not match this transaction type.'], 422);

    $stmt = $db->prepare('INSERT INTO transactions (user_id, account_id, category_id, transaction_type, amount_minor, description, transaction_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$user['id'], $accountId, $categoryId, $type, $amount, $description, $date, $notes !== '' ? $notes : null]);
    financeiq_json(['created' => true, 'transaction_id' => (int) $db->lastInsertId()], 201);
}
header('Allow: GET, POST');
financeiq_json(['error' => 'Method not allowed.'], 405);
