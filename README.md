# FinanceIQ

A personal finance platform focused on making everyday money decisions easier to understand.

**Default currency:** South African Rand (ZAR)  
**Platform:** Responsive Progressive Web App (PWA)  
**Scope:** Personal finances only. No business module.

## Project status

Foundation setup. The product roadmap is maintained in [ROADMAP.md](ROADMAP.md).

## Product principles

- Make financial position understandable at a glance.
- Show what is safe to spend after known commitments.
- Keep budgets, transactions, savings, debt and net worth connected.
- Explain calculations and distinguish actual figures from estimates.
- Keep data private and secure; never require bank credentials for manual use.
- Work well on iPhone and desktop, including installable PWA mode.
- Ship incremental changes through GitHub.

## Planned architecture

- Mobile-first PWA frontend.
- Server-side API for authentication, persistence and financial calculations.
- SQLite for the initial single-user deployment, behind a data-access layer so storage can evolve.
- Manual transaction entry and CSV statement import first.
- South African bank connectivity only after a separate feasibility, security and provider review.

## Development

See [ROADMAP.md](ROADMAP.md) for scope, phases, calculation rules, security requirements and acceptance criteria.

No feature is considered complete merely because its screen exists: its calculations, persistence, validation and tests must work.
