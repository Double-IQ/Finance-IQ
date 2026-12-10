# FinanceIQ

A personal finance platform focused on making everyday money decisions easier to understand.

**Default currency:** South African Rand (ZAR)  
**Platform:** Responsive Progressive Web App (PWA)  
**Scope:** Personal finances only. No business module.

## Project status

The PWA shell and initial PHP/SQLite backend foundation are in place. See [ROADMAP.md](ROADMAP.md), [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) and [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

## Product principles

- Make financial position understandable at a glance.
- Show what is safe to spend after known commitments.
- Keep budgets, transactions, savings, debt and net worth connected.
- Explain calculations and distinguish actual figures from estimates.
- Keep data private and secure; never require bank credentials for manual use.
- Work well on iPhone and desktop, including installable PWA mode.
- Ship incremental changes through GitHub.

## Current technical foundation

- Mobile-first PWA frontend.
- PHP 8.2+ API with session authentication and CSRF protection.
- SQLite schema for users, accounts, categories and transactions.
- Integer minor-unit storage for money (ZAR cents), never floating-point.
- Private database path configured through the hosting environment.
- Manual entry first; CSV statement imports follow after core transaction handling.
- South African bank connectivity only after a separate feasibility, security and provider review.

No feature is considered complete merely because its screen exists: calculations, persistence, validation and tests must work. The backend foundation is not yet a production-ready financial service; see the deployment checklist.
