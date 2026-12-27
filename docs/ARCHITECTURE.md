# Expanded standalone architecture

The current release includes **60** operational registry modules, **74** MySQL tables, **127** configured state transitions and additional integration and report screens. PHP 7.4 source is independent of proprietary CARPRO and Artify360 internal source. See baseline-audit/ORIGINAL-ARCHITECTURE.md for the previous architecture.

```mermaid
flowchart TD
 U[Employee and customer portals] --> C[Session and tenant-scoped controllers]
 C --> D[Rental / fleet / finance domain]
 C --> A[Advanced pricing, lease, workshop, acquisition and loyalty]
 A --> D
 D --> DB[(MySQL InnoDB)]
 D --> J[Ledger and outbox]
 J --> R[Opt-in event routes]
 R --> Q[Integration delivery queue]
 H[Admin integration hub] --> Q
 Q --> W[PHP worker]
 W --> P[Authorized customer-owned HTTPS bridge]
 P --> I[Signed request-scoped read and webhook inbox]
 I --> H
 H --> B[Approved booking request]
 B --> D
 DB --> V[Reports, statements, CSV]
```

Operational state changes use central shared transactional services. The integration worker does not hold a DB transaction while making an external call. Delivery errors are reviewed; acknowledgment is not financial settlement. Provider-specific native API mapping and actual data artifacts are not supplied by canonical status hooks. See INTEGRATION-API.md, ADVANCED-WORKFLOWS.md, SRS.md and current coverage register.

# Baseline architecture (historical reference, superseded counts)

# Standalone Artify360 Mobility architecture

Independent PHP 7.4 application, MySQL relational schema, original responsive employee application and customer portal. Not original or reverse-engineered CARPRO code. All operational records are tenant-scoped; role-based module access is tenant-wide (per-branch and field-level policy UAT remains). Every module entrypoint in modules/ routes to shared executable services; no empty placeholder PHP controllers.

```mermaid
flowchart TD
 A[Employee desktop or mobile browser] --> B[public/index.php]
 C[Individual / corporate account browser] --> D[public/portal.php]
 B --> E[Session, CSRF, Role / Tenant Authentication]
 D --> F[Separate Customer Session, Own Account Only]
 E --> G[52 Module Controller Entries]
 F --> H[Booking request and account views]
 G --> I[Typed validation, versions, transactional domain services]
 H --> I
 I --> J[(MySQL: 62 tables)]
 I --> K[Balanced journal posting]
 I --> L[Audit and outbox]
 M[CLI recurring/reminder workers] --> L
 L --> N[Local notification records]
 J --> O[Reports, CSV, printable agreements and invoices]
 L -. provider adapters to implement .-> P[Payment, GPS, email, WhatsApp, accounting integrations]
```

## Modules and data relationships

| Department | Runtime entrypoints / record modules | Shared dependencies |
|---|---|---|
| Administration | branches, documents, employees, attendance | tenant/identity; document register stores references only |
| CRM | customers, drivers, leads, campaigns, tickets | customer/employee links |
| Rental | groups/rates/quotes/reservations, booking_requests, contracts, inspections, extensions, additional_drivers, return_branches, vehicle_exchanges | fleet, credit, deposits, billing |
| Fleet | vehicles, transfers, disposals | branch, availability, work orders |
| Workshop | work_orders, parts, stock_moves | vehicles, PO receipts |
| Procurement | vendors, purchase_orders | supplier bills, inventory |
| Credit | credit_reviews, collections, disputes | customer limits, invoices and receipts |
| Finance | deposits, deposit_allocations, invoices, payments, credit_notes, bank_lines, cash_sessions, expenses | agreements, accounting periods and journals |
| Accounting | financial_periods, ledger_accounts, manual_journals, supplier_bills, supplier_payments, fixed_assets, depreciations | financial source transactions, chart and ledger |
| Risk/compliance | insurance, incidents, claims, fines | vehicle, contract, billing |
| Transportation | trips, shifts | drivers, vehicles, invoices |

The canonical DDL is database/schema.sql. Every module folder has its own manifest and reference DDL; install consolidated DDL once. Shared operational tables have tenant_id, id, status, version, actor and timestamps. Relationships enforce same company using composite scoped keys. Do not apply individual reference SQL files. Master data and business state changes are centralized, and HTTP mutation endpoints use CSRF, tenant/role checks and versions.

## Transaction sequences
- Portal account submits request, staff assign vehicle, confirmation prevents conflicting vehicle booking; reservation checkout creates draft agreement; activation checks deposit, outbound inspection, eligibility and availability.
- Extensions, driver additions, return destination and replacement changes route through controlled records. Replacement uses same group/branch and records mileage segment; older vehicle goes into maintenance. Return updates actual vehicle/branch and odometer, then close creates draft invoice.
- Rental closing, fines and chauffeured trip completion create draft invoices. Invoice posting records AR debit and revenue/output tax credits. Receipts settle AR; deposit hold creates liability; application debits liability and credits AR; remainder refund records liability reversal. Gross credit note against outstanding invoice splits original tax and net amounts. No post-delete route.
- Supplier bill posts inventory or expense plus input tax to AP, and supplier payment reduces AP. Manual voucher is balanced and avoids defined control accounts. Open date-specific accounting period required. Journal headers have unique source keys. Asset creation uses opening-equity offset (review accounting policy); depreciation creates expense/accumulated depreciation journals. Asset disposal and inventory valuation are not fully automated.
- Workshop job tracks cost, odometer service dates and availability. Stock issue cannot exceed quantity; approved PO receipt posts a stock movement. No complete FIFO/weighted-average inventory costing or automatic COGS.
- Local reminder job and notification consumer produce in-app notices. External messaging, retry/dead letter, signed provider webhooks and live gateway settlement are future adapter work.

## API
Same-origin cookie login and CSRF. Get token at GET /index.php?api=csrf after signing in. Send X-CSRF-Token for JSON writes. Use GET ?api=records&module=vehicles&p=1 or &id=ID, POST ?api=records&module=reservations with {op:save, fields...} / {op:transition,id,version,action}. GET ?api=report&report=trial_balance for authorised finance. Dedicated partner OAuth/API gateway, external rate limits and versioning are not supplied. Customer portal has separate cookie and scoped read paths, not employee API access.

## Reports
Fleet state, 14-day confirmed booking/active contract plan, upcoming booking snapshot, maintenance priority rule, receivable ageing/outstanding, corporate exposure, date-based expected receipt schedule and collection priority rules, branch posted invoice totals (before credit note adjustments), stock, supplier payables, ledger, trial balance, income and balance-sheet **account extracts**, audit and local notices. Forecasts are transparent rule-based snapshots, not trained AI or statistical demand prediction. Full financial statements, date-range comparative reports, profitability, statement generation and full KPI acceptance remain open.

## Security and operational controls
Use dedicated DB, non-root database rights, HTTPS, secure session cookies, proxy request limits, protected environment secrets, encrypted backups, tested disaster recovery. Authentication throttles per account; reverse proxy/global rate limiting, tamper-evident audit retention, native SSO/MFA, branch/field-level entitlements, secure file/object storage and penetration testing require further work. Customer portal provision from trusted CLI, not public self-registration; no personal identity documents are bundled.

## Known gaps / release gates
FEATURE_COVERAGE.csv is the full baseline cross-check; it is not a checklist of completed functions. Provider/host configuration, true contactless key access, payment gateway/card vault, CRM marketing journeys, full tax/localization/currency, statutory accounting, asset disposal posting, supplier RFQ, payroll, mobile-native apps, secure document upload, OCR/image/AI predictions, account statement generation and remaining advanced workflows need separate implementation. Current financial actions record bookkeeping, not a cleared payment. Additional driver, exchange, cross-branch returns, subscriptions, cancellation and varied edge cases require dedicated MySQL/UAT testing. Exact Artify360 3.0 native theme is not present; user chose standalone. Operational deployment requires all agreed business gaps closed, source audits, load/race tests and backup/restore & reconciliation.

## Runtime verification
Actual 7.4.33 token parse across all PHP files and isolated domain tests using translated SQLite fixture; no claim of live MySQL execution, HTTP/portal browser UAT, external provider certification, Docker execution or all-feature completeness. See PHP74-TEST-RESULTS.txt and tests/README.md.


## Enterprise extension
18 additional modules use common state transitions, tenant-scoped domain transactions and audit history. Canonical schema includes 94 tables. See ENTERPRISE-PLUS.md. The renewal CLI creates drafts; enterprise.php exposes role-scoped analytics and bank receipt CSV import.


## Advanced enterprise extension
Eight additional modules and two supporting relationship tables use the shared domain engine; 104 total database tables. The customer portal uses authenticated consent scoped to the customer, immutable SHA-256 snapshot, and agreement status gate. Reports retain role-level access. See ENTERPRISE-MAX.md and migration 20261221_advanced_ops.sql.
