# Artify360 Mobility Standalone — PHP 7.4 developer package

This release is an independent server-rendered mobility ERP implementation with MySQL/InnoDB, separate functional module entrypoints and shared transactional business logic. It builds on the earlier independently authored mobility foundation, not private Artify360 or CARPRO source. It includes 52 module registry entries, 62 database tables and 104 defined actions. It is a **developer review release, not certified production software or complete CARPRO feature parity**.

PHP 7.4.33 syntax/token parsing, unit checks and the isolated single-process SQLite integration scenarios were executed in a WebAssembly PHP runtime. MySQL installation/runtime, concurrency, HTTP browser UAT, payment provider connections and full feature acceptance remain unverified. Some features are deliberately not implemented; see docs/FEATURE_COVERAGE.csv. Do not install on an actual company's operational database before the release gates.

## Read first

- docs/ARCHITECTURE.md: executable architecture, key dependencies and known limitations.
- docs/SRS.md: module-by-module field, state and acceptance specifications.
- docs/FEATURE_COVERAGE.csv: 310 requested baseline items, implementation status and remaining work.
- docs/PHP74-TEST-RESULTS.txt: actual recorded PHP runtime results.
- docs/UAT.md: manual and production staging test plan.

## Quick start, isolated local environment

### Option A: Docker developer sandbox (provided configuration, not executed here)
1. Copy .env.example to .env and set strong unique database passwords. Do not commit .env.
2. Run `docker compose up --build -d`. MySQL initializes schema.sql only on its first empty-volume boot.
3. Run `docker compose exec php php bin/provision.php tenant "Test Company" BHD 0`. Substitute the returned tenant ID in future commands. Configure tax with an authorised accountant; zero is demo only.
4. Provision two distinct users (for maker/checker). Use stdin for a unique password of at least 14 bytes:
   ```sh
   read -rs APP_PASSWORD
   printf '%s' "$APP_PASSWORD" | docker compose exec -T php php bin/provision.php user 1 admin@example.test admin "Administrator"
   unset APP_PASSWORD
   ```
   Repeat with a second account (e.g. checker@example.test). No default passwords are shipped.
5. Open http://127.0.0.1:8080, sign in, create an **open financial period** covering all planned posting dates, then company branch, customer, vehicle group and vehicles.
6. Access the customer portal at http://127.0.0.1:8080/portal.php after provisioning its account.

### Option B: Existing PHP 7.4 + MySQL
Install PDO MySQL, mbstring, session, JSON, and PDO SQLite for the portable suite. Use a dedicated empty database. Set ARTIFY_DB_DSN, ARTIFY_DB_USER and ARTIFY_DB_PASS (config/env.example). Set APP_TIMEZONE as necessary. Run `php bin/install.php` using a dedicated installation principal. The installer refuses nonempty databases. Provision users as above using `php bin/provision.php`. Set the document root to public/ only. For local smoke test only: `APP_ALLOW_HTTP=1 php -S 127.0.0.1:8080 -t public`. In HTTPS staging/production do not set APP_ALLOW_HTTP.

## Core operational walkthrough
1. Create branch, vehicle group/rates and vehicle, individual/corporate customer.
2. Corporate: create/submit credit request. Second authorised officer approves.
3. Create reservation, confirm, checkout (auto creates draft agreement).
4. Create outbound inspection, complete; create deposit record and hold if required.
5. Activate agreement; vehicle on rent. Extensions, replacement and additional driver/return branch requests have distinct workflows.
6. Complete return inspection, return and close; final draft invoice is generated from contracted rate, excess mileage and extra charges.
7. Post invoice in open financial period. Apply deposit, approved credit note and/or receipt. Full settlement marks invoice paid or credited. Deposit refund records remaining funds only after closing or cancellation.
8. Post vendor bills and supplier payments; verify payables and general ledger. Credit notes/manual journals require distinct maker and checker.
9. Provision customer portal: `php bin/portal_user.php TENANT_ID CUSTOMER_ID customer@example.test` with password via stdin. Customer sees only own requests, bookings, agreements and invoices. Customer requests are not confirmations until staff assign a vehicle and approve.
10. Inspect role-filtered reports and print pages; CSV exports are available.

## Scheduled operations
- `php bin/recurring.php TENANT_ID FINANCE_SERVICE_USER_ID`: recurring invoice drafts (finance must post).
- `php bin/reminders.php TENANT_ID ADMIN_SERVICE_USER_ID`: deadline events.
- `php bin/notifications.php TENANT_ID`: consumes pending events into local notification records, not external delivery.
- No third-party connection, card processing, GPS service or SMS is enabled. Set up approved adapters separately.

## Developer tests
- `python3 tests/build_sqlite_fixture.py` (regenerate portable test DDL from canonical database/schema.sql).
- `python3 tests/static_check.py` validates registries, references, states and module folders.
- `sh bin/lint.sh` parses each PHP file, runs pure and portable integration tests.
- MySQL integration: create a **different, disposable empty database**, set connection variables, run bin/install.php (or import schema.sql), then run `ARTIFY_TEST_MYSQL=1 ARTIFY_CONFIRM_DISPOSABLE_DB=YES php tests/integration.php`. It refuses a database containing tenants. Tests create synthetic records; discard test database after tests. Never point tests at live or shared staging data.
- Perform concurrency and deadlock/retry scenarios against real MySQL with two independent sessions; portable suite deliberately removes row-lock syntax and cannot prove concurrent isolation.
- Perform the entire UAT plan and provider acceptance checks. No live financial posting until accounting, data protection, security and migration approval.

## Design and production boundary
Tenant-scoped shared data, roles, optimistic versions, InnoDB locking, balanced source-keyed journal postings and immutable posted records. Single tenant currency and gross customer credit notes on outstanding invoices; no complete statutory tax/currency/refund engine. Deposit and receipt actions record bookkeeping, not actual provider settlement. Finance must validate accounting choices, inventory valuation, period close and asset disposal. Use PHP 7.4 only where legacy compatibility is required; a supported runtime/security plan is necessary for production. Current UI is original standalone, not exact Artify360 theme.
