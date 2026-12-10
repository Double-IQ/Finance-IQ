<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
financeiq_api_bootstrap();
$user = financeiq_require_user();
$db = financeiq_db();
$method = $_SERVER['REQUEST_METHOD'] ?? '';

function financeiq_next_due_date(string $date, string $frequency): string
{
    $current = new DateTimeImmutable($date);
    if ($frequency === 'weekly') return $current->modify('+7 days')->format('Y-m-d');
    $months = ['monthly' => 1, 'quarterly' => 3, 'annually' => 12][$frequency] ?? 1;
    $day = (int) $current->format('d');
    $isMonthEnd = $day === (int) $current->format('t');
    $target = $current->modify('first day of this month')->modify('+' . $months . ' months');
    $lastDay = (int) $target->format('t');
    $targetDay = $isMonthEnd ? $lastDay : min($day, $lastDay);
    return $target->setDate((int) $target->format('Y'), (int) $target->format('m'), $targetDay)->format('Y-m-d');
}

if ($method === 'GET') {
    $stmt = $db->prepare("
        SELECT r.id, r.name, r.amount_minor, r.frequency, r.next_due_date, r.is_active, r.notes,
               r.account_id, a.name AS account_name, r.category_id, c.name AS category_name
        FROM recurring_bills r
        JOIN accounts a ON a.id = r.account_id AND a.user_id = r.user_id
        JOIN categories c ON c.id = r.category_id AND c.user_id = r.user_id
        WHERE r.user_id = ?
        ORDER BY r.is_active DESC, r.next_due_date ASC, r.name COLLATE NOCASE
    ");
    $stmt->execute([$user['id']]);
    financeiq_json(['recurring_bills' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    financeiq_require_csrf();
    $data = financeiq_request_data();
    if (($data['action'] ?? '') === 'set_active') {
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $active = filter_var($data['is_active'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($id === false || $active === null) financeiq_json(['error' => 'Choose a valid bill status.'], 422);
        $stmt = $db->prepare('UPDATE recurring_bills SET is_active = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ?');
        $stmt->execute([$active ? 1 : 0, $id, $user['id']]);
        if ($stmt->rowCount() < 1) financeiq_json(['error' => 'Recurring bill was not found or its status is unchanged.'], 404);
        financeiq_json(['updated' => true, 'is_active' => $active]);
    }
    if (($data['action'] ?? '') === 'mark_paid') {
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) financeiq_json(['error' => 'Choose a valid bill.'], 422);
        $db->beginTransaction();
        try {
            $find = $db->prepare('SELECT * FROM recurring_bills WHERE id = ? AND user_id = ? AND is_active = 1');
            $find->execute([$id, $user['id']]);
            $bill = $find->fetch();
            if (!$bill) throw new DomainException('This recurring bill is unavailable or inactive.');
            $today = (new DateTimeImmutable('today'))->format('Y-m-d');
            $insert = $db->prepare("INSERT INTO transactions (user_id, account_id, category_id, transaction_type, amount_minor, description, transaction_date, notes) VALUES (?, ?, ?, 'expense', ?, ?, ?, ?)");
            $insert->execute([$user['id'], $bill['account_id'], $bill['category_id'], $bill['amount_minor'], $bill['name'], $today, 'Recorded from recurring bill. ' . (string) ($bill['notes'] ?? '')]);
            $next = financeiq_next_due_date($bill['next_due_date'], $bill['frequency']);
            $update = $db->prepare('UPDATE recurring_bills SET next_due_date = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ? AND next_due_date = ?');
            $update->execute([$next, $id, $user['id'], $bill['next_due_date']]);
            if ($update->rowCount() !== 1) throw new RuntimeException('The bill changed while being recorded. Please refresh and try again.');
            $db->commit();
            financeiq_json(['recorded' => true, 'next_due_date' => $next]);
        } catch (DomainException $e) {
            if ($db->inTransaction()) $db->rollBack();
            financeiq_json(['error' => $e->getMessage()], 404);
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            financeiq_json(['error' => 'Could not record this payment. Please refresh and try again.'], 409);
        }
    }

    $name = trim((string) ($data['name'] ?? ''));
    $accountId = filter_var($data['account_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $categoryId = filter_var($data['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $frequency = (string) ($data['frequency'] ?? '');
    if ($name === '' || strlen($name) > 120) financeiq_json(['error' => 'Name must be between 1 and 120 characters.'], 422);
    if ($accountId === false || $categoryId === false) financeiq_json(['error' => 'Choose an account and expense category.'], 422);
    if (!in_array($frequency, ['weekly','monthly','quarterly','annually'], true)) financeiq_json(['error' => 'Choose a valid frequency.'], 422);
    try {
        $amount = financeiq_amount_minor($data['amount'] ?? null);
        $dueDate = financeiq_valid_date($data['next_due_date'] ?? null);
    } catch (InvalidArgumentException $e) {
        financeiq_json(['error' => $e->getMessage()], 422);
    }
    $notes = trim((string) ($data['notes'] ?? ''));
    if (strlen($notes) > 1000) financeiq_json(['error' => 'Notes cannot exceed 1000 characters.'], 422);
    $account = $db->prepare('SELECT id FROM accounts WHERE id = ? AND user_id = ? AND is_active = 1');
    $account->execute([$accountId, $user['id']]);
    if (!$account->fetchColumn()) financeiq_json(['error' => 'Selected account was not found.'], 404);
    $category = $db->prepare("SELECT id FROM categories WHERE id = ? AND user_id = ? AND category_type = 'expense'");
    $category->execute([$categoryId, $user['id']]);
    if (!$category->fetchColumn()) financeiq_json(['error' => 'Choose one of your expense categories.'], 422);
    $stmt = $db->prepare('INSERT INTO recurring_bills (user_id, account_id, category_id, name, amount_minor, frequency, next_due_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$user['id'], $accountId, $categoryId, $name, $amount, $frequency, $dueDate, $notes !== '' ? $notes : null]);
    financeiq_json(['created' => true, 'recurring_bill_id' => (int) $db->lastInsertId()], 201);
}

header('Allow: GET, POST');
financeiq_json(['error' => 'Method not allowed.'], 405);
