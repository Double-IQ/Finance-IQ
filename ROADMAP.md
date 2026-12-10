# FinanceIQ — Master Feature & Build Roadmap

**Product:** FinanceIQ  
**Repository:** Double-IQ/Finance-IQ  
**Currency:** ZAR (South African Rand) by default  
**Platform:** Responsive, installable PWA  
**Scope boundary:** Personal finances exclusively. Business accounts, business bookkeeping, invoicing, payroll and business modules are out of scope permanently.

## 1. Product vision

FinanceIQ should give a person a clear, honest picture of their money: what they own, what they owe, what comes in, what goes out, what is committed, and what they can safely spend. It should turn financial information into understandable decisions without making users interpret accounting jargon.

## 2. Product principles

1. Clarity before complexity.
2. Actuals, forecasts and estimates must be visibly distinguished.
3. Never double-count transfers, credit-card payments, refunds or asset/liability values.
4. Every important total must be explainable and traceable to its underlying records.
5. Manual entry must remain a first-class workflow; bank integration is optional.
6. Privacy, security, backup and data portability are core product features.
7. Mobile-first, responsive and installable; usable on iPhone and desktop.
8. Incremental GitHub-based deployment; do not require users to download a full package for every update.

## 2A. Current implementation status (10 December 2026)

| Capability | Current status |
|---|---|
| Authentication and personal dashboard | Implemented in PR #1; target-host verification pending |
| Accounts, income/expense entries and monthly totals | Initial working slice in PR #1; transfers and transaction editing remain outstanding |
| Monthly category budgets | Implemented in PR #1; target-host verification pending |
| Recurring bills and commitments | Implemented in PR #1: weekly/monthly/quarterly/annual schedules, due dates, overdue display, pause/resume and explicit record-paid action |
| Savings goals and contribution tracking | Next planned build |
| Debt details and payoff scenarios | Planned after savings goals |
| Safe-to-Spend and cash-flow forecasting | Planned after recurring income/expense, savings and debt data are in place |

**Current implementation boundary:** recurring commitments do not initiate payments or create transactions automatically. A user must select “Record paid”; this records the expense and advances the next due date together. All displayed financial values are based on FinanceIQ records, not live bank feeds. PR #1 is open and is not merged or deployed yet.

## 3. Feature scope

### 3.1 Dashboard
- Current available cash and account balances.
- Monthly income, spending and remaining budget.
- Safe-to-Spend amount and explanation.
- Upcoming bills and commitments.
- Savings progress and debt snapshot.
- Net worth overview.
- Cash-flow trend and alerts.
- Clear empty states and onboarding prompts.

### 3.2 Accounts
- Cash, cheque/current, savings and credit-card accounts.
- Opening balances and dated balance adjustments.
- Account grouping and archive support.
- Account-to-account transfers.
- Reconciliation support and balance history.

### 3.3 Transactions
- Income, expense, transfer, refund and adjustment types.
- Date, amount, account, category, payee, notes and optional tags.
- Split transactions.
- Recurring transaction templates.
- Search, filters, edit and delete with audit-safe recalculation.
- CSV import with column mapping, preview, duplicate detection and rollback.
- Import/export in common formats.

### 3.4 Categories and spending
- Customisable income and expense categories.
- Category-level spending breakdown.
- Merchant/payee history.
- Needs/wants classification as optional metadata.
- Monthly comparisons and trends.

### 3.5 Budgets
- Monthly category budgets.
- Flexible periods and rollover option.
- Actual versus budget versus forecast.
- Remaining amount and pace-of-spending indicators.
- Warnings before a budget is exceeded.
- Budget templates and copy-forward.

### 3.6 Income, bills and commitments
- Salary and other income streams.
- Fixed and variable recurring expenses.
- Due dates, frequency and payment account.
- Paid/unpaid status and transaction matching.
- Upcoming commitments calendar/list.

### 3.7 Safe-to-Spend
- Calculate money available after near-term commitments and chosen reserve.
- Explain every deduction.
- Support a chosen horizon (for example, until next income date).
- Show assumptions, data freshness and forecast uncertainty.
- Never present a forecast as a guaranteed bank balance.

### 3.8 Savings goals
- Goal name, target, target date and linked savings account (optional).
- Contributions and withdrawals.
- Progress, required monthly contribution and projected completion.
- Multiple goals and prioritisation.

### 3.9 Debt management
- Credit cards, personal loans, vehicle finance, home loans and other personal liabilities.
- Outstanding balance, interest rate, minimum payment and due date.
- Payment tracking and payoff projections.
- Compare avalanche and snowball repayment approaches.
- Clearly label estimates and assumptions.

### 3.10 Assets and net worth
- Cash and savings balances.
- Investments and retirement assets (manual valuation initially).
- Property, vehicles and other assets (optional estimates).
- Liabilities and debt balances.
- Net worth history and change explanations.
- Avoid counting a credit-card balance as both an expense and a second liability movement.

### 3.11 Cash flow and forecasting
- Historical income and expense trends.
- Expected recurring income and bills.
- Projected account balances.
- Scenario planning for one-off purchases, income changes and debt payments.
- Best estimate plus clear assumptions; no false precision.

### 3.12 Insights and financial assistant
- Plain-language explanations of spending and trends.
- Identify unusual changes and recurring subscriptions.
- Explain affordability and trade-offs.
- Answer questions using the user's own FinanceIQ records.
- Never fabricate missing information or silently alter financial records.
- Any suggested financial action must be presented as informational, not guaranteed advice.

### 3.13 Notifications
- Upcoming bill reminders.
- Budget threshold alerts.
- Low projected balance warnings.
- Savings milestones.
- Optional weekly/monthly summaries.
- User-controlled notification preferences.

### 3.14 Settings and data control
- Currency and locale settings (ZAR default).
- Financial month start day.
- Categories, accounts and preferences.
- Export, backup and restore.
- Data deletion and account security controls.
- Theme preference and PWA installation guidance.

## 4. UX and visual direction

- Dark navy foundation with restrained green accents; polished and uncluttered.
- Responsive cards and charts with clear hierarchy.
- Currency values consistently formatted in ZAR.
- Use plain language: “Money left this month” rather than unexplained accounting terms.
- Every chart includes its date range and whether it represents actuals or projections.
- Design for narrow iPhone screens first, then expand naturally for desktop.
- Accessible contrast, keyboard navigation and readable form controls.

## 5. Technical architecture

### Frontend
- Progressive Web App with responsive layout.
- App manifest, service worker and install support.
- Cache the application shell and static assets; do not treat cached financial data as authoritative.
- Versioned assets and incremental deployment.
- Accessible components and client-side validation.

### Backend
- Authenticated API; all financial calculations and data access validated server-side.
- Server-side sessions or similarly secure authentication.
- SQLite initially, with migrations and a repository/data-access layer.
- Database backups and tested restore procedure.
- No secrets or bank credentials in frontend code or Git.

### Initial data model
- users
- accounts
- transactions
- categories
- budgets
- recurring_bills (recurring personal commitments and due dates)
- savings_goals
- savings_goals
- debts
- assets
- balance_snapshots
- imports and import_rows
- app_settings
- audit_events

Use stable IDs, timestamps, explicit transaction types and integer minor currency units (cents) or exact decimal arithmetic. Never use binary floating-point for money calculations.

### Integrations
- Phase 1: manual entry.
- Later: CSV imports with safe preview and duplicate handling.
- Future investigation: South African bank-data providers and Open Banking availability. Do not promise direct bank connectivity until provider coverage, costs, consent, security and legal requirements are verified.
- Never ask users to provide online banking passwords to FinanceIQ.

## 6. Financial calculation rules

1. Store money using exact arithmetic; ZAR values are displayed to two decimal places.
2. Transfers change account balances but are not income or spending.
3. Credit-card purchases are spending; paying the card is a transfer/liability settlement, not a second expense.
4. Refunds reduce the relevant spending category or reverse the original transaction; do not count them as ordinary income by default.
5. Income and expenses are recognised once and assigned to a transaction date.
6. Asset and liability valuations affect net worth, not monthly spending.
7. Forecasts include expected future events only once and remain separate from actuals.
8. Safe-to-Spend must disclose its horizon, reserve, commitments and assumptions.
9. Missing or stale data must be visible; do not imply completeness.
10. All totals must be reproducible from stored records and covered by tests.

## 7. Build phases and acceptance criteria

### Phase 0 — Foundation
- Confirm repository structure and deployment target.
- Establish frontend/backend boundaries and configuration.
- Create database schema and migration mechanism.
- Implement authentication/session foundation.
- Build responsive PWA shell, manifest and service worker.
- Add environment/configuration documentation and safe defaults.
- Establish test and deployment workflow.

**Done when:** the PWA loads on iPhone and desktop, can be installed, updates safely, and the backend can authenticate and persist a test record without exposing secrets.

### Phase 1 — Core financial management
- Accounts and opening balances.
- Transaction CRUD and categories.
- Transfers and balance calculations.
- Dashboard with current balances and monthly totals.
- Basic search and filtering.

**Done when:** creating, editing and deleting transactions produces correct persistent account balances and dashboard totals; transfers never inflate income or expenses.

### Phase 2 — Budgeting
- Monthly budgets and category limits.
- Actual versus budget reporting.
- Budget pace and threshold alerts.

**Done when:** budget calculations reconcile to categorised transactions and period boundaries are tested.

### Phase 3 — Financial position
- Assets, liabilities and net worth.
- Balance snapshots and net worth history.

**Done when:** net worth reconciles to assets minus liabilities without duplicating account values.

### Phase 4 — Savings and debt
- Savings goals and contribution tracking.
- Debt accounts, rates, payments and payoff projections.

**Done when:** balances, progress and projections recalculate correctly after edits and payments.

### Phase 5 — Cash flow and Safe-to-Spend
- Recurring income/expenses and bills.
- Forecast engine and scenario inputs.
- Safe-to-Spend explanation.

**Done when:** test scenarios demonstrate correct commitments, timing and reserve handling; forecast and actual values are visibly distinct.

### Phase 6 — Analytics and financial assistant
- Trends, comparisons and anomaly indicators.
- Plain-language explanations grounded in stored records.

**Done when:** insights can be traced to source transactions and do not invent values.

### Phase 7 — Imports and notifications
- CSV import mapping, preview, duplicate detection and rollback.
- Optional reminders and summaries.
- Investigate bank-data providers separately.

**Done when:** imports are repeatable and safe, and notifications respect user settings.

### Phase 8 — Production hardening
- Security review, backup/restore testing and data export.
- Performance, accessibility and mobile testing.
- Error handling, monitoring and release process.

**Done when:** core workflows pass tests, restore is verified, and production configuration is documented.

## 8. Security and privacy requirements

- HTTPS in production.
- Password hashing using a modern password-hashing algorithm.
- Secure, HttpOnly, SameSite cookies where cookie sessions are used.
- CSRF protection for state-changing requests when applicable.
- Server-side authorisation on every financial record.
- Input validation, output escaping and parameterised database queries.
- Rate limiting and safe authentication error messages.
- No financial data, passwords, tokens or secrets in logs.
- No credentials or private keys committed to GitHub.
- Backup encryption and documented retention.
- User export and deletion workflows.
- Explicit consent and minimum data collection for any future integrations.

## 9. Testing strategy

- Unit tests for all financial calculations.
- Regression tests for transfers, refunds, card settlement and net worth.
- API tests for authentication, authorisation and validation.
- Import tests for malformed files and duplicate rows.
- PWA tests for install, offline shell and update behaviour.
- Responsive checks on iPhone-sized and desktop viewports.
- Backup/restore verification before production.

## 10. Project workflow

- GitHub is the source of truth.
- Work in small, reviewable commits or pull requests.
- Do not claim a feature is complete until implementation and tests are verified.
- Do not overwrite existing user work without inspecting it first.
- Keep configuration and secrets out of the repository.
- Update this roadmap as scope or acceptance criteria change.
- Report actual repository changes and deployment status accurately.

## 11. Initial implementation order

1. Repository foundation and project documentation.
2. PWA shell and visual system.
3. Backend/API and database migrations.
4. Authentication and user-scoped data access.
5. Accounts, categories and transactions.
6. Correct balance and dashboard calculations.

**The first usable release is a reliable personal money dashboard, not a collection of decorative screens.**
