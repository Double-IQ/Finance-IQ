<?php
declare(strict_types=1);
require_once dirname(__DIR__, 3) . '/app/bootstrap.php';
financeiq_api_bootstrap();
financeiq_method('POST');
financeiq_require_csrf();

if (!financeiq_registration_enabled()) financeiq_json(['error' => 'Account registration is disabled on this server.'], 403);
$data = financeiq_request_data();
$email = strtolower(trim((string) ($data['email'] ?? '')));
$name = trim((string) ($data['display_name'] ?? ''));
$password = (string) ($data['password'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) financeiq_json(['error' => 'Enter a valid email address.'], 422);
$nameLength = function_exists('mb_strlen') ? mb_strlen($name) : strlen($name);
if ($name === '' || $nameLength > 80) financeiq_json(['error' => 'Name must be between 1 and 80 characters.'], 422);
if (strlen($password) < 12 || strlen($password) > 200) financeiq_json(['error' => 'Password must be at least 12 characters.'], 422);

$db = financeiq_db();
try {
    $db->beginTransaction();
    if ((int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn() !== 0) {
        $db->rollBack();
        financeiq_json(['error' => 'The initial account has already been created. Please sign in.'], 403);
    }
    $stmt = $db->prepare('INSERT INTO users (email, password_hash, display_name) VALUES (?, ?, ?)');
    $stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT), $name]);
    $userId = (int) $db->lastInsertId();
    $defaults = [
        ['Salary', 'income'], ['Other income', 'income'],
        ['Housing', 'expense'], ['Groceries', 'expense'], ['Transport', 'expense'],
        ['Utilities', 'expense'], ['Healthcare', 'expense'], ['Insurance', 'expense'],
        ['Entertainment', 'expense'], ['Shopping', 'expense'], ['Other expense', 'expense'],
    ];
    $category = $db->prepare('INSERT INTO categories (user_id, name, category_type, is_system) VALUES (?, ?, ?, 1)');
    foreach ($defaults as [$categoryName, $type]) $category->execute([$userId, $categoryName, $type]);
    $db->commit();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    financeiq_json(['created' => true, 'user' => ['id' => $userId, 'email' => $email, 'display_name' => $name, 'currency_code' => 'ZAR']], 201);
} catch (PDOException $e) {
    if ($db->inTransaction()) $db->rollBack();
    if ($e->getCode() === '23000') financeiq_json(['error' => 'An account with that email already exists.'], 409);
    error_log('FinanceIQ registration failed: ' . $e->getMessage());
    financeiq_json(['error' => 'Account could not be created.'], 500);
}
