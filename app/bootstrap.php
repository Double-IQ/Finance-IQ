<?php
declare(strict_types=1);

const FINANCEIQ_VERSION = '0.2.0-dev';

function financeiq_registration_enabled(): bool
{
    return (int) financeiq_db()->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0;
}

function financeiq_json(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function financeiq_request_data(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') return [];
    $data = json_decode($raw, true);
    if (!is_array($data)) financeiq_json(['error' => 'Invalid JSON request body.'], 400);
    return $data;
}

function financeiq_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    // Shared hosting often does not expose custom PHP-FPM environment variables.
    // Default to an account-private SQLite file when no explicit path is configured.
    $configuredPath = getenv('FINANCEIQ_DB_PATH');
    $path = ($configuredPath !== false && trim($configuredPath) !== '')
        ? trim($configuredPath)
        : dirname(__DIR__) . '/private/financeiq/financeiq.sqlite';

    if (!str_starts_with($path, DIRECTORY_SEPARATOR)) {
        throw new RuntimeException('FINANCEIQ_DB_PATH must be an absolute path.');
    }

    $databaseDir = dirname($path);
    if (!is_dir($databaseDir) && !@mkdir($databaseDir, 0700, true) && !is_dir($databaseDir)) {
        throw new RuntimeException('Unable to create the private database directory.');
    }
    $targetDir = realpath($databaseDir);
    if ($targetDir === false || !is_writable($targetDir)) {
        throw new RuntimeException('The private database directory is not writable by PHP.');
    }

    // Refuse to create the database inside either the conventional public/
    // directory or the actual cPanel subdomain document root.
    $publicRoots = [dirname(__DIR__) . '/public', $_SERVER['DOCUMENT_ROOT'] ?? ''];
    foreach ($publicRoots as $publicRootPath) {
        if ($publicRootPath === '') continue;
        $publicRoot = realpath($publicRootPath);
        if ($publicRoot !== false && ($targetDir === $publicRoot || str_starts_with($targetDir . DIRECTORY_SEPARATOR, $publicRoot . DIRECTORY_SEPARATOR))) {
            throw new RuntimeException('The database directory must be outside the public web root.');
        }
    }
    if (is_link($path)) {
        throw new RuntimeException('The database file must not be a symbolic link.');
    }

    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');

    $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version TEXT PRIMARY KEY, applied_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
    $migration = $pdo->prepare('SELECT 1 FROM schema_migrations WHERE version = ?');
    $migration->execute(['001_initial_schema']);
    if (!$migration->fetchColumn()) {
        $schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
        if ($schema === false) throw new RuntimeException('Database schema file is unavailable.');
        $pdo->beginTransaction();
        try {
            $pdo->exec($schema);
            $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (?)')->execute(['001_initial_schema']);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
    $migration->execute(['002_monthly_budgets']);
    if (!$migration->fetchColumn()) {
        $sql = file_get_contents(dirname(__DIR__) . '/database/migrations/002_budgets.sql');
        if ($sql === false) throw new RuntimeException('Budget migration file is unavailable.');
        $pdo->beginTransaction();
        try {
            $pdo->exec($sql);
            $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (?)')->execute(['002_monthly_budgets']);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
    $migration->execute(['003_recurring_bills']);
    if (!$migration->fetchColumn()) {
        $sql = file_get_contents(dirname(__DIR__) . '/database/migrations/003_recurring_bills.sql');
        if ($sql === false) throw new RuntimeException('Recurring bills migration file is unavailable.');
        $pdo->beginTransaction();
        try {
            $pdo->exec($sql);
            $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (?)')->execute(['003_recurring_bills']);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
    return $pdo;
}

function financeiq_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('financeiq_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

function financeiq_csrf_token(): string
{
    financeiq_start_session();
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function financeiq_require_csrf(): void
{
    financeiq_start_session();
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($provided) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $provided)) {
        financeiq_json(['error' => 'Your session token is missing or expired. Refresh and try again.'], 419);
    }
}

function financeiq_current_user(): ?array
{
    financeiq_start_session();
    if (empty($_SESSION['user_id'])) return null;
    $stmt = financeiq_db()->prepare('SELECT id, email, display_name, currency_code FROM users WHERE id = ?');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        $_SESSION = [];
        session_regenerate_id(true);
        return null;
    }
    return $user;
}

function financeiq_require_user(): array
{
    $user = financeiq_current_user();
    if (!$user) financeiq_json(['error' => 'Authentication required.'], 401);
    return $user;
}

function financeiq_api_bootstrap(): void
{
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store, private');
    financeiq_start_session();
}

function financeiq_method(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        financeiq_json(['error' => 'Method not allowed.'], 405);
    }
}


function financeiq_amount_minor(mixed $value): int
{
    if (!is_string($value) && !is_int($value)) throw new InvalidArgumentException('Amount must be a decimal string.');
    $raw = trim((string) $value);
    if (!preg_match('/^(0|[1-9][0-9]{0,11})(?:\.([0-9]{1,2}))?$/', $raw, $m)) {
        throw new InvalidArgumentException('Amount must be a positive value with up to two decimal places.');
    }
    $whole = (int) $m[1];
    $fraction = isset($m[2]) ? (int) str_pad($m[2], 2, '0') : 0;
    $minor = ($whole * 100) + $fraction;
    if ($minor < 1 || $minor > 99999999999999) throw new InvalidArgumentException('Amount is outside the supported range.');
    return $minor;
}

function financeiq_valid_date(mixed $value): string
{
    if (!is_string($value)) throw new InvalidArgumentException('A transaction date is required.');
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) throw new InvalidArgumentException('Date must use YYYY-MM-DD format.');
    return $value;
}
