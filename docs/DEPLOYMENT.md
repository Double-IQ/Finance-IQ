# FinanceIQ backend deployment

## Runtime requirements

- PHP 8.2 or newer.
- PDO SQLite extension enabled.
- HTTPS enabled for the live site.
- A writable account home directory (the app creates its private database folder automatically).

The repository's `public/` directory is the web document root. Keep `app/` and `database/` outside it.

## Database location

By default, Finance-IQ creates its SQLite database at:

```text
/home/ACCOUNT/private/financeiq/financeiq.sqlite
```

The `private/financeiq` directory is created automatically with restricted permissions when PHP first connects. It must remain outside the subdomain's public document root. No PHP environment variable is required for the default setup.

To use a different absolute path, optionally set `FINANCEIQ_DB_PATH` in the hosting environment. The parent directory must be writable by PHP and outside the public document root.

Do not put the database in `public/`, commit it, or expose it through a download route.

Initial account registration is controlled by the signup flow: it is available only while the database contains no users, then closes automatically. There is no default user or password.

## Initial API endpoints

- `GET /api/health.php` — checks API and database readiness without exposing paths or credentials.
- `GET /api/auth/csrf.php` — starts a session and returns a CSRF token.
- `GET /api/auth/me.php` — returns the current session identity.
- `POST /api/auth/register.php` — creates the first personal account; requires `X-CSRF-Token`.
- `POST /api/auth/login.php` — login; requires `X-CSRF-Token`.
- `POST /api/auth/logout.php` — logout; requires `X-CSRF-Token`.

For state-changing requests, send JSON and the CSRF token in the `X-CSRF-Token` header. Refresh the token after login or registration because the session identifier and token are rotated.

## Database setup

The first API request creates the SQLite schema using `database/schema.sql` and records migration `001_initial_schema`. SQLite foreign-key enforcement is enabled on every connection. Monetary values are stored as integer minor units (cents), not floating-point values. All user-owned tables carry a user ID, and account/category foreign keys enforce ownership consistency.

## Before production

This is the backend foundation, not a production launch checklist. Add and verify login rate limiting, password reset and account recovery, session expiry policy, automated encrypted backups, monitoring, security headers and end-to-end tests before storing real financial information. Keep HTTPS mandatory and review hosting proxy configuration so secure cookies are always used.
