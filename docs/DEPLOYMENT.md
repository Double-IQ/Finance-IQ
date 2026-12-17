# FinanceIQ backend deployment

## Runtime requirements

- PHP 8.2 or newer.
- PDO SQLite extension enabled.
- HTTPS enabled for the live site.
- A writable database directory outside the web document root.
- PHP must be able to create and write a private directory beside the application folder. An explicit database path may optionally be configured through the hosting control panel or PHP-FPM pool.

The repository's \`public/\` directory is the web document root. Keep \`app/\` and \`database/\` outside it.

## Required environment

Set \`FINANCEIQ_DB_PATH\` to an absolute path for the SQLite file. The parent directory must already exist, be writable by the PHP process, and be outside \`public/\`.

Example only (adjust to the hosting account's actual paths):

\`\`\`text
FINANCEIQ_DB_PATH=/home/ACCOUNT/private/financeiq/financeiq.sqlite
FINANCEIQ_ALLOW_REGISTRATION=0
\`\`\`

Do not put the database in \`public/\`, commit it, or expose it through a download route.

Registration is disabled unless \`FINANCEIQ_ALLOW_REGISTRATION=1\` is explicitly set in the server environment. Enable it only during a controlled initial account-creation window, then disable it again. There is no default user or password.

## Initial API endpoints

- \`GET /api/health.php\` — checks API and database readiness without exposing paths or credentials.
- \`GET /api/auth/csrf.php\` — starts a session and returns a CSRF token.
- \`GET /api/auth/me.php\` — returns the current session identity.
- \`POST /api/auth/register.php\` — opt-in registration; requires \`X-CSRF-Token\`.
- \`POST /api/auth/login.php\` — login; requires \`X-CSRF-Token\`.
- \`POST /api/auth/logout.php\` — logout; requires \`X-CSRF-Token\`.

For state-changing requests, send JSON and the CSRF token in the \`X-CSRF-Token\` header. Refresh the token after login or registration because the session identifier and token are rotated.

## Database

The first API request creates the SQLite schema using \`database/schema.sql\` and records migration \`001_initial_schema\`. SQLite foreign-key enforcement is enabled on every connection. Monetary values are stored as integer minor units (cents), not floating-point values. All user-owned tables carry a user ID, and account/category foreign keys enforce ownership consistency.

## First login

Open the site and choose **Create your account**. Create the initial personal account using your name, email address and a unique password of at least 12 characters. The site signs you in automatically. After that first account is created, the signup option is hidden and only sign-in remains.

## Before production

This is the backend foundation, not a production launch checklist. Add and verify login rate limiting, password reset and account recovery, session expiry policy, automated encrypted backups, monitoring, security headers and end-to-end tests before storing real financial information. Keep HTTPS mandatory and review hosting proxy configuration so secure cookies are always used.
