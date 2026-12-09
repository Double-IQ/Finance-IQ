# FinanceIQ Architecture

## Initial deployment shape

FinanceIQ is a mobile-first PWA backed by a server-side API. The browser is an interface, not the authority for balances, permissions or financial calculations.

- `public/`: web root and PWA assets.
- `api/`: authenticated API endpoints.
- `app/`: server-side domain logic, validation and data access.
- `database/`: schema and ordered migrations.
- `docs/`: product, architecture and operational documentation.
- `tests/`: calculation, API and regression tests.

## Data boundaries

Every financial record belongs to an authenticated user. Every API query must scope reads and writes to that user. Money uses integer minor units or exact decimal arithmetic; never binary floating-point.

## Storage

SQLite is the initial database target. Access must be isolated behind repositories and schema migrations so the storage engine can change without rewriting domain logic. The database file must live outside the publicly served web root.

## PWA behaviour

Cache only the application shell and versioned static assets. Financial records must be fetched from the authenticated API and must not be treated as current merely because a cached copy exists. A service-worker update must not silently strand an active session or corrupt user input.

## Security

Production requires HTTPS, secure session handling, CSRF protection where applicable, server-side authorisation, parameterised queries, validated inputs, rate limiting and protected backups. Secrets belong in server configuration, never in Git.

## Integration policy

Manual entry is the baseline. CSV imports are introduced after core transaction handling. Bank connectivity requires a separate provider, security, consent and compliance review; FinanceIQ must never collect online banking passwords.
