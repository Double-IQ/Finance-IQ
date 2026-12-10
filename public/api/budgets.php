<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
financeiq_api_bootstrap();
$user = financeiq_require_user();
$db = financeiq_db();
$method = $_SERVER['REQUEST_METHOD'] ?? '';

if ($method === 'GET') {
    $month = (string) ($_GET['month'] ?? date('Y-m'));
    if (!preg_match('/^\\d{4}-(0[1-9]|1[0-2])$/', $month)) financeiq_json(['error' => 'Month must use YYYY-MM format.'], 422);
    $stmt = $db->prepare("
        SELECT b.id, b.category_id, c.name AS category_name, b.budget_month, b.amount_minor,
               COALESCE(SUM(t.amount_minor), 0) AS spent_minor
        FROM budgets b
        JOIN categories c ON c.id = b.category_id AND c.user_id = b.user_id
        LEFT JOIN transactions t ON t.user_id = b.user_id AND t.category_id = b.category_id
             AND t.transaction_type = 'expense' AND substr(t.transaction_date, 1, 7) = b.budget_month
        WHERE b.user_id = ? AND b.budget_month = ?
        GROUP BY b.id
        ORDER BY c.name COLLATE NOCASE
    ");
    $stmt->execute([$user['id'], $month]);
    financeiq_json(['budgets' => $stmt->fetchAll(), 'month' => $month]);
}

if ($method === 'POST') {
    financeiq_require_csrf();
    $data = financeiq_request_data();
    $categoryId = filter_var($data['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $month = (string) ($data['budget_month'] ?? date('Y-m'));
    if ($categoryId === false) financeiq_json(['error' => 'Choose a category.'], 422);
    if (!preg_match('/^\\d{4}-(0[1-9]|1[0-2])$/', $month)) financeiq_json(['error' => 'Month must use YYYY-MM format.'], 422);
    try {
        $amount = financeiq_amount_minor($data['amount'] ?? null);
    } catch (InvalidArgumentException $e) {
        financeiq_json(['error' => $e->getMessage()], 422);
    }
    $category = $db->prepare("SELECT id FROM categories WHERE id = ? AND user_id = ? AND category_type = 'expense'");
    $category->execute([$categoryId, $user['id']]);
    if (!$category->fetchColumn()) financeiq_json(['error' => 'Choose one of your expense categories.'], 422);
    $stmt = $db->prepare("
        INSERT INTO budgets (user_id, category_id, budget_month, amount_minor)
        VALUES (?, ?, ?, ?)
        ON CONFLICT(user_id, category_id, budget_month)
        DO UPDATE SET amount_minor = excluded.amount_minor, updated_at = CURRENT_TIMESTAMP
    ");
    $stmt->execute([$user['id'], $categoryId, $month, $amount]);
    financeiq_json(['saved' => true], 201);
}

header('Allow: GET, POST');
financeiq_json(['error' => 'Method not allowed.'], 405);
