# Artify360 Mobility ERP — PHP 7.4 advanced enterprise developer release

Update 27 Dec 2026: 119 modules. Screen match: docs/SCREEN-SPEC-MATCH.md. Start with docs/DEVELOPER-HANDOVER.md and docs/INSTALL.md. Section report: docs/SECTION-REPORT.md. Screens and dropdowns: docs/MENU-AND-FIELDS.md. See also docs/WORKFLOW-SCREENS.md and docs/ARTIFY360-MODULE-MAP.md.

This independent standalone source release extends the previous audited package. It includes all operational source modules, database DDL, CLI workers, server-rendered ERP and customer portal, configurable integration hub, workflow code, tests and a coverage register. **Developer release, not certified commercial or complete CARPRO feature parity.** No proprietary UI was reproduced; the exact Artify360 3.0 internal theme/source is not available.

## Developer start

1. Read `docs/ARCHITECTURE.md`, `docs/ADVANCED-WORKFLOWS.md`, `docs/INTEGRATION-API.md`, `docs/SRS.md` and current feature register.
2. Create an isolated staging database. Use MySQL 8/InnoDB, PHP 7.4 with PDO MySQL, cURL, mbstring, JSON, OpenSSL. PHP 7.4 is a legacy version and must have an approved maintenance plan before production.
3. Fresh installation: copy .env.example to .env; set unique database passwords. Run `docker compose up --build -d`; schema.sql initializes only a fresh volume. Alternatively configure ARTIFY_DB_DSN, ARTIFY_DB_USER and ARTIFY_DB_PASS and run `php bin/install.php` on a completely empty dedicated database. Serve public/ only.
4. Provision tenant with `docker compose exec php php bin/provision.php tenant "Test Company" BHD 0`; zero tax for synthetic staging only. Create distinct maker and checker accounts using the original README's provision instructions. No default credentials are in the ZIP.
5. Open http://127.0.0.1:8080. Create an open accounting period, branch, customer, vehicle group and fleet. Use workflow menus; use Advanced tools and Integration hub for additional features. Configure real tax/billing/legal policies with your team.
6. For existing **isolated standalone** staging only: take and test a backup; compare schema versions. Apply migrations once in order: integration_hub, workflows, integration_routes, fleet_service, enterprise_plus, asset_approval, advanced_ops, then the 2026 files in the order given in docs/INSTALL.md. Do not run migrations against an unknown Artify360 3.0 host or existing customer production DB. MySQL DDL is not atomic. Fresh installation is recommended.
7. Schedule one job: `*/15 * * * * php bin/scheduler.php`. It drafts recurring invoices, raises renewal proposals and reminders, closes stale online requests, creates notices and sends queued provider requests for every company. Do not also schedule the older single jobs. Configure partner credentials through protected environment then schedule `php bin/integration_worker.php TENANT_ID`. Confirm each command's arguments using the original README. Schedule php bin/renewals.php TENANT_ID OPERATIONS_USER_ID for draft renewals. Monitor failure logs.
8. For staging tests use `php tests/unit.php` and `php tests/enterprise_max.php` (requires PDO SQLite; isolated in-memory fixture). For actual MySQL set ARTIFY_TEST_MYSQL=1 and ARTIFY_CONFIRM_DISPOSABLE_DB=YES only with a fresh dedicated zero-tenant DB after schema load. Never run destructive or synthetic tests on production. Node WASM capture script tests/screen_audit.mjs also supplied.

## Files to review
- docs/ENTERPRISE-MAX.md: latest eight modules and eleven analytics modes; operational policy assumptions and gaps.
- docs/enterprise-workflows-release/: historical 78-module release evidence.
- docs/ENTERPRISE-PLUS.md: new workflow implementation and limitations.
- docs/MODULE-WALKTHROUGH.html: current 86-module captured walkthrough.
- docs/previous-release/: historical evidence only.
- docs/RELEASE-VERIFICATION.md and docs/EXPANDED-TEST-RESULTS.txt: current scope and actual runs.
- docs/FEATURE_COVERAGE.csv: original 310 requirements with current evidence updates; broad features still not fully delivered.
- docs/INTEGRATION-API.md, docs/openapi.json, config/integrations.json: canonical bridge contract, supported operations and onboarding.
- docs/ADVANCED-WORKFLOWS.md: additional cross-module business processes and acceptance criteria.
- docs/baseline-audit/: prior release evidence and previous 52-module captured walkthrough. It is intentionally archived, not a current release preview.
- docs/UAT.md: baseline acceptance plan; add the delta tests and full provider/security validation.

Read the original README in docs/baseline-audit/ for baseline setup and operations. Use the current release evidence instead of earlier counts. The API interfaces are functional local provisioning, message routing and authentication—not provider-specific vendor adapters or live certifications.
