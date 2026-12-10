# FinanceIQ Architecture

## Deployment shape

FinanceIQ is a mobile-first PWA backed by a PHP API. The browser is an interface, not the authority for balances, permissions or financial calculations.

- \`public/\`: web document root, PWA assets and publicly routed API entry points in \`public/api/\`.
- \`app/\`: server-side bootstrap, domain logic, validation and data access. Never expose this directory directly.
- \`database/\`: schema and ordered migrations. Never expose this directory directly.
- \`docs/\`: product, architecture and operational documentation.
- \`tests/\`: calculation, API and regression tests.

The hosting document root must point to \`public/\`. Keep the repository's other directories outside the document root.

## Data boundaries

Every financial record belongs to an authenticated user. Every API query must scope reads and writes to that user. Money uses integer minor units or exact decimal arithmetic; never binary floating-point. ZAR is the initial and default currency.

## Storage

SQLite is the initial database target. Access must be isolated behind repositories and schema migrations so the storage engine can change without rewriting domain logic. The database file must live outside the publicly served web root, with its path supplied through \`FINANCEIQ_DB_PATH\`.

The first API request applies the initial schema migration. SQLite foreign-key enforcement is enabled on each connection.

## Authentication and request security

The initial API uses PHP sessions, HttpOnly/SameSite cookies, session-ID rotation, password hashing and CSRF tokens for state-changing requests. Registration is disabled unless explicitly enabled through the server environment. No default account or password is shipped.

This is a foundation only. Login rate limiting, account recovery, session expiry policy, automated encrypted backups, monitoring and production security review remain required before real financial data is stored.

## PWA behaviour

Cache only the application shell and versioned static assets. Financial records must be fetched from the authenticated API and must not be treated as current merely because a cached copy exists. A service-worker update must not silently strand an active session or corrupt user input.

## Integration policy

Manual entry is the baseline. CSV imports are introduced after core transaction handling. Bank connectivity requires a separate provider, security, consent and compliance review; FinanceIQ must never collect online banking passwords.
