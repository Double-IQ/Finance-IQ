<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
financeiq_api_bootstrap();
financeiq_method('POST');
financeiq_require_csrf();
$data = financeiq_request_data();
$email = strtolower(trim((string) ($data['email'] ?? '')));
$password = (string) ($data['password'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || strlen($password) > 200) {
    financeiq_json(['error' => 'Email or password is incorrect.'], 401);
}
$stmt = financeiq_db()->prepare('SELECT id, email, display_name, currency_code, password_hash FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();
if (!$user || !password_verify($password, $user['password_hash'])) {
    financeiq_json(['error' => 'Email or password is incorrect.'], 401);
}
if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
    financeiq_db()->prepare('UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?')
        ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
}
session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
unset($user['password_hash']);
financeiq_json(['authenticated' => true, 'user' => $user]);
